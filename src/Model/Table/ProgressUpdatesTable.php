<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * ProgressUpdates Model
 *
 * @property \App\Model\Table\MilestonesTable&\Cake\ORM\Association\BelongsTo $Milestones
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\BelongsTo $Participants
 * @property \App\Model\Table\NdisGoalsTable&\Cake\ORM\Association\BelongsTo $Goals
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Accounts
 *
 * @method \App\Model\Entity\ProgressUpdate newEmptyEntity()
 * @method \App\Model\Entity\ProgressUpdate newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\ProgressUpdate> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\ProgressUpdate get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\ProgressUpdate findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\ProgressUpdate patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\ProgressUpdate> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\ProgressUpdate|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\ProgressUpdate saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\ProgressUpdate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProgressUpdate>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ProgressUpdate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProgressUpdate> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ProgressUpdate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProgressUpdate>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\ProgressUpdate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\ProgressUpdate> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ProgressUpdatesTable extends Table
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

        $this->setTable('progress_updates');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Participants', [
            'className' => 'Accounts',
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'conditions' => ['Accounts.role' => 'supportworker'],
        ]);
        $this->belongsTo('Activities', [
            'foreignKey' => 'activity_id',
            'joinType' => 'LEFT',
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
            ->notEmptyString('account_id');

        $validator
            ->allowEmptyString('activity_id');

        $validator
            ->allowEmptyString('title')
            ->allowEmptyString('support_provided')
            ->allowEmptyString('overall_wellbeing')
            ->allowEmptyString('progress_toward_goals')
            ->allowEmptyString('concerns')
            ->allowEmptyString('action_taken')
            ->allowEmptyString('next_steps');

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
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['activity_id'], 'Activities'), ['errorField' => 'activity_id']);

        $rules->add($rules->isUnique(
            ['activity_id'],
            'Each activity can only have one shift note.'
        ));

        $rules->add(function ($entity, $options) {
            if (!$entity->activity_id) {
                return false;
            }

            $Activities = $this->getAssociation('Activities')->getTarget();
            $activity = $Activities->find()
                ->select(['id', 'status'])
                ->where(['id' => $entity->activity_id])
                ->first();

            if (!$activity) {
                return false;
            }

            return $activity->status === 'done';
        }, 'activityCompleted', [
            'errorField' => 'activity_id',
            'message' => 'Shift note can only be added when the activity is completed.'
        ]);

        return $rules;
    }

}
