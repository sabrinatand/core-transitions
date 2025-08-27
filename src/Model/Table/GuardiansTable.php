<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Guardians Model
 *
 * @property \App\Model\Table\AccountsTable&\Cake\ORM\Association\BelongsTo $Accounts
 *
 * @method \App\Model\Entity\Guardian newEmptyEntity()
 * @method \App\Model\Entity\Guardian newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Guardian> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Guardian get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Guardian findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Guardian patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Guardian> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Guardian|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Guardian saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Guardian>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Guardian> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class GuardiansTable extends Table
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

        $this->setTable('guardians');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Accounts', [
            'foreignKey' => 'account_id',
            'joinType' => 'INNER',
        ]);
        $this->addBehavior('NameCase', [
            'className' => \App\Model\Behavior\NameCaseBehavior::class,
            'fields' => ['name'],
            'on' => 'create',
        ]);
        $this->hasMany('GuardiansParticipants', [
            'foreignKey' => 'guardian_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);

        $this->belongsToMany('Participants', [
            'through' => 'GuardiansParticipants',
            'foreignKey' => 'guardian_id',
            'targetForeignKey' => 'participant_id',
            // optional: eager-load join data name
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
        $notWhitespaceOnly = fn($v) => $v === '' || trim((string)$v) !== '';
        $noTags            = fn($v) => $v === null || $v === '' || strip_tags((string)$v) === (string)$v;
        $noControlChars    = fn($v) => $v === null || $v === '' || !preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u', (string)$v);
        $hasLetters        = fn($v) => $v === null || $v === '' || preg_match('/[A-Za-z]/', (string)$v);
        $atLeastTwoLetters = fn($v) => $v === null || $v === '' || preg_match_all('/[A-Za-z]/', (string)$v) >= 2;

        $validator
            ->allowEmptyString('account_id')
            ->add('account_id', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        // Name
        $validator
            ->scalar('name')
            ->maxLength('name', 120)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', __('Name is required.'))
            ->add('name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Name is required.')])
            ->add('name', 'noTags',            ['rule' => $noTags,         'message' => __('HTML is not allowed.')])
            ->add('name', 'noControlChars',    ['rule' => $noControlChars, 'message' => __('Invalid characters.')])
            ->add('name', 'validCharacters',   ['rule' => $hasLetters,     'message' => __('Name must include letters.')])
            ->add('name', 'atLeastTwoLetters', ['rule' => $atLeastTwoLetters, 'message' => __('Name must contain at least 2 letters.')]);

        // Relationship (optional, but keep clean)
        $validator
            ->scalar('relationship_with_participant')
            ->maxLength('relationship_with_participant', 80)
            ->allowEmptyString('relationship_with_participant')
            ->add('relationship_with_participant', 'noTags',         ['rule' => $noTags,         'message' => __('HTML is not allowed.')])
            ->add('relationship_with_participant', 'noControlChars', ['rule' => $noControlChars, 'message' => __('Invalid characters.')]);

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
