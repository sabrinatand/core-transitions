<?php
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
        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created' => 'new',
                ],
            ],
        ]);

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

        // Relationship: required, max 32, whitelist
        $validator
            ->scalar('relationship')
            ->requirePresence('relationship', 'create')
            ->notEmptyString('relationship', __('Relationship is required.'))
            ->maxLength('relationship', 32, __('Max 32 characters.'));

        $validator->add('relationship', 'validChars', [
            'rule' => ['custom', '/^[\p{L}\p{N}\s\.,;&\-()\'\/]{1,32}$/u'],
            'message' => __('Use letters, numbers, spaces, and . , ; & - ( ) \' / only (max 32).'),
        ]);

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
