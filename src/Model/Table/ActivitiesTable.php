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
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->notEmptyString('goal_id');
        $validator->allowEmptyString('account_id');
        $validator->notEmptyString('participant_id');

        $validator->scalar('title')
            ->maxLength('title', 120)
            ->notEmptyString('title');

        $validator->scalar('description')
            ->maxLength('description', 400)
            ->allowEmptyString('description');

        $validator->scalar('location')
            ->maxLength('location', 120)
            ->allowEmptyString('location');

        $validator->date('activity_date')
            ->requirePresence('activity_date', 'create')
            ->notEmptyDate('activity_date');

        // KEEP your activity statuses exactly
        $validator->scalar('status')->inList(
            'status',
            ['scheduled','in_progress','done','cancelled'],
            'Invalid status.'
        )->notEmptyString('status');

        $validator->dateTime('occurred_at')->allowEmptyDateTime('occurred_at');

        $validator->time('start_time')->allowEmptyTime('start_time');
        $validator->time('finish_time')->allowEmptyTime('finish_time');

        $validator->boolean('is_milestone')->allowEmptyString('is_milestone');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['goal_id'], 'NdisGoals'));
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        // NEW: Ensure the selected goal actually belongs to the selected participant
        $rules->add(function ($entity) {
            $goalId = (int)($entity->goal_id ?? 0);
            $pid    = (int)($entity->participant_id ?? 0);
            if (!$goalId || !$pid) {
                return true; // other validators will complain if required fields are missing
            }
            $goal = $this->NdisGoals->find()
                ->select(['id','participant_id'])
                ->where(['id' => $goalId])
                ->first();

            return $goal && (int)$goal->participant_id === $pid;
        }, 'goalBelongsToParticipant', [
            'errorField' => 'goal_id',
            'message'    => __('Selected goal does not belong to the chosen participant.'),
        ]);

        // NEW: Block saving activities to inactive goals (but allow existing rows to persist)
        // Applies on create OR when goal_id is being changed.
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
}
