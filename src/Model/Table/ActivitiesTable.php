<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\I18n\FrozenDate;
use Cake\I18n\FrozenTime;
use Cake\ORM\Query;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use App\Model\Entity\Activity;

class ActivitiesTable extends Table
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_DONE      = 'done';

    private function tz(): \DateTimeZone
    {
        $tzId = Configure::read('App.defaultTimezone') ?: 'Australia/Melbourne';
        return new \DateTimeZone($tzId);
    }

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('activities');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType'   => 'LEFT',
        ]);

        $this->belongsTo('SupportWorkers', [
            'className'    => 'Accounts',
            'foreignKey'   => 'account_id',
            'conditions'   => ['SupportWorkers.role' => 'supportworker'],
            'propertyName' => 'support_worker',
            'joinType'     => 'LEFT',
        ]);

        $this->belongsTo('NdisGoals', [
            'foreignKey' => 'goal_id',
            'joinType'   => 'LEFT',
        ]);

        $this->belongsTo('Participants', [
            'className'    => 'Accounts',
            'foreignKey'   => 'participant_id',
            'propertyName' => 'participant',
        ]);

        $this->hasOne('ProgressUpdates', [
            'foreignKey'   => 'activity_id',
            'dependent'    => true,
            'propertyName' => 'progress_update',
        ]);

        // Default ordering if none is specified
        $this->getEventManager()->on('Model.beforeFind', function ($event, SelectQuery $q) {
            if (!$q->clause('order')) {
                $q->orderByDesc('Activities.occurred_at');
            }
        });
    }

    public function validationDefault(Validator $validator): Validator
    {
        $notWhitespaceOnly = static fn($v) => $v === '' || trim((string)$v) !== '';
        $noTags            = static fn($v) => $v === null || $v === '' || strip_tags((string)$v) === (string)$v;
        $noControlChars    = static fn($v) => $v === null || $v === '' || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);

        $validator->integer('goal_id')->notEmptyString('goal_id', __('Goal is required.'));
        $validator->integer('participant_id')->notEmptyString('participant_id', __('Participant is required.'));
        $validator->integer('account_id')->allowEmptyString('account_id');

        $validator
            ->scalar('title')
            ->maxLength('title', 60, __('Title cannot exceed 60 characters.'))
            ->requirePresence('title', 'create')
            ->notEmptyString('title', __('Title is required.'))
            ->add('title', 'notWhitespaceOnly', [
                'rule'    => $notWhitespaceOnly,
                'message' => __('Title is required.'),
                'last'    => true,
            ])
            ->add('title', 'noTags', [
                'rule'    => $noTags,
                'message' => __('HTML is not allowed in title.'),
            ])
            ->add('title', 'noControlChars', [
                'rule'    => $noControlChars,
                'message' => __('Title contains invalid characters.'),
            ]);

        $validator
            ->scalar('description')
            ->requirePresence('description', 'create')
            ->notEmptyString('description', __('Description is required.'))
            ->maxLength('description', 400, __('Description must be 400 characters or fewer.'))
            ->add('description', 'notWhitespaceOnly', [
                'rule'    => $notWhitespaceOnly,
                'message' => __('Description cannot be only spaces.'),
                'last'    => true,
            ])
            ->add('description', 'noTags', [
                'rule'    => $noTags,
                'message' => __('HTML is not allowed in description.'),
            ])
            ->add('description', 'noControlChars', [
                'rule'    => $noControlChars,
                'message' => __('Description contains invalid characters.'),
            ]);

        $validator
            ->scalar('location')
            ->allowEmptyString('location')
            ->maxLength('location', 60, __('Location must be 60 characters or fewer.'))
            ->add('location', 'notWhitespaceOnly', [
                'rule'    => $notWhitespaceOnly,
                'message' => __('Location cannot be only spaces.'),
                'last'    => true,
            ])
            ->add('location', 'noTags', [
                'rule'    => $noTags,
                'message' => __('HTML is not allowed in location.'),
            ])
            ->add('location', 'noControlChars', [
                'rule'    => $noControlChars,
                'message' => __('Location contains invalid characters.'),
            ]);

        $validator
            ->date('activity_date', ['ymd', 'dmy'], __('Activity date must be a valid date.'))
            ->allowEmptyDate('activity_date')
            ->add('activity_date', 'todayOrLaterAU', [
                // Only enforce "today or later" when a value is provided on create
                'rule' => function ($value, $context) {
                    if ($value === null || $value === '' || $value === []) {
                        // Optional field – skip this rule when empty
                        return true;
                    }

                    if (!($context['newRecord'] ?? false)) {
                        // Editing: allow past dates
                        return true;
                    }

                    $tz    = new \DateTimeZone('Australia/Melbourne');
                    $today = FrozenDate::today($tz);

                    if ($value instanceof \DateTimeInterface) {
                        $dt = $value instanceof \DateTimeImmutable
                            ? \DateTime::createFromImmutable($value)
                            : $value;
                        $d  = FrozenDate::createFromMutable($dt)->setTimezone($tz);
                        return $d >= $today;
                    }

                    if (is_array($value) && isset($value['year'], $value['month'], $value['day'])) {
                        $raw = sprintf('%04d-%02d-%02d', (int)$value['year'], (int)$value['month'], (int)$value['day']);
                        try {
                            $d = new FrozenDate($raw, $tz);
                            return $d >= $today;
                        } catch (\Throwable $e) {
                            return false;
                        }
                    }

                    if (is_string($value)) {
                        $raw = trim($value);
                        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
                            $raw = sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
                        } elseif (preg_match('/^\d{4}\/\d{1,2}\/\d{1,2}$/', $raw)) {
                            $raw = str_replace('/', '-', $raw);
                        }
                        try {
                            $d = new FrozenDate($raw, $tz);
                            return $d >= $today;
                        } catch (\Throwable $e) {
                            return false;
                        }
                    }

                    return false;
                },
                'message' => __('Activity date must be today or later.'),
            ])
            ->add('activity_date', 'notTooFar', [
                'rule' => function ($value) {
                    if ($value === null || $value === '' || $value === []) {
                        // Optional field – skip when empty
                        return true;
                    }

                    $tz    = new \DateTimeZone('Australia/Melbourne');
                    $today = FrozenDate::today($tz);
                    $limit = $today->addYears(100);

                    if ($value instanceof \DateTimeInterface) {
                        $v = FrozenDate::createFromFormat('Y-m-d', $value->format('Y-m-d'), $tz);
                    } elseif (is_array($value) && isset($value['year'], $value['month'], $value['day'])) {
                        $v = new FrozenDate(
                            sprintf('%04d-%02d-%02d', (int)$value['year'], (int)$value['month'], (int)$value['day']),
                            $tz
                        );
                    } else {
                        $raw = (string)$value;
                        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $raw, $m)) {
                            $raw = sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
                        } elseif (preg_match('/^\d{4}\/\d{1,2}\/\d{1,2}$/', $raw)) {
                            $raw = str_replace('/', '-', $raw);
                        }
                        try {
                            $v = new FrozenDate($raw, $tz);
                        } catch (\Throwable $e) {
                            return false;
                        }
                    }

                    return $v <= $limit;
                },
                'message' => __('Activity date is too far in the future.'),
                'last'    => true,
            ]);

        $validator
            ->time('start_time')
            ->allowEmptyTime('start_time');

        $validator
            ->time('finish_time')
            ->allowEmptyTime('finish_time');

        $validator->add('finish_time', 'afterOrEqualStart', [
            'rule' => function ($finish, $context) {
                $data  = $context['data'] ?? [];
                $start = $data['start_time'] ?? null;

                if ($start === null || $start === '' || $finish === null || $finish === '') {
                    return true;
                }

                $toMinutes = function ($v): ?int {
                    if ($v === null || $v === '') {
                        return null;
                    }
                    if ($v instanceof \DateTimeInterface) {
                        $h = (int)$v->format('H');
                        $m = (int)$v->format('i');
                        return $h * 60 + $m;
                    }
                    $s = (string)$v;
                    if (!preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $s, $m)) {
                        return null;
                    }
                    $h  = (int)$m[1];
                    $mi = (int)$m[2];
                    if ($h < 0 || $h > 23 || $mi < 0 || $mi > 59) {
                        return null;
                    }
                    return $h * 60 + $mi;
                };

                $sm = $toMinutes($start);
                $fm = $toMinutes($finish);
                if ($sm === null || $fm === null) {
                    return false;
                }

                return $fm > $sm;
            },
            'message' => __('Finish time must be after start time.'),
        ]);

        $validator
            ->scalar('status')
            ->inList('status', [self::STATUS_SCHEDULED, self::STATUS_DONE], __('Invalid status.'))
            ->notEmptyString('status', __('Status is required.'));

        $validator->dateTime('occurred_at')->allowEmptyDateTime('occurred_at');
        $validator->boolean('is_milestone')->allowEmptyString('is_milestone');

        return $validator;
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        foreach (['title', 'description', 'location'] as $f) {
            if (isset($data[$f]) && is_string($data[$f])) {
                $data[$f] = preg_replace('/\s+/u', ' ', trim((string)$data[$f]));
            }
        }

        $hasMilestone = $data->offsetExists('is_milestone');
        if (!$hasMilestone || $data['is_milestone'] === '' || $data['is_milestone'] === null) {
            $data['is_milestone'] = 0;
        } else {
            $val = $data['is_milestone'];
            $data['is_milestone'] = (int) !!(
            is_string($val)
                ? (
                trim($val) === '1'
                || strcasecmp($val, 'yes') === 0
                || strcasecmp($val, 'true') === 0
            )
                : (bool)$val
            );
        }
    }

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        foreach (['title', 'description', 'location'] as $f) {
            if ($entity->isDirty($f) && $entity->get($f) !== null) {
                $entity->set($f, preg_replace('/\s+/u', ' ', trim((string)$entity->get($f))));
            }
        }

        // When an activity is marked as done, record the actual completion time if not already set.
        if (
            $entity->isDirty('status')
            && (string)$entity->get('status') === self::STATUS_DONE
            && !$entity->get('occurred_at')
        ) {
            $entity->set('occurred_at', FrozenTime::now($this->tz()));
        }
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['goal_id'], 'NdisGoals'));
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        $rules->add(function ($entity) {
            $goalId = (int)($entity->goal_id ?? 0);
            $pid    = (int)($entity->participant_id ?? 0);
            if (!$goalId || !$pid) {
                return true;
            }
            $goal = $this->NdisGoals->find()
                ->select(['id', 'participant_id'])
                ->where(['id' => $goalId])
                ->first();
            return $goal && (int)$goal->participant_id === $pid;
        }, 'goalBelongsToParticipant', [
            'errorField' => 'goal_id',
            'message'    => __('Selected goal does not belong to the chosen participant.'),
        ]);

        $rules->add(function ($entity) {
            if (empty($entity->goal_id)) {
                return true;
            }
            if (!($entity->isNew() || $entity->isDirty('goal_id'))) {
                return true;
            }

            $goal = $this->NdisGoals->find()
                ->select(['id', 'is_archived', 'status'])
                ->where(['id' => (int)$entity->goal_id])
                ->first();
            if (!$goal) {
                return false;
            }

            $isActive = ((int)$goal->is_archived === 0)
                && in_array((string)$goal->status, ['planned', 'in_progress', 'on_hold'], true);
            return $isActive;
        }, 'goalMustBeActive', [
            'errorField' => 'goal_id',
            'message'    => __('You can only link activities to active goals.'),
        ]);

        $rules->add(function ($entity) {
            $aid = (int)($entity->account_id ?? 0);
            $pid = (int)($entity->participant_id ?? 0);
            if (!$aid || !$pid) {
                return true;
            }

            $account = $this->Accounts->find()
                ->select(['id', 'role'])
                ->where(['id' => $aid, 'role' => 'supportworker'])
                ->first();
            if (!$account) {
                return false;
            }

            $psw = $this->getAssociation('Participants')
                ->getTarget()
                ->getAssociation('ParticipantSupportWorkers')
                ->getTarget()
                ->find()
                ->where(['participant_id' => $pid, 'account_id' => $aid])
                ->first();

            return (bool)$psw;
        }, 'supportWorkerAssignedToParticipant', [
            'errorField' => 'account_id',
            'message'    => __('Support worker must be assigned to the participant.'),
        ]);

        return $rules;
    }

    public function findVisibleForRole(Query $query, array $options)
    {
        return $query;
    }

    public function findRecentForParticipant(Query $q, array $opts)
    {
        $pid  = (int)$opts['participant_id'];
        $from = $opts['from'] ?? null;
        $to   = $opts['to']   ?? null;
        $goal = $opts['goal_id'] ?? null;
        $role = strtolower((string)($opts['role'] ?? ''));

        if ($role !== '') {
            $q = $this->find('visibleForRole', ['role' => $role]);
        }

        $q->where(['Activities.participant_id' => $pid])
            ->contain(['NdisGoals'])
            ->orderByDesc('Activities.occurred_at');

        if ($goal) {
            $q->where(['Activities.goal_id' => $goal]);
        }
        if ($from) {
            $dateFrom = (new FrozenTime($from, $this->tz()))->format('Y-m-d');
            $q->where(['Activities.activity_date >=' => $dateFrom]);
        }
        if ($to) {
            $dateTo = (new FrozenTime($to, $this->tz()))->format('Y-m-d');
            $q->where(['Activities.activity_date <=' => $dateTo]);
        }

        return $q;
    }

    public function findAssignedTo(Query $q, array $opts)
    {
        $accountId = (int)($opts['account_id'] ?? 0);
        if (!$accountId) {
            return $q->where(['1 = 0']);
        }

        $from = $opts['from'] ?? null;
        $to   = $opts['to']   ?? null;

        $q->where(['Activities.account_id' => $accountId])
            ->contain([
                'Participants' => fn(Query $q2) => $q2->select(['id', 'first_name', 'last_name']),
            ])
            ->orderByAsc('Activities.activity_date')
            ->orderByAsc('Activities.start_time');

        if ($from) {
            $q->where(['Activities.activity_date >=' => $from]);
        }
        if ($to) {
            $q->where(['Activities.activity_date <=' => $to]);
        }

        return $q;
    }

    public function findRecentForGuardian(Query $query, array $options)
    {
        $pids = (array)($options['participant_ids'] ?? []);
        if (empty($pids)) {
            return $query->where(['Activities.id' => 0]);
        }

        $query = $this->find('visibleForRole', ['role' => 'guardian']);

        $expr = $query->newExpr()->add(
            "(COALESCE(Activities.finish_time, Activities.start_time, CONCAT(Activities.activity_date, ' 00:00')))"
        );

        return $query
            ->contain([
                'Participants' => function (Query $q) {
                    return $q->select(['id', 'first_name', 'last_name']);
                },
                'ProgressUpdates' => function (Query $q) {
                    return $q->select(['id', 'activity_id', 'notes', 'created']);
                },
            ])
            ->where(['Activities.participant_id IN' => $pids])
            ->orderByDesc($expr)
            ->orderByDesc('Activities.created');
    }

    public function findForGoalSummary(Query $query, array $options)
    {
        $goalId = (int)($options['goal_id'] ?? 0);
        $limit  = (int)($options['limit'] ?? 5);
        $role   = strtolower((string)($options['role'] ?? ''));

        if ($role !== '') {
            $query = $this->find('visibleForRole', ['role' => $role]);
        }

        return $query
            ->select([
                'Activities.id',
                'Activities.goal_id',
                'Activities.title',
                'Activities.status',
                'Activities.activity_date',
                'Activities.start_time',
                'Activities.finish_time',
                'Activities.created',
                'Activities.is_milestone',
            ])
            ->where(['Activities.goal_id' => $goalId])
            ->orderByDesc('Activities.activity_date')
            ->orderByDesc('Activities.created')
            ->limit($limit);
    }


    public function findPreviousFor(Activity $activity): ?Activity
    {
        $pid  = (int)($activity->participant_id ?? 0);
        $gid  = (int)($activity->goal_id ?? 0);
        $date = $activity->activity_date ?? null;

        if (!$pid || !$gid || !$date) {
            return null;
        }

        return $this->find()
            ->where([
                'Activities.participant_id'  => $pid,
                'Activities.goal_id'         => $gid,
                'Activities.activity_date <' => $date,
            ])
            ->orderBy(['Activities.activity_date' => 'DESC', 'Activities.id' => 'DESC'])
            ->limit(1)
            ->first();
    }

    /**
     * After saving an activity, refresh the status of its goal.
     * (QC FIX 13 helper is reused here.)
     */
    public function afterSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $goalId = (int)($entity->goal_id ?? 0);
        if ($goalId > 0) {
            $this->refreshGoalStatus($goalId);
        }
    }

    public function afterDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $goalId = (int)($entity->get('goal_id') ?? 0);
        if ($goalId > 0) {
            $this->refreshGoalStatus($goalId);
        }
    }

    /**
     * QC FIX 13:
     * - If at least one activity for this goal is done (1/1 or 1/x),
     *   and the goal is still planned and not archived,
     *   update its status to in_progress.
     * - This method does NOT auto-complete the goal; completion should be triggered
     *   explicitly via a separate "Complete Goal" action.
     */
    protected function refreshGoalStatus(int $goalId): void
    {
        $assoc = $this->getAssociation('NdisGoals');
        $Goals = $assoc->getTarget();

        $goal = $Goals->find()
            ->select(['id', 'status', 'is_archived'])
            ->where(['id' => $goalId])
            ->first();

        if (!$goal) {
            return;
        }

        if ((int)($goal->is_archived ?? 0) !== 0) {
            return;
        }

        if (in_array((string)$goal->status, ['completed', 'on_hold'], true)) {
            return;
        }

        $activities = $this->find()
            ->select(['id', 'status'])
            ->where(['goal_id' => $goalId])
            ->all();

        $total = 0;
        $done  = 0;

        foreach ($activities as $activity) {
            $total++;
            if ((string)$activity->status === self::STATUS_DONE) {
                $done++;
            }
        }

        if ($total === 0) {
            return;
        }

        if ($done >= 1 && (string)$goal->status === 'planned') {
            $goal->status = 'in_progress';
            $Goals->save($goal, [
                'validate'   => false,
                'checkRules' => false,
            ]);
        }
    }
}





