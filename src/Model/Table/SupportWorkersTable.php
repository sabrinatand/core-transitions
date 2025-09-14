<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * SupportWorkers Model
 *
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Accounts
 * @property \App\Model\Table\ActivitiesTable&\Cake\ORM\Association\HasMany $Activities
 * @property \App\Model\Table\ParticipantSupportWorkersTable&\Cake\ORM\Association\HasMany $ParticipantSupportWorkers
 *
 * @method \App\Model\Entity\SupportWorker newEmptyEntity()
 * @method \App\Model\Entity\SupportWorker newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\SupportWorker> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\SupportWorker get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\SupportWorker findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\SupportWorker patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\SupportWorker> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\SupportWorker|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\SupportWorker saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\SupportWorker>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\SupportWorker> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class SupportWorkersTable extends Table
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

        $this->setTable('accounts');
        $this->setAlias('SupportWorkers');
        $this->setDisplayField('first_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsToMany('Participants', [
            'through'          => 'ParticipantSupportWorkers',
            'foreignKey'       => 'support_worker_id',
            'targetForeignKey' => 'participant_id',
            'joinTable'        => 'participant_support_workers',
        ]);
        $this->hasMany('Activities', [
            'foreignKey' => 'support_worker_id',
        ]);
        $this->hasMany('ParticipantSupportWorkers', [
            'foreignKey' => 'support_worker_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);
        $this->addBehavior('NameCase', [
            'className' => \App\Model\Behavior\NameCaseBehavior::class,
            'fields' => ['first_name', 'last_name'],
            'on' => 'create',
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
            ->add('first_name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('First name is required.')])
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
            ->add('last_name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Last name is required.')])
            ->add('last_name', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed.')])
            ->add('last_name', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Invalid characters.')])
            ->add('last_name', 'validCharacters',   ['rule' => $hasLetters,     'message' => __('Last name must include letters.')])
            ->add('last_name', 'atLeastTwoLetters', ['rule' => $atLeastTwoLetters, 'message' => __('Last name must contain at least 2 letters.')]);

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
