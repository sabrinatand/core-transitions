<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Activities Model
 *
 * @property \App\Model\Table\NdisGoalsTable&\Cake\ORM\Association\BelongsTo $Goals
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\BelongsTo $Milestones
 * @property \App\Model\Table\SupportWorkersTable&\Cake\ORM\Association\BelongsTo $SupportWorkers
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\BelongsTo $Participants
 * @property \App\Model\Table\PhotosTable&\Cake\ORM\Association\HasMany $Photos
 *
 * @method \App\Model\Entity\Activity newEmptyEntity()
 * @method \App\Model\Entity\Activity newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Activity> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Activity get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Activity findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Activity patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Activity> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Activity|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Activity saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Activity> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ActivitiesTable extends Table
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

        $this->setTable('activities');
        $this->setDisplayField('title');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Goals', [
            'foreignKey' => 'goal_id',
            'className' => 'NdisGoals',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Milestones', [
            'foreignKey' => 'milestone_id',
        ]);
        $this->belongsTo('SupportWorkers', [
            'foreignKey' => 'support_worker_id',
        ]);
        $this->belongsTo('Participants', [
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Photos', [
            'foreignKey' => 'activity_id',
        ]);

        $this->getEventManager()->on('Model.beforeFind', function ($event, SelectQuery $q) {
            if (!$q->clause('order')) {
                $q->orderDesc('occurred_at');
            }
        });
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
            ->allowEmptyString('milestone_id');

        $validator
            ->allowEmptyString('support_worker_id');

        $validator->scalar('title')->maxLength('title', 120)->notEmptyString('title');

        $validator
            ->notEmptyString('participant_id');

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->scalar('location')
            ->maxLength('location', 200)
            ->allowEmptyString('location');

        $validator
            ->date('activity_date')
            ->requirePresence('activity_date', 'create')
            ->notEmptyDate('activity_date');

        $validator->scalar('status')->inList('status',
            ['scheduled','in_progress','done','cancelled'],
            'Invalid status.'
        )->notEmptyString('status');

        $validator->dateTime('occurred_at')->notEmptyDateTime('occurred_at');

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
        $rules->add($rules->existsIn(['milestone_id'], 'Milestones'), ['errorField' => 'milestone_id']);
        $rules->add($rules->existsIn(['support_worker_id'], 'SupportWorkers'), ['errorField' => 'support_worker_id']);
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);

        return $rules;
    }

    public function findRecentForParticipant(SelectQuery $q, array $opts)
    {
        $pid   = (int)($opts['participant_id'] ?? 0);
        $from  = $opts['from'] ?? null;
        $to    = $opts['to'] ?? null;
        $goal  = $opts['goal_id'] ?? null;
        $after = $opts['after'] ?? null; // for polling

        $q->where(['Activities.participant_id' => $pid]);

        if ($goal) {
            $q->where(['Activities.goal_id' => (int)$goal]);
        }
        if ($from) {
            $q->where(['Activities.occurred_at >=' => $from]);
        }
        if ($to) {
            $q->where(['Activities.occurred_at <=' => $to]);
        }
        if ($after) {
            $q->where(['Activities.occurred_at >' => $after]);
        }

        return $q
            ->contain(['Goals' => function ($q) {
                return $q->select(['Goals.id','Goals.title']);
            }])
            ->orderDesc('Activities.occurred_at');
    }
}
