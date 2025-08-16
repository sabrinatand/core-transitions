<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Guardians Model
 *
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Accounts
 *
 * @method \App\Model\Entity\Guardian newEmptyEntity()
 * @method \App\Model\Entity\Guardian newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Guardian> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Guardian get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Guardian findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Guardian patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Guardian> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Guardian|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Guardian saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class GuardiansTable extends Table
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

        $this->setTable('guardians');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType' => 'INNER',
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
            ->scalar('name')
            ->maxLength('name', 120)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->scalar('relationship_with_participant')
            ->maxLength('relationship_with_participant', 80)
            ->allowEmptyString('relationship_with_participant');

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
