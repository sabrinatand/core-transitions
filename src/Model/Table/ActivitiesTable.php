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

class ActivitiesTable extends Table
{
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

        // --- Associations ----------------------------------------------------
        // Support worker (account_id)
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

        // Participant (Accounts with role=participant)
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

        // Default order (when not specified)
        $this->getEventManager()->on('Model.beforeFind', function ($event, SelectQuery $q) {
            if (!$q->clause('order')) {
                $q->orderByDesc('Activities.occurred_at');
            }
        });
    }

    public function validationDefault(Validator $validator): Validator
    {
        // shared rules
        $notWhitespaceOnly = static fn($v) => $v === '' || trim((string)$v) !== '';
        $noTags            = static fn($v) => $v === null || $v === '' || strip_tags((string)$v) === (string)$v;
        $noControlChars    = static fn($v) => $v === null || $v === '' || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);

        // foreign keys
        $validator->integer('goal_id')->notEmptyString('goal_id', __('Goal is required.'));
        $validator->integer('participant_id')->notEmptyString('participant_id', __('Participant is required.'));
        $validator->integer('account_id')->allowEmptyString('account_id');

        // title
        $validator
            ->scalar('title')
            ->maxLength('title', 60, __('Title cannot exceed 60 characters.'))
            ->requirePresence('title', 'create')
            ->notEmptyString('title', __('Title is required.'))
            ->add('title', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Title is required.'), 'last' => true])
            ->add('title', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in title.')])
            ->add('title', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Title contains invalid characters.')]);

        // description
        $validator
            ->scalar('description')
            ->requirePresence('description', 'create')
            ->notEmptyString('description', __('Description is required.'))
            ->maxLength('description', 400, __('Description must be 400 characters or fewer.'))
            ->add('description', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Description cannot be only spaces.'), 'last' => true])
            ->add('description', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in description.')])
            ->add('description', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Description contains invalid characters.')]);

        // location
        $validator
            ->scalar('location')
            ->allowEmptyString('location')
            ->maxLength('location', 60, __('Location must be 60 characters or fewer.'))
            ->add('location', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Location cannot be only spaces.'), 'last' => true])
            ->add('location', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in location.')])
            ->add('location', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Location contains invalid characters.')]);

        // ===== Dates / times / status =====
        $validator
            ->date('activity_date')
            ->requirePresence('activity_date', 'create')
            ->notEmptyDate('activity_date', __('Activity date is required.'))
            ->add('activity_date', 'todayOrLaterAU', [
                'rule' => function ($value) {
                    $tz    = new \DateTimeZone('Australia/Melbourne');
                    $today = FrozenDate::today($tz);

                    if ($value instanceof \DateTimeInterface) {
                        $dt = $value instanceof \DateTimeImmutable
                            ? \DateTime::createFromImmutable($value)
                            : $value;
                        $d  = FrozenDate::createFromMutable($dt)->setTimezone($tz);
                        return $d >= $today; // 允许今天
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

                        // dd/mm/yyyy -> yyyy-mm-dd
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
            ]);


        $validator
            ->time('start_time')
            ->requirePresence('start_time', 'create')
            ->requirePresence('start_time', 'update')
            ->notEmptyTime('start_time', __('Start time is required.'));

        $validator
            ->time('finish_time')
            ->requirePresence('finish_time', 'create')
            ->requirePresence('finish_time', 'update')
            ->notEmptyTime('finish_time', __('Finish time is required.'));

        // finish_time >= start_time
        $validator->add('finish_time', 'afterOrEqualStart', [
            'rule' => function ($finish, $context) {
                $data  = $context['data'] ?? [];
                $start = $data['start_time'] ?? null;

                if ($start === null || $start === '' || $finish === null || $finish === '') {
                    return true; // only check when both exist
                }

                try {
                    $toTime = static function ($v): ?FrozenTime {
                        if ($v instanceof \DateTimeInterface) {
                            $dt = $v instanceof \DateTimeImmutable ? \DateTime::createFromImmutable($v) : $v;
                            return FrozenTime::createFromMutable($dt);
                        }
                        if ($v === '' || $v === null) return null;
                        return new FrozenTime((string)$v);
                    };

                    $s = $toTime($start);
                    $f = $toTime($finish);
                    if (!$s || !$f) return true;

                    return $f >= $s;
                } catch (\Throwable $e) {
                    return false;
                }
            },
            'message' => __('Finish time must be after or equal to start time.'),
        ]);

        // status
        $validator
            ->scalar('status')
            ->inList('status', ['scheduled','in_progress','done','cancelled'], __('Invalid status.'))
            ->notEmptyString('status', __('Status is required.'));

        $validator->dateTime('occurred_at')->allowEmptyDateTime('occurred_at');
        $validator->boolean('is_milestone')->allowEmptyString('is_milestone');

        return $validator;
    }

    // --- Normalization -------------------------------------------------------
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        foreach (['title','description','location'] as $f) {
            if (isset($data[$f]) && is_string($data[$f])) {
                $data[$f] = preg_replace('/\s+/u', ' ', trim((string)$data[$f]));
            }
        }

        // normalize is_milestone to 0/1
        $hasMilestone = $data->offsetExists('is_milestone');
        if (!$hasMilestone || $data['is_milestone'] === '' || $data['is_milestone'] === null) {
            $data['is_milestone'] = 0;
        } else {
            $val = $data['is_milestone'];
            $data['is_milestone'] = (int) !!(
            is_string($val)
                ? (trim($val) === '1'
                || strcasecmp($val, 'yes') === 0
                || strcasecmp($val, 'true') === 0)
                : (bool)$val
            );
        }
    }

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        foreach (['title','description','location'] as $f) {
            if ($entity->isDirty($f) && $entity->get($f) !== null) {
                $entity->set($f, preg_replace('/\s+/u', ' ', trim((string)$entity->get($f))));
            }
        }
    }

    // --- Rules ---------------------------------------------------------------
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['goal_id'], 'NdisGoals'));
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        // Goal belongs to participant
        $rules->add(function ($entity) {
            $goalId = (int)($entity->goal_id ?? 0);
            $pid    = (int)($entity->participant_id ?? 0);
            if (!$goalId || !$pid) return true;
            $goal = $this->NdisGoals->find()
                ->select(['id','participant_id'])
                ->where(['id' => $goalId])
                ->first();
            return $goal && (int)$goal->participant_id === $pid;
        }, 'goalBelongsToParticipant', [
            'errorField' => 'goal_id',
            'message'    => __('Selected goal does not belong to the chosen participant.'),
        ]);

        // Goal must be active when creating/changing
        $rules->add(function ($entity) {
            if (empty($entity->goal_id)) return true;
            if (!($entity->isNew() || $entity->isDirty('goal_id'))) return true;

            $goal = $this->NdisGoals->find()
                ->select(['id','is_archived','status'])
                ->where(['id' => (int)$entity->goal_id])
                ->first();
            if (!$goal) return false;

            $isActive = ((int)$goal->is_archived === 0)
                && in_array((string)$goal->status, ['planned','in_progress','on_hold'], true);
            return $isActive;
        }, 'goalMustBeActive', [
            'errorField' => 'goal_id',
            'message'    => __('You can only link activities to active goals.'),
        ]);

        // If account_id is present, it must be a support worker assigned to this participant
        $rules->add(function ($entity) {
            $aid = (int)($entity->account_id ?? 0);
            $pid = (int)($entity->participant_id ?? 0);
            if (!$aid || !$pid) return true;

            $account = $this->Accounts->find()
                ->select(['id','role'])
                ->where(['id' => $aid, 'role' => 'supportworker'])
                ->first();
            if (!$account) return false;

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

    // --- Finders -------------------------------------------------------------
    public function findRecentForParticipant(Query $q, array $opts)
    {
        $pid  = (int)$opts['participant_id'];
        $from = $opts['from'] ?? null;
        $to   = $opts['to']   ?? null;
        $goal = $opts['goal_id'] ?? null;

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

        $from = $opts['from'] ?? null; // 'Y-m-d'
        $to   = $opts['to']   ?? null; // 'Y-m-d'

        $q->where(['Activities.account_id' => $accountId])
            ->contain([
                'Participants' => fn(Query $q2) => $q2->select(['id','first_name','last_name'])
            ])
            ->orderByAsc('Activities.activity_date')
            ->orderByAsc('Activities.start_time');

        if ($from) $q->where(['Activities.activity_date >=' => $from]);
        if ($to)   $q->where(['Activities.activity_date <=' => $to]);

        return $q;
    }

//    public function findCalendarFeed(Query $q, array $opts)
//    {
//        return $this->find('assignedTo', $opts)
//            ->select(['id','activity_date','start_time','finish_time','title','participant_id'])
//            ->formatResults(function ($results) {
//                return $results->map(function ($row) {
//                    $name = '';
//                    if ($row->participant ?? null) {
//                        $fn = $row->participant->first_name ?? '';
//                        $ln = $row->participant->last_name ?? '';
//                        $name = trim("$fn $ln");
//                    }
//                    return [
//                        'id'          => (int)$row->id,
//                        'date'        => $row->activity_date?->format('Y-m-d'),
//                        'start_time'  => $row->start_time ? (string)$row->start_time : null,
//                        'finish_time' => $row->finish_time ? (string)$row->finish_time : null,
//                        'title'       => (string)($row->title ?? ''),
//                        'participant' => $name,
//                    ];
//                });
//            });
//    }

    public function findRecentForGuardian(Query $query, array $options)
    {
        $pids = (array)($options['participant_ids'] ?? []);
        if (empty($pids)) {
            return $query->where(['Activities.id' => 0]);
        }

        $expr = $query->newExpr()->add(
            "(COALESCE(Activities.finish_time, Activities.start_time, CONCAT(Activities.activity_date, ' 00:00')))"
        );

        return $query
            ->contain([
                'Participants' => function (Query $q) {
                    return $q->select(['id','first_name','last_name']);
                },
                'ProgressUpdates' => function (Query $q) {
                    return $q->select(['id','activity_id','notes','created']);
                },
            ])
            ->where(['Activities.participant_id IN' => $pids])
            ->orderByDesc($expr)
            ->orderByDesc('Activities.created');
    }

    public function findForGoalSummary(\Cake\ORM\Query $query, array $options)
    {
        $goalId = (int)($options['goal_id'] ?? 0);
        $limit  = (int)($options['limit'] ?? 5);

        return $query
            ->select(['id','goal_id','title','status','activity_date','start_time','finish_time','created'])
            ->where(['Activities.goal_id' => $goalId])
            ->orderByDesc('Activities.activity_date')
            ->orderByDesc('Activities.created')
            ->limit($limit);
    }

}
