<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\Event\EventInterface;
use Cake\Datasource\EntityInterface;
use ArrayObject;

class AccountsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('accounts');
        $this->setDisplayField('email');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->hasMany('GuardiansParticipants', [
            'foreignKey' => 'account_id',
            'dependent'  => true,
        ]);

        // Guardians -> Participants
        $this->belongsToMany('Participants', [
            'className'        => 'Accounts',
            'through'          => 'GuardiansParticipants',
            'joinTable'        => 'guardians_participants',
            'foreignKey'       => 'account_id',      // guardian id
            'targetForeignKey' => 'participant_id',  // participant id
            'conditions'       => ['Participants.role' => 'participant'],
            'propertyName'     => 'participants',
            'sort'             => ['Participants.first_name' => 'ASC', 'Participants.last_name' => 'ASC'],
        ]);

        $this->belongsToMany('Guardians', [
            'className'        => 'Accounts',
            'through'          => 'GuardiansParticipants',
            'joinTable'        => 'guardians_participants',
            'foreignKey'       => 'participant_id',  // participant id
            'targetForeignKey' => 'account_id',      // guardian id
            'conditions'       => ['Guardians.role' => 'guardian'],
        ]);

        // ---- Participant ⇆ Support Worker links (via participant_support_workers) ----

        // For PARTICIPANT accounts: list their SUPPORT WORKERS
        $this->belongsToMany('SupportWorkers', [
            'className'        => 'Accounts',
            'through'          => 'ParticipantSupportWorkers',
            'joinTable'        => 'participant_support_workers',
            'foreignKey'       => 'participant_id',   // points to THIS account (participant)
            'targetForeignKey' => 'account_id',       // points to the worker's account
            'conditions'       => ['SupportWorkers.role' => 'supportworker'],
            'propertyName'     => 'support_workers',
            'sort'             => ['SupportWorkers.first_name' => 'ASC', 'SupportWorkers.last_name' => 'ASC'],
        ]);

        // For SUPPORT WORKER accounts: list their ASSIGNED PARTICIPANTS
        $this->belongsToMany('AssignedParticipants', [
            'className'        => 'Accounts',
            'through'          => 'ParticipantSupportWorkers',
            'joinTable'        => 'participant_support_workers',
            'foreignKey'       => 'account_id',       // points to THIS account (support worker)
            'targetForeignKey' => 'participant_id',   // points to the participant's account
            'conditions'       => ['AssignedParticipants.role' => 'participant'],
            'propertyName'     => 'assigned_participants',
            'sort'             => ['AssignedParticipants.first_name' => 'ASC', 'AssignedParticipants.last_name' => 'ASC'],
        ]);

        // ------------------------------------------------------------------------------

        // One-to-manys that hang off the participant account_id
        $this->hasMany('NdisGoals', ['className'=>'NdisGoals','foreignKey'=>'participant_id']);
        $this->hasMany('Activities',         ['foreignKey' => 'participant_id', 'dependent' => false]);
        $this->hasMany('Messages',           ['foreignKey' => 'participant_id', 'dependent' => false]);
        $this->hasMany('ParticipantRewards', ['foreignKey' => 'participant_id', 'dependent' => false]);
        $this->hasMany('ParticipantSupportWorkers', ['foreignKey' => 'participant_id', 'dependent' => false]);
        $this->hasMany('Photos', ['foreignKey' => 'participant_id', 'dependent' => false]);

        // Misc
        $this->hasMany('ProgressUpdates', ['foreignKey' => 'account_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->maxLength('email', 100)
            ->requirePresence('email', 'create')
            ->notEmptyString('email', __('Email is required.'))
            ->add('email', 'notWhitespaceOnly', [
                'rule' => fn($value) => $value === '' || trim((string)$value) !== '',
                'message' => __('Email is required.'),
            ])
            ->add('email', 'validFormat', [
                'rule' => fn($value) => empty($value) || preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-z]{2,}$/i', (string)$value),
                'message' => __('Please enter a valid email address ( example@gmail.com ).'),
                'last' => true,
            ])
            ->email('email', false, __('Please enter a valid email ( example@gmail.com ).'))
            ->add('email', 'unique', ['rule' => 'validateUnique', 'provider' => 'table', 'message' => __('This email is already registered.')]);

        $validator
            ->scalar('password')->minLength('password', 8, __('Password must be at least 8 characters.'))
            ->maxLength('password', 20, __('Password must not exceed 20 characters.'))
            ->requirePresence('password', 'create')->notEmptyString('password', __('Password is required.'))
            ->add('password', 'hasUppercase', ['rule' => ['custom', '/[A-Z]/'], 'message' => __('Password must contain at least one uppercase letter.')])
            ->add('password', 'hasLowercase', ['rule' => ['custom', '/[a-z]/'], 'message' => __('Password must contain at least one lowercase letter.')])
            ->add('password', 'hasNumber',    ['rule' => ['custom', '/\d/'],    'message' => __('Password must contain at least one number.')])
            ->add('password', 'hasSpecialChar',['rule' => ['custom', '/[^A-Za-z0-9]/'], 'message' => __('Password must contain at least one special character.')])
            ->add('password', 'noWhitespace', ['rule' => ['custom', '/^\S+$/'], 'message' => __('Password must not contain spaces.')]);

        $validator
            ->requirePresence('confirm_password', 'create')
            ->add('confirm_password', 'match', ['rule' => ['compareWith', 'password'], 'message' => __('Passwords do not match.')])
            ->notEmptyString('confirm_password', __('Please confirm your password'), 'create');

        $validator
            ->scalar('role')->requirePresence('role', 'create')->notEmptyString('role')
            ->inList('role', ['admin','guardian','participant','supportworker'], 'Invalid role selected.');

        $validator->boolean('is_active')->notEmptyString('is_active');
        $validator
            ->scalar('first_name')->maxLength('first_name', 50)
            ->requirePresence('first_name', function ($context) { return true; }) // both create & update
            ->notEmptyString('first_name', __('First name is required.'));
        $validator
            ->scalar('last_name')->maxLength('last_name', 50)
            ->requirePresence('last_name', function ($context) { return true; })  // both create & update
            ->notEmptyString('last_name', __('Last name is required.'));
        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email']), ['errorField' => 'email']);
        return $rules;
    }

    public function beforeDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if (!empty($entity->is_super_admin)) {
            $event->stopPropagation();
            $event->setResult(false);
            return;
        }
    }

    public function validationPasswordReset(Validator $validator): Validator
    {
        $validator
            ->requirePresence('password')
            ->notEmptyString('password', 'Please enter a password')
            ->minLength('password', 8, 'Use at least 8 characters.')
            ->maxLength('password', 20, 'Password must not exceed 20 characters.')
            ->add('password', 'hasUppercase', ['rule' => ['custom', '/[A-Z]/'], 'message' => 'Password must contain at least one uppercase letter.'])
            ->add('password', 'hasLowercase', ['rule' => ['custom', '/[a-z]/'], 'message' => 'Password must contain at least one lowercase letter.'])
            ->add('password', 'hasNumber',    ['rule' => ['custom', '/\\d/'],   'message' => 'Password must contain at least one number.'])
            ->add('password', 'hasSpecialChar',['rule' => ['custom', '/[^A-Za-z0-9]/'], 'message' => 'Password must contain at least one special character.'])
            ->add('password', 'noWhitespace', ['rule' => ['custom', '/^\\S+$/'], 'message' => 'Password must not contain spaces.']);

        $validator->add('confirm_password', 'match', [
            'rule' => ['compareWith', 'password'],
            'message' => 'Passwords do not match.',
        ])->notEmptyString('confirm_password', 'Please confirm your password');

        return $validator;
    }

    public function findParticipants(SelectQuery $query, array $options)
    {
        return $query->where([$this->getAlias() . '.role' => 'participant']);
    }
}
