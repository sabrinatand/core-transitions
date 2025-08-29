<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ParticipantSupportWorkers Model
 *
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\BelongsTo $Participants
 * @property \App\Model\Table\SupportWorkersTable&\Cake\ORM\Association\BelongsTo $SupportWorkers
 *
 * @method \App\Model\Entity\ParticipantSupportWorker newEmptyEntity()
 * @method \App\Model\Entity\ParticipantSupportWorker newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\ParticipantSupportWorker> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ParticipantSupportWorker get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\ParticipantSupportWorker findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\ParticipantSupportWorker patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\ParticipantSupportWorker> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ParticipantSupportWorker|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\ParticipantSupportWorker saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantSupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantSupportWorker>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantSupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantSupportWorker> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantSupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantSupportWorker>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ParticipantSupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ParticipantSupportWorker> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ParticipantSupportWorkersTable extends Table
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

        $this->setTable('participant_support_workers');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Participants', [
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('SupportWorkers', [
            'foreignKey' => 'support_worker_id',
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
            ->notEmptyString('participant_id');

        $validator
            ->notEmptyString('support_worker_id');

        $validator
            ->date('start_date')
            ->requirePresence('start_date', 'create')
            ->notEmptyDate('start_date');

        $validator
            ->date('end_date')
            ->allowEmptyDate('end_date');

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
        $rules->add($rules->isUnique(['participant_id', 'support_worker_id', 'start_date']), ['errorField' => 'participant_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);
        $rules->add($rules->existsIn(['support_worker_id'], 'SupportWorkers'), ['errorField' => 'support_worker_id']);

        return $rules;
    }

    public function findActive($q)
    {
        $today = FrozenDate::today();
        return $q->where([
            'start_date <=' => $today,
        ])->andWhere(function ($exp) use ($today) {
            return $exp->isNull('end_date')->or_(['end_date >=' => $today]);
        });
    }
}
