<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class NewsEventsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('news_events');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp', [
            'created'  => 'created',
            'modified' => 'modified',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        // Title
        $validator
            ->scalar('title')
            ->maxLength('title', 80, __('Title must be 80 characters or fewer.'))
            ->requirePresence('title', 'create')
            ->notEmptyString('title', __('Title is required.'))
            ->add('title', 'noAngle', [
                'rule'    => ['custom', '/^[^<>]*$/'],
                'message' => __('Angle brackets are not allowed.'),
            ]);

        // Slug (required; users can type caps/spaces, controller normalises before validate)
        $validator
            ->scalar('slug')
            ->requirePresence('slug', 'create', __('Slug is required.'))
            ->notEmptyString('slug', __('Slug is required.'))
            ->maxLength('slug', 80, __('Slug must be 80 characters or fewer.'))
            ->add('slug', 'format', [
                'rule' => ['custom', '/^[a-z0-9\-]+$/'],
                'message' => __('Slug may only contain lowercase letters, numbers, and hyphens after normalisation.'),
            ]);


        // Kind
        $validator
            ->scalar('kind')
            ->requirePresence('kind', 'create')
            ->notEmptyString('kind', __('Type is required.'))
            ->inList('kind', ['news', 'event'], __('Invalid type.'));

        // Body
        // Body
        $validator
            ->scalar('body')
            // keep this in sync with form (1500)
            ->maxLength('body', 1500, __('Content must be 1500 characters or fewer.'))
            ->requirePresence('body', 'create')
            ->notEmptyString('body', __('Content is required.'))
            ->add('body', 'noAngle', [
                'rule'    => ['custom', '/^[^<>]*$/'],
                'message' => __('Angle brackets are not allowed.'),
            ]);

        // Image path (set by controller)
        $validator
            ->scalar('image_path')
            ->maxLength('image_path', 255)
            ->allowEmptyString('image_path');

        // Image alt
        // Image alt
        $validator
            ->scalar('image_alt')
            ->maxLength('image_alt', 80, __('Image alt text must be 80 characters or fewer.'))
            ->allowEmptyString('image_alt')
            ->add('image_alt', 'noAngle', [
                'rule'    => ['custom', '/^[^<>]*$/'],
                'message' => __('Angle brackets are not allowed.'),
            ]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        // ensure slug is unique
        $rules->add($rules->isUnique(['slug']), [
            'errorField' => 'slug',
            'message'    => __('This slug is already used.'),
        ]);

        return $rules;
    }
}
