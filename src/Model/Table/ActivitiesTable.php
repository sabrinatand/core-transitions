<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\I18n\FrozenTime;

class ActivitiesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('activities');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        // Support worker (account_id)
        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType'   => 'LEFT',
        ]);

        // Participant (participant_id) → Accounts with role=participant
//        $this->belongsTo('Participants', [
//            'className' => 'Accounts',
//            'foreignKey' => 'participant_id',
//            'conditions' => ['Participants.role' => 'participant'],
//            'joinType' => 'LEFT',
//        ]);

        // $this->hasMany('Photos', [
        //     'foreignKey' => 'activity_id',
        // ]);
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
        $this->getEventManager()->on('Model.beforeFind', function ($event, SelectQuery $q) {
            if (!$q->clause('order')) {
                $q->orderByDesc('Activities.occurred_at');
            }
        });
        $this->hasOne('ProgressUpdates', [
            'foreignKey' => 'activity_id',
            'dependent' => true,
            'propertyName' => 'progress_update',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        // Shared closures
        $notWhitespaceOnly = fn($v) => $v === '' || trim((string)$v) !== '';
        $noTags            = fn($v) => $v === null || $v === '' || strip_tags((string)$v) === (string)$v;
        $noControlChars    = fn($v) => $v === null || $v === '' || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);

        // Foreign keys
        $validator->integer('goal_id')->notEmptyString('goal_id', __('Goal is required.'));
        $validator->integer('participant_id')->notEmptyString('participant_id', __('Participant is required.'));
        $validator->integer('account_id')->allowEmptyString('account_id');

        // Title (UI uses maxlength=60)
        $validator
            ->scalar('title')
            ->maxLength('title', 60, __('Title cannot exceed 60 characters.'))
            ->requirePresence('title', 'create')
            ->notEmptyString('title', __('Title is required.'))
            ->add('title', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Title is required.'), 'last' => true])
            ->add('title', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in title.')])
            ->add('title', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Title contains invalid characters.')]);

        // Description (UI sets required)
        $validator
            ->scalar('description')
            ->requirePresence('description', 'create')
            ->notEmptyString('description', __('Description is required.'))
            ->maxLength('description', 400, __('Description must be 400 characters or fewer.'))
            ->add('description', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Description cannot be only spaces.'), 'last' => true])
            ->add('description', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in description.')])
            ->add('description', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Description contains invalid characters.')]);

        // Location (UI uses maxlength=60)
        $validator
            ->scalar('location')
            ->allowEmptyString('location')
            ->maxLength('location', 60, __('Location must be 60 characters or fewer.'))
            ->add('location', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Location cannot be only spaces.'), 'last' => true])
            ->add('location', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in location.')])
            ->add('location', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Location contains invalid characters.')]);

        // Dates / times / status
        $validator
            ->date('activity_date')
            ->requirePresence('activity_date', 'create')
            ->notEmptyDate('activity_date', __('Activity date is required.'));

        $validator->time('start_time')->allowEmptyTime('start_time');
        $validator->time('finish_time')->allowEmptyTime('finish_time');

        // finish_time must be after start_time when both provided
        $validator->add('finish_time', 'afterStart', [
            'rule' => function ($finish, $context) {
                $data = $context['data'] ?? [];
                if (empty($data['start_time']) || empty($finish)) {
                    return true; // Only validate order when both are present
                }
                try {
                    $s = is_string($data['start_time']) ? new \DateTime($data['start_time']) : $data['start_time'];
                    $f = is_string($finish) ? new \DateTime($finish) : $finish;
                    return $f > $s;
                } catch (\Throwable $e) {
                    return true; // let native time validators handle format issues
                }
            },
            'message' => __('Finish time must be after start time.'),
        ]);

        // Keep your statuses
        $validator->scalar('status')->inList(
            'status',
            ['scheduled','in_progress','done','cancelled'],
            __('Invalid status.')
        )->notEmptyString('status', __('Status is required.'));

        $validator->dateTime('occurred_at')->allowEmptyDateTime('occurred_at');
        $validator->boolean('is_milestone')->allowEmptyString('is_milestone');

        return $validator;
    }

// Keep your existing beforeMarshal/beforeSave normalizers (or add these if you don’t have them yet):
    public function beforeMarshal(\Cake\Event\EventInterface $event, \ArrayObject $data, \ArrayObject $options): void
    {
        // Normalize common text fields (keep your existing behaviour)
        foreach (['title','description','location'] as $f) {
            if (isset($data[$f]) && is_string($data[$f])) {
                $data[$f] = preg_replace('/\s+/u', ' ', trim((string)$data[$f]));
            }
        }

        // Ensure is_milestone is always 0 or 1; default to 0 when omitted/blank
        // NOTE: $data is an ArrayObject; use offsetExists()/isset(), not array_key_exists().
        $hasMilestone = $data->offsetExists('is_milestone'); // or: isset($data['is_milestone'])

        if (!$hasMilestone || $data['is_milestone'] === '' || $data['is_milestone'] === null) {
            $data['is_milestone'] = 0;
        } else {
            // Accept common truthy/falsey inputs and coerce to int 0/1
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



    public function beforeSave(\Cake\Event\EventInterface $event, \Cake\Datasource\EntityInterface $entity, \ArrayObject $options): void
    {
        foreach (['title','description','location'] as $f) {
            if ($entity->isDirty($f) && $entity->get($f) !== null) {
                $entity->set($f, preg_replace('/\s+/u', ' ', trim((string)$entity->get($f))));
            }
        }
    }



    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['goal_id'], 'NdisGoals'));
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        // Goal belongs to participant (existing)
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

        // Goal must be active when creating / changing (existing)
        $rules->add(function ($entity) {
            if (empty($entity->goal_id)) return true;
            if (!($entity->isNew() || $entity->isDirty('goal_id'))) return true;

            $goal = $this->NdisGoals->find()
                ->select(['id','is_archived','status'])
                ->where(['id' => (int)$entity->goal_id])
                ->first();
            if (!$goal) return false;

            $isActive = ((int)$goal->is_archived === 0) && in_array((string)$goal->status, ['planned','in_progress','on_hold'], true);
            return $isActive;
        }, 'goalMustBeActive', [
            'errorField' => 'goal_id',
            'message'    => __('You can only link activities to active goals.'),
        ]);

        // NEW: If account_id is present, it must be a support worker assigned to this participant
        $rules->add(function ($entity) {
            $aid = (int)($entity->account_id ?? 0);
            $pid = (int)($entity->participant_id ?? 0);
            if (!$aid || !$pid) return true; // allow null/empty; other validators will handle requiredness in UI

            // Ensure account is a support worker
            $account = $this->Accounts->find()
                ->select(['id','role'])
                ->where(['id' => $aid, 'role' => 'supportworker'])
                ->first();
            if (!$account) return false;

            // Ensure assignment exists
            $psw = $this->getAssociation('Participants') // or $this->Participants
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



    public function findRecentForParticipant(\Cake\ORM\Query $q, array $opts)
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
            $dateFrom = (new FrozenTime($from))->format('Y-m-d');
            $q->where(['Activities.activity_date >=' => $dateFrom]);
        }
        if ($to) {
            $dateTo = (new FrozenTime($to))->format('Y-m-d');
            $q->where(['Activities.activity_date <=' => $dateTo]);
        }

        return $q;
    }
    public function findAssignedTo(\Cake\ORM\Query $q, array $opts)
    {
        $accountId = (int)($opts['account_id'] ?? 0);
        if (!$accountId) {
            return $q->where(['1 = 0']);
        }

        $from = $opts['from'] ?? null; // 'Y-m-d'
        $to   = $opts['to']   ?? null; // 'Y-m-d'

        $q->where(['Activities.account_id' => $accountId])
            ->contain([
                'Participants' => fn($q2) => $q2->select(['id','first_name','last_name'])
            ])
            ->orderByAsc('Activities.activity_date')
            ->orderByAsc('Activities.start_time');

        if ($from) $q->where(['Activities.activity_date >=' => $from]);
        if ($to)   $q->where(['Activities.activity_date <=' => $to]);
        return $q;
    }

    public function findCalendarFeed(\Cake\ORM\Query $q, array $opts)
    {
        return $this->find('assignedTo', $opts)
            ->select(['id','activity_date','start_time','finish_time','title','participant_id'])
            ->formatResults(function ($results) {
                return $results->map(function ($row) {
                    $name = '';
                    if ($row->participant ?? null) {
                        $fn = $row->participant->first_name ?? '';
                        $ln = $row->participant->last_name ?? '';
                        $name = trim("$fn $ln");
                    }
                    return [
                        'id'          => (int)$row->id,
                        'date'        => $row->activity_date?->format('Y-m-d'),
                        'start_time'  => $row->start_time ? (string)$row->start_time : null,
                        'finish_time' => $row->finish_time ? (string)$row->finish_time : null,
                        'title'       => (string)($row->title ?? ''),
                        'participant' => $name,
                    ];
                });
            });
    }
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
            ->orderDesc($expr)
            ->orderDesc('Activities.created');
    }
}
