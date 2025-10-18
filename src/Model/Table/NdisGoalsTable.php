<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\Event\EventInterface;
use Cake\Datasource\EntityInterface;
use Cake\I18n\FrozenDate;
use ArrayObject;

/**
 * NdisGoals Model
 *
 * @property \App\Model\Table\ParticipantsTable&\Cake\ORM\Association\BelongsTo $Participants
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Creators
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
            'className' => 'Accounts',
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);

        $this->hasMany('Activities', [
            'foreignKey' => 'goal_id',
        ]);

        $this->belongsTo('Creators', [
            'className'  => 'Accounts',
            'foreignKey' => 'created_by_id',
            'joinType'   => 'LEFT',
        ]);
    }

    /**
     * Default validation rules.
     */
    public function validationDefault(Validator $validator): Validator
    {
        // shared closures
        $notWhitespaceOnly = fn($v) => $v === '' || trim((string)$v) !== '';
        $noTags            = fn($v) => $v === null || $v === '' || strip_tags((string)$v) === (string)$v;
        $noControlChars    = fn($v) => $v === null || $v === '' || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);

        $validator
            ->integer('participant_id')
            ->requirePresence('participant_id', 'create')
            ->notEmptyString('participant_id', __('Participant is required.'));

        $validator
            ->scalar('title')
            ->maxLength('title', 50, __('Title cannot exceed 50 characters.'))
            ->requirePresence('title', 'create')
            ->notEmptyString('title', __('Title is required.'))
            ->add('title', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Title is required.'), 'last' => true])
            ->add('title', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in title.')])
            ->add('title', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Title contains invalid characters.')]);

        $validator
            ->scalar('description')
            ->allowEmptyString('description')
            ->maxLength('description', 200, __('Description must be 200 characters or fewer.'))
            ->add('description', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Description cannot be only spaces.'), 'last' => true])
            ->add('description', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in description.')])
            ->add('description', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Description contains invalid characters.')]);

        $validator
            ->scalar('status')
            ->requirePresence('status', 'create')
            ->notEmptyString('status')
            ->inList('status', ['planned','in_progress','completed','on_hold'], __('Invalid status.'));

        $validator
            ->allowEmptyDate('target_date')
            ->add('target_date', 'notPastOnCreate', [
                'rule' => function ($value, $context) {
                    if ($value === null || $value === '') {
                        return true;
                    }

                    if (!($context['newRecord'] ?? false)) {
                        return true;
                    }

                    try {
                        $d = $value instanceof \DateTimeInterface
                            ? FrozenDate::createFromFormat('Y-m-d', $value->format('Y-m-d'))
                            : new FrozenDate((string)$value);
                    } catch (\Throwable $e) {
                        return false;
                    }

                    return $d > FrozenDate::today();
                },
                'message' => __('Target date must be in the future if provided when creating a new goal.')
            ]);

        $validator
            ->scalar('difficulty')
            ->requirePresence('difficulty', 'create')
            ->notEmptyString('difficulty')
            ->inList('difficulty', ['easy','medium','hard'], __('Invalid difficulty.'));

        $validator
            ->boolean('show_on_dashboard')
            ->allowEmptyString('show_on_dashboard');

        return $validator;
    }

    // Normalize spaces early (don’t silently strip tags; validation rejects them)
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        foreach (['title', 'description'] as $f) {
            if (isset($data[$f]) && is_string($data[$f])) {
                $data[$f] = preg_replace('/\s+/u', ' ', trim((string)$data[$f]));
            }
        }
    }

    /**
     * Integrity rules
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), [
            'errorField' => 'participant_id'
        ]);

        // Rule 1: unique active goal title per participant
        $rules->add(function ($entity, $options) {
            if (empty($entity->participant_id) || trim((string)$entity->title) === '') {
                return true;
            }

            if ((int)$entity->is_archived !== 0) {
                return true; // only check active goals
            }

            $normalizedTitle = preg_replace('/\s+/u', ' ', trim((string)$entity->title));
            $conditions = [
                'participant_id' => (int)$entity->participant_id,
                'is_archived'    => 0,
                'title'          => $normalizedTitle,
            ];

            if (!$entity->isNew()) {
                $conditions['id !='] = (int)$entity->id;
            }

            return !$this->exists($conditions);
        }, 'uniqueActiveTitlePerParticipant', [
            'errorField' => 'title',
            'message'    => __('This participant already has another active goal with the same title.'),
        ]);

        // Rule 2: limit max 5 active goals per participant
        $rules->add(function ($entity, $options) {
            if (empty($entity->participant_id)) {
                return true;
            }

            if ((int)$entity->is_archived !== 0) {
                return true; // archived goals don’t count
            }

            $query = $this->find()
                ->where([
                    'participant_id' => (int)$entity->participant_id,
                    'is_archived'    => 0,
                ]);

            if (!$entity->isNew()) {
                $query->where(['id !=' => (int)$entity->id]);
            }

            $count = $query->count();

            return $count < 5;
        }, 'limitFiveActivePerParticipant', [
            'errorField' => 'participant_id',
            'message'    => __('This participant already has 5 active goals. Please archive an existing goal before creating a new one.'),
        ]);

        return $rules;
    }

    // Normalize whitespace & TitleCase the title server-side
    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if ($entity->isDirty('title')) {
            $t = preg_replace('/\s+/u', ' ', trim((string)$entity->title));
            // Title Case each word (simple approach)
            $t = mb_convert_case($t, MB_CASE_TITLE, 'UTF-8');
            $entity->set('title', $t);
        }

        if ($entity->isDirty('description') && $entity->description !== null) {
            $entity->set('description', preg_replace('/\s+/u', ' ', trim((string)$entity->description)));
        }
    }

    /**
     * 当目标归档时，把该目标下「scheduled / in_progress」活动批量置为 on_hold。
     * 反归档时不更改活动状态（保持 on_hold）。
     * - 满足 Checklist：
     *   1) 归档 ⇒ 进行中/已排期 活动 → on_hold
     *   2) on_hold 对参与者/监护人不可见（已在 ActivitiesTable 的 findVisibleForRole 中处理）
     *   3) 反归档保持 on_hold，后续再由支持人员编辑（前端/服务层控制可编辑性）
     */
    public function afterSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if (!$entity->isDirty('is_archived')) {
            return;
        }

        $wasArchived = (int)($entity->getOriginal('is_archived') ?? 0);
        $nowArchived = (int)$entity->get('is_archived');

        // only when transitioning 0 -> 1
        if ($wasArchived === 0 && $nowArchived === 1) {
            try {
                $this->Activities->updateAll(
                    ['status' => 'on_hold'],
                    [
                        'goal_id'   => (int)$entity->get('id'),
                        'status IN' => ['scheduled', 'in_progress'],
                    ]
                );
            } catch (\Throwable $e) {
                // 不中断保存，但记录错误到错误日志以便排查
                \Cake\Log\Log::error(sprintf(
                    '[NdisGoalsTable::afterSave] Failed to put activities on hold for goal #%d: %s',
                    (int)$entity->get('id'),
                    $e->getMessage()
                ));
            }
        }
    }

    public function findActiveByParticipant(SelectQuery $q, array $options): SelectQuery
    {
        $participantId = (int)($options['participantId'] ?? 0);
        $active = ['planned','in_progress','on_hold'];

        // 注意 Activities.status = 'done'（不是 'completed'）
        $completedExpr = $q->newExpr()->add(
            'SUM(CASE WHEN Activities.is_milestone = 1 AND Activities.status = "done" THEN 1 ELSE 0 END)'
        );

        return $q->select([
            'NdisGoals.id',
            'NdisGoals.title',
            'NdisGoals.description',
            'NdisGoals.status',
            'NdisGoals.target_date',
            'NdisGoals.difficulty',
            'total_milestones'     => $q->func()->count('Activities.id'),
            'completed_milestones' => $completedExpr,
            'NdisGoals.show_on_dashboard',
        ])
            ->leftJoinWith('Activities')
            ->where([
                'NdisGoals.participant_id' => $participantId,
                'NdisGoals.status IN'      => $active,
            ])
            ->groupBy('NdisGoals.id');
    }

    public function findActive(SelectQuery $q, array $opts = [])
    {
        return $q->where(['NdisGoals.is_archived' => 0]);
    }

    public function findArchived(SelectQuery $q, array $opts = [])
    {
        return $q->where(['NdisGoals.is_archived' => 1]);
    }

    public function beforeDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if ((int)$entity->get('is_archived') !== 1) {
            // Abort the delete; controller guard already shows a nice message.
            $event->stopPropagation();
            // Returning without deleting makes ->delete() return false.
        }
    }
}

