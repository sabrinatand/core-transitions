<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\I18n\FrozenDate;

class ParticipantSupportWorkersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('participant_support_workers');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Participants', [
            'className'  => 'Accounts',
            'foreignKey' => 'participant_id',
            'joinType'   => 'INNER',
            'conditions' => ['Participants.role' => 'participant'],
        ]);

        $this->belongsTo('Accounts', [
            'className'  => 'Accounts',
            'foreignKey' => 'account_id',
            'joinType'   => 'INNER',
            'conditions' => ['Accounts.role' => 'supportworker'],
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('participant_id', 'Select a participant.');

        $validator
            ->notEmptyString('account_id', 'Select a support worker.');

        $validator
            ->date('start_date')
            ->requirePresence('start_date', 'create')
            ->notEmptyDate('start_date', 'Start date is required.')
            ->add('start_date', 'yearRange', [
                'rule' => function ($v) {
                    if (!$v) return false;
                    $y = (int)substr((string)$v, 0, 4);
                    return $y >= 1900 && $y <= 2100;
                },
                'message' => __('Start year must be between 1900 and 2100.'),
            ]);

        $validator
            ->date('end_date')
            ->allowEmptyDate('end_date')
            ->add('end_date', 'yearRange', [
                'rule' => function ($v) {
                    if (!$v) return true; // optional
                    $y = (int)substr((string)$v, 0, 4);
                    return $y >= 1900 && $y <= 2100;
                },
                'message' => __('End year must be between 1900 and 2100.'),
            ])
            ->add('end_date', 'endAfterStart', [
                'rule' => function ($value, $context) {
                    if (empty($value) || empty($context['data']['start_date'])) {
                        return true; // end optional or start will be defaulted
                    }
                    try {
                        $start = new FrozenDate($context['data']['start_date']);
                        $end   = new FrozenDate($value);
                    } catch (\Throwable $e) {
                        return false;
                    }
                    return $end > $start; // strictly later
                },
                'message' => __('End date must be later than the start date.'),
            ]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['participant_id'], 'Participants'));
        $rules->add($rules->existsIn(['account_id'], 'Accounts'));

        $rules->add(
            $rules->isUnique(
                ['participant_id', 'account_id'],
                'This participant is already linked to this support worker.'
            ),
            ['errorField' => 'account_id']
        );

        return $rules;
    }
}
