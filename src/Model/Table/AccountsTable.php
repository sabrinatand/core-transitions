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


/**
 * Accounts Model
 *
 * @property \App\Model\Table\AdminsTable&\Cake\ORM\Association\HasOne $Admins
 * @property \App\Model\Table\GuardiansTable&\Cake\ORM\Association\HasOne $Guardians
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\HasOne $Participants
 * @property \App\Model\Table\SupportWorkersTable&\Cake\ORM\Association\HasOne $SupportWorkers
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

        $this->hasOne('Admins', [
            'foreignKey' => 'account_id',
            'dependent' => true
        ]);
        $this->hasOne('Guardians', [
            'foreignKey' => 'account_id',
            'dependent' => true
        ]);
        $this->hasOne('Participants', [
            'foreignKey' => 'account_id',
            'dependent' => true
        ]);
        $this->hasOne('SupportWorkers', [
            'foreignKey' => 'account_id',
            'dependent' => true
        ]);
        $this->hasMany('Photos', [
            'foreignKey' => 'account_id',
        ]);
        $this->hasMany('ProgressUpdates', [
            'foreignKey' => 'account_id',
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
            ->email('email', false, __('Please enter a valid email ( example@gmail.com ).'))
            ->requirePresence('email', 'create')
            ->notEmptyString('email', __('Email is required.'))
            ->add('email', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('password')
            ->maxLength('password', 20, __('Password must not exceed 20 characters.'))
            ->minLength('password', 8, __('Password must be at least 8 characters.'))
            ->requirePresence('password', 'create')
            ->notEmptyString('password', __('Password is required.'));

        $validator
            ->scalar('role')
            ->requirePresence('role', 'create')
            ->notEmptyString('role')
            ->inList('role', ['admin','guardian','participant','supportworker'], 'Invalid role selected.');

        $validator
            ->boolean('is_active')
            ->notEmptyString('is_active');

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
            ->minLength('password', 8, 'Use at least 8 characters.');

        $validator->add('confirm_password', 'match', [
            'rule' => ['compareWith', 'password'],
            'message' => 'Passwords do not match.',
        ])->notEmptyString('confirm_password', 'Please confirm your password');

        return $validator;
    }

}
