<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Milestones Model
 *
 * @property \App\Model\Table\NdisGoalsTable&\Cake\ORM\Association\BelongsTo $Goals
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\ProgressUpdatesTable&\Cake\ORM\Association\HasMany $ProgressUpdates
 * @property \App\Model\Table\RewardsTable&\Cake\ORM\Association\HasMany $Rewards
 *
 * @method \App\Model\Entity\Milestone newEmptyEntity()
 * @method \App\Model\Entity\Milestone newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Milestone> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Milestone get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Milestone findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Milestone patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Milestone> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Milestone|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Milestone saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Milestone>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Milestone> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class MilestonesTable extends Table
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

        $this->setTable('milestones');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Goals', [
            'foreignKey' => 'goal_id',
            'className' => 'NdisGoals',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Activities', [
            'foreignKey' => 'milestone_id',
        ]);
        $this->hasMany('ProgressUpdates', [
            'foreignKey' => 'milestone_id',
        ]);
        $this->hasMany('Rewards', [
            'foreignKey' => 'milestone_id',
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
            ->notEmptyString('goal_id');

        $validator
            ->scalar('title')
            ->maxLength('title', 200)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->boolean('is_completed')
            ->notEmptyString('is_completed');

        $validator
            ->date('due_date')
            ->allowEmptyDate('due_date');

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
        $rules->add($rules->existsIn(['goal_id'], 'Goals'), ['errorField' => 'goal_id']);

        return $rules;
    }
}
