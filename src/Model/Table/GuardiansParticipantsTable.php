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
        $this->setDisplayField('guardian_id');

        $this->setPrimaryKey(['guardian_id', 'participant_id']);

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created' => 'new',
                ],
            ],
        ]);

        $this->belongsTo('Guardians', [
            'foreignKey' => 'guardian_id',
            'joinType'   => 'INNER',
        ]);
        $this->belongsTo('Participants', [
            'foreignKey' => 'participant_id',
            'joinType'   => 'INNER',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('guardian_id')
            ->requirePresence('guardian_id', 'create')
            ->notEmptyString('guardian_id');

        $validator
            ->integer('participant_id')
            ->requirePresence('participant_id', 'create')
            ->notEmptyString('participant_id');

        $validator
            ->scalar('relationship')
            ->maxLength('relationship', 32)
            ->allowEmptyString('relationship');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['guardian_id'], 'Guardians'));
        $rules->add($rules->existsIn(['participant_id'], 'Participants'));

        return $rules;
    }
}
