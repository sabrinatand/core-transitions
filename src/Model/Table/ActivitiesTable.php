<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ActivitiesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('activities');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Goals', [
            'foreignKey' => 'goal_id',
            'className' => 'NdisGoals',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Milestones', [
            'foreignKey' => 'milestone_id',
        ]);

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'conditions' => ['Accounts.role' => 'supportworker'],
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('Participants', [
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);

//        $this->hasMany('Photos', [
//            'foreignKey' => 'activity_id',
//        ]);

        $this->getEventManager()->on('Model.beforeFind', function ($event, SelectQuery $q) {
            if (!$q->clause('order')) {
                $q->orderByDesc('Activities.occurred_at');
            }
        });
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->notEmptyString('goal_id');
        $validator->allowEmptyString('milestone_id');
        $validator->allowEmptyString('account_id');

        $validator->scalar('title')
            ->maxLength('title', 120)
            ->notEmptyString('title');

        $validator->notEmptyString('participant_id');

        $validator->scalar('description')
            ->maxLength('description', 400)
            ->allowEmptyString('description');

        $validator->scalar('location')
            ->maxLength('location', 120)
            ->allowEmptyString('location');

        $validator->date('activity_date')
            ->requirePresence('activity_date', 'create')
            ->notEmptyDate('activity_date');

        $validator->scalar('status')->inList(
            'status',
            ['scheduled','in_progress','done','cancelled'],
            'Invalid status.'
        )->notEmptyString('status');

        $validator->dateTime('occurred_at')->allowEmptyDateTime('occurred_at');

        $validator
            ->time('start_time')
            ->allowEmptyTime('start_time');

        $validator
            ->time('finish_time')
            ->allowEmptyTime('finish_time');


        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['goal_id'], 'Goals'), ['errorField' => 'goal_id']);
        $rules->add($rules->existsIn(['milestone_id'], 'Milestones'), ['errorField' => 'milestone_id']);
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        return $rules;
    }

    public function findRecentForParticipant(\Cake\ORM\Query $q, array $opts)
    {
        $pid  = (int)$opts['participant_id'];
        $from = $opts['from'] ?? null;
        $to   = $opts['to']   ?? null;
        $goal = $opts['goal_id'] ?? null;

        $q->where(['Activities.participant_id' => $pid])
            ->contain(['Goals'])
            ->orderByDesc('Activities.occurred_at');

        if ($goal) {
            $q->where(['Activities.goal_id' => $goal]);
        }
        if ($from) {
            $dateFrom = (new \Cake\I18n\FrozenTime($from))->format('Y-m-d');
            $q->where(['Activities.activity_date >=' => $dateFrom]);
        }
        if ($to) {
            $dateTo = (new \Cake\I18n\FrozenTime($to))->format('Y-m-d');
            $q->where(['Activities.activity_date <=' => $dateTo]);
        }

        return $q;
    }
}
