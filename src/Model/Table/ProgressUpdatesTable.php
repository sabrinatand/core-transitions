<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\I18n\FrozenTime;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ProgressUpdatesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('progress_updates');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        // Participant is an Account (role may vary), do NOT filter here
        $this->belongsTo('Participants', [
            'className' => 'Accounts',
            'foreignKey' => 'participant_id',
            'joinType' => 'INNER',
        ]);

        // Do NOT restrict by role at the association level; enforce via buildRules()
        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
        ]);

        $this->belongsTo('Activities', [
            'foreignKey' => 'activity_id',
            'joinType' => 'LEFT',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        // Helpers
        $notWhitespaceOnly = static fn($v) => is_string($v) && trim($v) !== '';
        $noTags            = static fn($v) => $v === null || strip_tags((string)$v) === (string)$v;
        $noControlChars    = static fn($v) => $v === null || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);

        // FKs
        $validator
            ->integer('participant_id')
            ->requirePresence('participant_id', 'create')
            ->notEmptyString('participant_id', __('Participant is required.'));

        $validator
            ->integer('account_id')
            ->requirePresence('account_id', 'create')
            ->notEmptyString('account_id', __('Support worker is required.'));

        $validator->integer('activity_id')->allowEmptyString('activity_id');

        // Title (required, 5–60)
        $validator
            ->scalar('title')
            ->requirePresence('title', 'create')
            ->notEmptyString('title', __('Title is required.'))
            ->minLength('title', 5, __('Title must be at least 5 characters.'))
            ->maxLength('title', 60, __('Title cannot exceed 60 characters.'))
            ->add('title', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Title cannot be only spaces.'), 'last' => true])
            ->add('title', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in title.')])
            ->add('title', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Title contains invalid characters.')]);

        // Long text fields (required, 15–400)
        $longTextFields = [
            'support_provided',
            'overall_wellbeing',
            'progress_toward_goals',
            'concerns',
            'action_taken',
            'next_steps',
        ];
        foreach ($longTextFields as $f) {
            $validator
                ->scalar($f)
                ->requirePresence($f, 'create')
                ->notEmptyString($f, __('This field is required.'))
                ->minLength($f, 15, __('Please enter at least 15 characters.'))
                ->maxLength($f, 400, __('This field must be 400 characters or fewer.'))
                ->add($f, 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('This field cannot be only spaces.'), 'last' => true])
                ->add($f, 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed here.')])
                ->add($f, 'noControlChars',    ['rule' => $noControlChars, 'message' => __('This field contains invalid characters.')]);
        }

        // Times (TIME columns)
        $validator
            ->time('start_time')
            ->requirePresence('start_time', 'create')
            ->notEmptyTime('start_time', __('Start time is required.'));

        $validator
            ->time('finish_time')
            ->requirePresence('finish_time', 'create')
            ->notEmptyTime('finish_time', __('Finish time is required.'));

        // finish_time >= start_time (same-day comparison)
        $validator->add('finish_time', 'afterOrEqualStart', [
            'rule' => function ($finish, $context) {
                $data  = $context['data'] ?? [];
                $start = $data['start_time'] ?? null;
                if (!$start || !$finish) return true;
                try {
                    $s = new FrozenTime('today ' . (string)$start);
                    $f = new FrozenTime('today ' . (string)$finish);
                    return $f >= $s;
                } catch (\Throwable) {
                    return false;
                }
            },
            'message' => __('Finish time must be after or equal to start time.'),
        ]);

        return $validator;
    }

    /** Collapse whitespace but keep paragraph breaks for multiline fields. */
    private function normalizeMultiline(?string $s): ?string
    {
        if ($s === null) return null;
        $s = preg_replace('/[^\S\r\n]+/u', ' ', $s);
        $lines = array_map(static fn($l) => trim($l), preg_split("/\R/u", $s));
        while ($lines && $lines[0] === '') array_shift($lines);
        while ($lines && end($lines) === '') array_pop($lines);
        return implode(PHP_EOL, $lines);
    }

    /** Coerce anything time-ish to H:i:s string for TIME columns. */
    private function coerceTime(mixed $v): ?string
    {
        if ($v instanceof \DateTimeInterface) {
            return (new FrozenTime($v))->format('H:i:s');
        }
        $raw = trim((string)$v);
        if ($raw === '') return null;
        try {
            return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        if (isset($data['title']) && is_string($data['title'])) {
            $data['title'] = preg_replace('/\s+/u', ' ', trim($data['title']));
        }

        foreach (['support_provided','overall_wellbeing','progress_toward_goals','concerns','action_taken','next_steps'] as $f) {
            if (isset($data[$f]) && is_string($data[$f])) {
                $data[$f] = $this->normalizeMultiline($data[$f]);
            }
        }

        // Use offsetExists for ArrayObject
        foreach (['start_time','finish_time'] as $tf) {
            if ($data->offsetExists($tf)) {
                $coerced = $this->coerceTime($data[$tf]);
                if ($coerced !== null) {
                    $data[$tf] = $coerced;
                }
            }
        }
    }

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if ($entity->isDirty('title') && $entity->get('title') !== null) {
            $entity->set('title', preg_replace('/\s+/u', ' ', trim((string)$entity->get('title'))));
        }

        foreach (['support_provided','overall_wellbeing','progress_toward_goals','concerns','action_taken','next_steps'] as $f) {
            if ($entity->isDirty($f) && $entity->get($f) !== null) {
                $entity->set($f, $this->normalizeMultiline((string)$entity->get($f)));
            }
        }

        // Ensure TIME fields are H:i:s
        foreach (['start_time','finish_time'] as $tf) {
            if ($entity->isDirty($tf)) {
                $entity->set($tf, $this->coerceTime($entity->get($tf)));
            }
        }
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        // FK existence (no role filter here)
        $rules->add($rules->existsIn(['participant_id'], 'Participants'), ['errorField' => 'participant_id']);
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['activity_id'], 'Activities'), ['errorField' => 'activity_id']);

        // One shift note per activity
        $rules->add($rules->isUnique(
            ['activity_id'],
            'Each activity can only have one shift note.'
        ));

        // Account must be a support worker (role check decoupled from association)
        $rules->add(function ($entity) {
            if (!$entity->account_id) return false;
            $acc = $this->Accounts->find()
                ->select(['id','role'])
                ->where(['id' => $entity->account_id])
                ->first();
            return $acc && $acc->role === 'supportworker';
        }, 'accountRoleIsSupportWorker', [
            'errorField' => 'account_id',
            'message'    => 'Account must be a support worker.',
        ]);

        // Activity must be completed
        $rules->add(function ($entity) {
            if (!$entity->activity_id) {
                return true; // allow free-form notes without activity
            }
            $activity = $this->Activities->find()
                ->select(['id', 'status'])
                ->where(['id' => $entity->activity_id])
                ->first();

            if (!$activity) {
                return false;
            }

            // Accept several "done" variants
            return in_array($activity->status, ['done', 'completed', 'complete'], true);
        }, 'activityCompleted', [
            'errorField' => 'activity_id',
            'message' => 'Shift note can only be added when the activity is completed.',
        ]);

        return $rules;
    }
}

