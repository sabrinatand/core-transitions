<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Rewards Model
 *
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\BelongsTo $Milestones
 * @property \App\Model\Table\ParticipantRewardsTable&\Cake\ORM\Association\HasMany $ParticipantRewards
 *
 * @method \App\Model\Entity\Reward newEmptyEntity()
 * @method \App\Model\Entity\Reward newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Reward> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Reward get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Reward findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Reward patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Reward> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Reward|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Reward saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Reward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Reward>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Reward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Reward> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Reward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Reward>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Reward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Reward> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class RewardsTable extends Table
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

        $this->setTable('rewards');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Milestones', [
            'foreignKey' => 'milestone_id',
        ]);
        $this->hasMany('ParticipantRewards', [
            'foreignKey' => 'reward_id',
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
            ->scalar('title')
            ->maxLength('title', 150)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('type')
            ->maxLength('type', 80)
            ->allowEmptyString('type');

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->allowEmptyString('milestone_id');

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
        $rules->add($rules->existsIn(['milestone_id'], 'Milestones'), ['errorField' => 'milestone_id']);

        return $rules;
    }
}
