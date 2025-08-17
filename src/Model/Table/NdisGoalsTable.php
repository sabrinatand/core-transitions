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
 * NdisGoals Model
 *
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\BelongsTo $Participants
 *
 * @method \App\Model\Entity\NdisGoal newEmptyEntity()
 * @method \App\Model\Entity\NdisGoal newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\NdisGoal> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\NdisGoal get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\NdisGoal findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\NdisGoal patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\NdisGoal> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\NdisGoal|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\NdisGoal saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\NdisGoal>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NdisGoal>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NdisGoal>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NdisGoal> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NdisGoal>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NdisGoal>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NdisGoal>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NdisGoal> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class NdisGoalsTable extends Table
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

        $this->setTable('ndis_goals');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Participants', [
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Milestones', [
            'foreignKey' => 'goal_id',
            'dependent'  => false,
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
            ->scalar('title')
            ->maxLength('title', 200)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->scalar('status')
            ->requirePresence('status', 'create')
            ->notEmptyString('status')
            ->inList('status', ['planned','in_progress','completed','on_hold'], 'Invalid status.');


        $validator
            ->date('target_date')
            ->allowEmptyDate('target_date');

        $validator
            ->scalar('difficulty')
            ->requirePresence('difficulty', 'create')
            ->notEmptyString('difficulty')
            ->inList('difficulty', ['easy','medium','hard'], 'Invalid difficulty.');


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
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), [
            'errorField' => 'participant_id'
        ]);

        $rules->add(function ($entity, $options) {
            if (empty($entity->participant_id) || trim((string)$entity->title) === '') {
                return true;
            }

            $active = ['planned', 'in_progress','on_hold'];
            if (!in_array((string)$entity->status, $active, true)) {
                return true;
            }

            $normalizedTitle = preg_replace('/\s+/u', ' ', trim((string)$entity->title));

            $conditions = [
                'participant_id' => $entity->participant_id,
                'status IN' => $active,
                'title' => $normalizedTitle,
            ];
            if (!$entity->isNew()) {
                $conditions['id !='] = $entity->id;
            }

            return !$this->exists($conditions);
        }, 'uniqueActiveTitlePerParticipant', [
            'errorField' => 'title',
            'message' => __('This participant already has an active goal with the same title.'),
        ]);

        return $rules;
    }
    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if ($entity->isDirty('title')) {
            $entity->set('title', preg_replace('/\s+/u', ' ', trim((string)$entity->title)));
        }
    }

    public function findActiveByParticipant(SelectQuery $q, array $options): SelectQuery
    {
        $participantId = (int)($options['participantId'] ?? 0);
        $active = ['planned','in_progress','on_hold'];

        $completedExpr = $q->newExpr()->add(
            'SUM(CASE WHEN Milestones.is_completed = 1 THEN 1 ELSE 0 END)'
        );

        return $q->select([
            'NdisGoals.id', 'NdisGoals.title', 'NdisGoals.description',
            'NdisGoals.status', 'NdisGoals.target_date', 'NdisGoals.difficulty',
            'total_milestones'     => $q->func()->count('Milestones.id'),
            'completed_milestones' => $completedExpr,
        ])
            ->leftJoinWith('Milestones')
            ->where([
                'NdisGoals.participant_id' => $participantId,
                'NdisGoals.status IN'      => $active,
            ])
            ->group('NdisGoals.id');
    }
}
