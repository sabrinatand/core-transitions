<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * NewsEvents Model
 *
 * @method \App\Model\Entity\NewsEvent newEmptyEntity()
 * @method \App\Model\Entity\NewsEvent newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\NewsEvent> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\NewsEvent get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\NewsEvent findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\NewsEvent patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\NewsEvent> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\NewsEvent|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\NewsEvent saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\NewsEvent>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NewsEvent>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NewsEvent>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NewsEvent> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NewsEvent>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NewsEvent>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NewsEvent>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NewsEvent> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class NewsEventsTable extends Table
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

        $this->setTable('news_events');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp', [
            'created' => 'created',
            'modified'=> 'modified',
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
            ->scalar('title')
            ->maxLength('title', 160)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

        $validator
            ->scalar('slug')
            ->maxLength('slug', 180)
            ->requirePresence('slug', 'create')
            ->notEmptyString('slug')
            ->add('slug', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('body')
            ->maxLength('body', 16777215)
            ->requirePresence('body', 'create')
            ->notEmptyString('body');

        $validator
            ->scalar('image_path')->maxLength('image_path', 255)->allowEmptyString('image_path')
            ->scalar('image_alt')->maxLength('image_alt', 160)->allowEmptyString('image_alt');

        $validator
        ->inList('kind', ['news','event']);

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
        $rules->add($rules->isUnique(['slug']), ['errorField' => 'slug']);

        return $rules;
    }
}
