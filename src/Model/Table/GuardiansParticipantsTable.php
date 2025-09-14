<?php
// FILE: src/Model/Table/GuardiansParticipantsTable.php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\ORM\RulesChecker;

class GuardiansParticipantsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('guardians_participants');
        $this->setDisplayField('id');
        $this->setPrimaryKey(['id']);
//        $this->setPrimaryKey(['account_id','participant_id']);
        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created' => 'new',
                ],
            ],
        ]);
//        $this->belongsTo('Participants', [
//            'className' => 'Accounts',
//            'foreignKey' => 'participant_id',
//            'conditions' => ['Participants.role' => 'participant'],
//        ]);
//
//        $this->belongsTo('Guardians', [
//            'className' => 'Accounts',
//            'foreignKey' => 'account_id',
//            'conditions' => ['Guardians.role' => 'guardian'],
//        ]);
//
//        $this->belongsTo('Guardians', [
//            'foreignKey' => 'guardian_id',
//            'joinType'   => 'INNER',
//        ]);
        $this->belongsTo('Accounts', ['foreignKey' => 'account_id']);               // guardian
        $this->belongsTo('Participants', ['className' => 'Accounts', 'foreignKey' => 'participant_id']); // participant


    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('account_id')->greaterThanOrEqual('account_id', 1)
            ->requirePresence('account_id', 'create')->notEmptyString('account_id');

        $validator
            ->integer('participant_id')->greaterThanOrEqual('participant_id', 1)
            ->requirePresence('participant_id', 'create')->notEmptyString('participant_id');

        $validator
            ->scalar('relationship')->maxLength('relationship', 32)->allowEmptyString('relationship');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['account_id'], 'Accounts'));
        $rules->add($rules->existsIn(['participant_id'], 'Participants'));


        // important: stop duplicate links
        $rules->add($rules->isUnique(
            ['account_id', 'participant_id'],
            'This guardian is already linked to that participant.'
        ));

        return $rules;
    }

    public function beforeMarshal(\Cake\Event\EventInterface $event, \ArrayObject $data, \ArrayObject $options): void
    {
        if (isset($data['relationship'])) {
            $data['relationship'] = trim((string)$data['relationship']);
        }
    }
}
