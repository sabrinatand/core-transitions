<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ParticipantRewards Model
 *
 * @property \App\Model\Table\RewardsTable&\Cake\ORM\Association\BelongsTo $Rewards
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\BelongsTo $Participants
 *
 * @method \App\Model\Entity\ParticipantReward newEmptyEntity()
 * @method \App\Model\Entity\ParticipantReward newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\ParticipantReward> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ParticipantReward get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\ParticipantReward findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\ParticipantReward patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\ParticipantReward> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ParticipantReward|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\ParticipantReward saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantReward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantReward>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantReward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantReward> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantReward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantReward>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantReward>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantReward> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ParticipantRewardsTable extends Table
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

        $this->setTable('participant_rewards');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Rewards', [
            'foreignKey' => 'reward_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Participants', [
            'className' => 'Accounts',
            'foreignKey' => 'participant_id',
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
            ->notEmptyString('reward_id');

        $validator
            ->notEmptyString('participant_id');

        $validator
            ->date('date_awarded')
            ->requirePresence('date_awarded', 'create')
            ->notEmptyDate('date_awarded');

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
        $rules->add($rules->isUnique(['reward_id', 'participant_id']), ['errorField' => 'reward_id']);
        $rules->add($rules->existsIn(['reward_id'], 'Rewards'), ['errorField' => 'reward_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        return $rules;
    }
}
