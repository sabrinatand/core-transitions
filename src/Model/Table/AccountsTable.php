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
use Authentication\PasswordHasher\DefaultPasswordHasher;



/**
 * Accounts Model
 *
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\HasOne $Participants
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\HasMany $Photos
 * @property \App\Model\Table\ProgressUpdatesTable&\Cake\ORM\Association\HasMany $ProgressUpdates
 *
 * @method \App\Model\Entity\Account newEmptyEntity()
 * @method \App\Model\Entity\Account newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Account> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Account get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Account findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Account patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Account> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Account|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Account saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Account>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Account>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Account>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Account> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Account>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Account>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Account>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Account> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class AccountsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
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

// Guardians -> Participants (accounts with role=participant)
        $this->belongsToMany('Participants', [
            'className'        => 'Accounts',
            'through'          => 'GuardiansParticipants',
            'joinTable'        => 'guardians_participants',  // harmless redundancy but fine
            'foreignKey'       => 'account_id',              // guardian id on link table
            'targetForeignKey' => 'participant_id',          // participant id on link table
            'conditions'       => ['Participants.role' => 'participant'],
            'propertyName'     => 'participants',
            'sort'             => ['Participants.first_name' => 'ASC', 'Participants.last_name' => 'ASC'],
        ]);

        $this->belongsToMany('Guardians', [
            'className'        => 'Accounts',
            'through'          => 'GuardiansParticipants',
            'joinTable'        => 'guardians_participants',
            'foreignKey'       => 'participant_id',
            'targetForeignKey' => 'account_id',
            'conditions'       => ['Guardians.role' => 'guardian'],
        ]);
        if (!$this->associations()->has('SupportWorkers')) {
            $this->belongsToMany('SupportWorkers', [
                'className'        => 'Accounts',
                'through'          => 'ParticipantSupportWorkers',
                'foreignKey'       => 'participant_id',      // column on join table that points to the participant
                'targetForeignKey' => 'support_worker_id',   // column on join table that points to the worker
                'joinTable'        => 'participant_support_workers',
                'saveStrategy'     => 'append',
            ]);
        }

        $this->hasMany('NdisGoals', [
            'className'  => 'NdisGoals',
            'foreignKey' => 'participant_id',   // <-- on ndis_goals
        ]);
        if (!$this->associations()->has('Activities')) {
            $this->hasMany('Activities', [
                'foreignKey' => 'participant_id',
                'dependent' => false,
            ]);
        }
        if (!$this->associations()->has('Messages')) {
            $this->hasMany('Messages', [
                'foreignKey' => 'participant_id',
                'dependent' => false,
            ]);
        }
        if (!$this->associations()->has('ParticipantRewards')) {
            $this->hasMany('ParticipantRewards', [
                'foreignKey' => 'participant_id',
                'dependent' => false,
            ]);
        }
        if (!$this->associations()->has('ParticipantSupportWorkers')) {
            $this->hasMany('ParticipantSupportWorkers', [
                'foreignKey' => 'participant_id',
                'dependent' => false,
            ]);
        }

//        $this->hasOne('SupportWorkers', [
//            'foreignKey' => 'account_id',
//            'dependent' => true
//        ]);
//        $this->hasMany('Photos', [
//            'foreignKey' => 'account_id',
//        ]);
        if (!$this->associations()->has('Photos')) {
            $this->hasMany('Photos', [
                'foreignKey' => 'participant_id',
                'dependent' => false,
            ]);
        }
        $this->hasMany('ProgressUpdates', [
            'foreignKey' => 'account_id',
        ]);

// Support Worker -> Participants
        // SupportWorkers → Participants
        $this->belongsToMany('AssignedParticipants', [
            'className'        => 'Accounts',
            'joinTable'        => 'participant_support_workers',
            'foreignKey'       => 'account_id',
            'targetForeignKey' => 'participant_id',
            'conditions'       => ['AssignedParticipants.role' => 'participant'],
            'propertyName'     => 'assigned_participants',
        ]);


// Participant -> SupportWorkers
        $this->belongsToMany('SupportWorkers', [
            'className'        => 'Accounts',
            'joinTable'        => 'participant_support_workers',
            'foreignKey'       => 'participant_id',
            'targetForeignKey' => 'account_id',
            'conditions'       => ['SupportWorkers.role' => 'supportworker'],
            'propertyName'     => 'support_workers',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->maxLength('email', 100)
            ->requirePresence('email', 'create')
            ->notEmptyString('email', __('Email is required.'))
            // catches strings like "   " without duplicating the empty error
            ->add('email', 'notWhitespaceOnly', [
                'rule' => fn($value) => $value === '' || trim((string)$value) !== '',
                'message' => __('Email is required.'),
            ])
            // your regex first; stop on failure so Cake's email() doesn't also fire
            ->add('email', 'validFormat', [
                'rule' => fn($value) => empty($value) || preg_match(
                        '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-z]{2,}$/i',
                        (string)$value
                    ),
                'message' => __('Please enter a valid email address ( example@gmail.com ).'),
                'last' => true, // key: prevents duplicate format messages
            ])
            // Cake's built-in (still runs only if validFormat passed)
            ->email('email', false, __('Please enter a valid email ( example@gmail.com ).'))
            // you currently have both validator + rules checker uniqueness.
            // Consider removing this validator-level one to avoid double "already registered".
            ->add('email', 'unique', [
                'rule' => 'validateUnique',
                'provider' => 'table',
                'message' => __('This email is already registered.'),
            ]);

        $validator
            ->scalar('password')
            ->minLength('password', 8, __('Password must be at least 8 characters.'))
            ->maxLength('password', 20, __('Password must not exceed 20 characters.'))
            ->requirePresence('password', 'create')
            ->notEmptyString('password', __('Password is required.'))
            ->add('password', 'hasUppercase', [
                'rule' => ['custom', '/[A-Z]/'],
                'message' => __('Password must contain at least one uppercase letter.'),
            ])
            ->add('password', 'hasLowercase', [
                'rule' => ['custom', '/[a-z]/'],
                'message' => __('Password must contain at least one lowercase letter.'),
            ])
            ->add('password', 'hasNumber', [
                'rule' => ['custom', '/\d/'],
                'message' => __('Password must contain at least one number.'),
            ])
            ->add('password', 'hasSpecialChar', [
                'rule' => ['custom', '/[^A-Za-z0-9]/'],
                'message' => __('Password must contain at least one special character.'),
            ])
            ->add('password', 'noWhitespace', [
                'rule' => ['custom', '/^\S+$/'],
                'message' => __('Password must not contain spaces.'),
            ]);

        $validator
            ->requirePresence('confirm_password', 'create')
            ->add('confirm_password', 'match', [
                'rule' => ['compareWith', 'password'],
                'message' => __('Passwords do not match.'),
            ])
            ->notEmptyString('confirm_password', __('Please confirm your password'), 'create');


        $validator
            ->scalar('role')
            ->requirePresence('role', 'create')
            ->notEmptyString('role')
            ->inList('role', ['admin','guardian','participant','supportworker'], 'Invalid role selected.');

        $validator
            ->boolean('is_active')
            ->notEmptyString('is_active');
        $validator
            ->scalar('first_name')
            ->maxLength('first_name', 50)
            ->allowEmptyString('first_name');

        $validator
            ->scalar('last_name')
            ->maxLength('last_name', 50)
            ->allowEmptyString('last_name');

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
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
            ->add('password', 'hasUppercase', [
                'rule' => ['custom', '/[A-Z]/'],
                'message' => 'Password must contain at least one uppercase letter.',
            ])
            ->add('password', 'hasLowercase', [
                'rule' => ['custom', '/[a-z]/'],
                'message' => 'Password must contain at least one lowercase letter.',
            ])
            ->add('password', 'hasNumber', [
                'rule' => ['custom', '/\\d/'],
                'message' => 'Password must contain at least one number.',
            ])
            ->add('password', 'hasSpecialChar', [
                'rule' => ['custom', '/[^A-Za-z0-9]/'],
                'message' => 'Password must contain at least one special character.',
            ])
            ->add('password', 'noWhitespace', [
                'rule' => ['custom', '/^\\S+$/'],
                'message' => 'Password must not contain spaces.',
            ]);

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
