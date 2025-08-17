<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * SupportWorkers Model
 *
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Accounts
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\ParticipantSupportWorkersTable&\Cake\ORM\Association\HasMany $ParticipantSupportWorkers
 *
 * @method \App\Model\Entity\SupportWorker newEmptyEntity()
 * @method \App\Model\Entity\SupportWorker newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\SupportWorker> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\SupportWorker get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\SupportWorker findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\SupportWorker patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\SupportWorker> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\SupportWorker|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\SupportWorker saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class SupportWorkersTable extends Table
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

        $this->setTable('support_workers');
        $this->setDisplayField('first_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Activities', [
            'foreignKey' => 'support_worker_id',
        ]);
        $this->hasMany('ParticipantSupportWorkers', [
            'foreignKey' => 'support_worker_id',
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
            ->allowEmptyString('account_id')
            ->add('account_id', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('first_name')
            ->maxLength('first_name', 80)
            ->requirePresence('first_name', 'create')
            ->notEmptyString('first_name');

        $validator
            ->scalar('last_name')
            ->maxLength('last_name', 80)
            ->requirePresence('last_name', 'create')
            ->notEmptyString('last_name');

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
        $rules->add($rules->isUnique(['account_id']), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);

        return $rules;
    }
}
