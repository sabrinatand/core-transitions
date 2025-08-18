<?php
declare(strict_types=1);

namespace App\Model\Behavior;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Behavior;

class NameCaseBehavior extends Behavior
{
    protected array $_defaultConfig = [
        'fields' => [],     // e.g. ['first_name','last_name']
        'on'     => 'create', // 'create' | 'both'
        'lowerRest' => false, // keep original casing by default
    ];

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $on = (string)$this->getConfig('on');
        if ($on === 'create' && !$entity->isNew()) {
            return;
        }

        foreach ((array)$this->getConfig('fields') as $field) {
            if (!$entity->has($field)) {
                continue;
            }
            $value = (string)$entity->get($field);
            $entity->set($field, $this->titleCaseWords($value, (bool)$this->getConfig('lowerRest')));
        }
    }

    protected function titleCaseWords(string $value, bool $lowerRest): string
    {
        $value = trim($value);
        if ($value === '') {
            return $value;
        }

        // Uppercase letters at start or after space/hyphen/apostrophe. Leaves others as-is.
        return preg_replace_callback(
            '/(^|[\s\'\-])(\p{L})(\p{L}*)/u',
            static function (array $m) use ($lowerRest): string {
                $head = mb_strtoupper($m[2], 'UTF-8');
                $tail = $lowerRest ? mb_strtolower($m[3], 'UTF-8') : $m[3];
                return $m[1] . $head . $tail;
            },
            $value
        ) ?? $value;
    }
}
