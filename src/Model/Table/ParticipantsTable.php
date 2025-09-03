<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Participants Model
 *
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Accounts
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\MessagesTable&\Cake\ORM\Association\HasMany $Messages
 * @property \App\Model\Table\NdisGoalsTable&\Cake\ORM\Association\HasMany $NdisGoals
 * @property \App\Model\Table\ParticipantRewardsTable&\Cake\ORM\Association\HasMany $ParticipantRewards
 * @property \App\Model\Table\ParticipantSupportWorkersTable&\Cake\ORM\Association\HasMany $ParticipantSupportWorkers
 * @property \App\Model\Table\ProgressUpdatesTable&\Cake\ORM\Association\HasMany $ProgressUpdates
 *
 * @method \App\Model\Entity\Participant newEmptyEntity()
 * @method \App\Model\Entity\Participant newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Participant> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Participant get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Participant findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Participant patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Participant> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Participant|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Participant saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Participant>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Participant>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Participant>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Participant> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Participant>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Participant>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Participant>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Participant> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class ParticipantsTable extends Table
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

        $this->setTable('participants');
        $this->setDisplayField('first_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Activities', [
            'foreignKey' => 'participant_id',
        ]);
        $this->hasMany('Messages', [
            'foreignKey' => 'participant_id',
        ]);
        $this->hasMany('NdisGoals', [
            'foreignKey' => 'participant_id',
        ]);
        $this->hasMany('ParticipantRewards', [
            'foreignKey' => 'participant_id',
        ]);
        $this->hasMany('ParticipantSupportWorkers', [
            'foreignKey' => 'participant_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);
        $this->belongsToMany('SupportWorkers', [
            'through'          => 'ParticipantSupportWorkers',
            'foreignKey'       => 'participant_id',
            'targetForeignKey' => 'support_worker_id',
            'joinTable'        => 'participant_support_workers',
        ]);
        $this->hasMany('ProgressUpdates', [
            'foreignKey' => 'participant_id',
        ]);
        $this->addBehavior('NameCase', [
            'className' => \App\Model\Behavior\NameCaseBehavior::class,
            'fields' => ['first_name', 'last_name'],
            'on' => 'create',
        ]);
        $this->hasMany('GuardiansParticipants', [
            'foreignKey' => 'participant_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);

        $this->belongsToMany('Guardians', [
            'through' => 'GuardiansParticipants',
            'foreignKey' => 'participant_id',
            'targetForeignKey' => 'guardian_id',
            'joinTable' => 'guardians_participants',
        ]);
        $this->belongsToMany('GuardianAccounts', [
            'className' => 'Accounts',
            'through' => 'GuardiansParticipants',
            'foreignKey' => 'participant_id',
            'targetForeignKey' => 'account_id',
            'joinTable' => 'guardians_participants',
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
        // why: reuse closures to keep messages consistent and avoid HTML/control chars
        $notWhitespaceOnly = fn($v) => $v === '' || trim((string)$v) !== '';
        $noTags            = fn($v) => $v === null || $v === '' || strip_tags((string)$v) === (string)$v;
        $noControlChars    = fn($v) => $v === null || $v === '' || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);
        $hasLetters        = fn($v) => $v === null || $v === '' || preg_match('/[A-Za-z]/', (string)$v);
        $atLeastTwoLetters = fn($v) => $v === null || $v === '' || preg_match_all('/[A-Za-z]/', (string)$v) >= 2;

        $validator
            ->allowEmptyString('account_id')
            ->add('account_id', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        // First name
        $validator
            ->scalar('first_name')
            ->maxLength('first_name', 30)
            ->requirePresence('first_name', 'create')
            ->notEmptyString('first_name', __('First name is required.'))
            ->add('first_name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('First name is required.'), 'last' => true])
            ->add('first_name', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed.')])
            ->add('first_name', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Invalid characters.')])
            ->add('first_name', 'validCharacters',   ['rule' => $hasLetters,     'message' => __('First name must include letters.')])
            ->add('first_name', 'atLeastTwoLetters', ['rule' => $atLeastTwoLetters, 'message' => __('First name must contain at least 2 letters.')]);

        // Last name
        $validator
            ->scalar('last_name')
            ->maxLength('last_name', 30)
            ->requirePresence('last_name', 'create')
            ->notEmptyString('last_name', __('Last name is required.'))
            ->add('last_name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Last name is required.'), 'last' => true])
            ->add('last_name', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed.')])
            ->add('last_name', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Invalid characters.')])
            ->add('last_name', 'validCharacters',   ['rule' => $hasLetters,     'message' => __('Last name must include letters.')])
            ->add('last_name', 'atLeastTwoLetters', ['rule' => $atLeastTwoLetters, 'message' => __('Last name must contain at least 2 letters.')]);

        // DOB (optional)
        $validator
            ->allowEmptyDate('date_of_birth')
            ->add('date_of_birth', 'realisticYear', [
                'rule' => function ($value, $context) {
                    if ($value instanceof \DateTimeInterface) {
                        $year = (int)$value->format('Y');
                    } else {
                        $s = (string)$value;
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
                            $year = (int)substr($s, 0, 4);
                        } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $s)) {
                            $year = (int)substr($s, 6, 4);
                        } else {
                            return 'Date format must be YYYY-MM-DD or DD/MM/YYYY.';
                        }
                    }

                    $nowY = (int)date('Y');
                    if ($year < 1900) {
                        return 'Year must be 1900 or later.';
                    }
                    if ($year > $nowY) {
                        return 'Year cannot be in the future.';
                    }

                    return true;
                },
                // this is a fallback, used only if the function returns false
                'message' => 'Invalid date of birth.'
            ]);


        // Diagnosis — shorter, plain text only
        $validator
            ->scalar('diagnosis')
            ->allowEmptyString('diagnosis')
            ->maxLength('diagnosis', 300, __('Diagnosis must be 300 characters or fewer.'))
            ->add('diagnosis', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Diagnosis cannot be only spaces.'), 'last' => true])
            ->add('diagnosis', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in diagnosis.')])
            ->add('diagnosis', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Diagnosis contains invalid characters.')]);

        // Notes — shorter, plain text only
        $validator
            ->scalar('notes')
            ->allowEmptyString('notes')
            ->maxLength('notes', 800, __('Notes must be 800 characters or fewer.'))
            ->add('notes', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Notes cannot be only spaces.'), 'last' => true])
            ->add('notes', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed in notes.')])
            ->add('notes', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Notes contain invalid characters.')]);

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
