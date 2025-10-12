<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\ORM\RulesChecker;

class GuardiansParticipantsTable extends Table
{
    /** Exact menu options from the Relationship select (excluding "_other") */
    private const REL_ENUM = [
        'Dad','Mum','Parent','Guardian','Grandparent','Sibling','Relative','Support Coordinator','GP',
    ];

    /** Obvious junk to reject when "Other…" is typed */
    private const REL_BANNED = ['n/a','na','none','nil','unknown','test','asdf','qwerty','???','zzz'];

    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('guardians_participants');
        $this->setDisplayField('id');
        $this->setPrimaryKey(['id']);

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created' => 'new',
                ],
            ],
        ]);

        $this->belongsTo('Accounts', ['foreignKey' => 'account_id']); // guardian
        $this->belongsTo('Participants', [
            'className' => 'Accounts',
            'foreignKey' => 'participant_id'
        ]); // participant
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('account_id')->greaterThanOrEqual('account_id', 1)
            ->requirePresence('account_id', 'create')->notEmptyString('account_id');

        $validator
            ->integer('participant_id')->greaterThanOrEqual('participant_id', 1)
            ->requirePresence('participant_id', 'create')->notEmptyString('participant_id');

        // Relationship: enum OR a valid "Other…" (3–32 chars, allowed chars, sane content)
        $validator
            ->scalar('relationship')
            ->requirePresence('relationship', 'create')
            ->notEmptyString('relationship', __('Relationship is required.'))
            ->maxLength('relationship', 32, __('Max 32 characters.'))
            ->add('relationship', 'enumOrValidOther', [
                'rule' => function ($value, $context) {
                    $value = (string)$value;
                    // If exact match to a menu option, accept
                    if (in_array($value, self::REL_ENUM, true)) {
                        return true;
                    }
                    // Otherwise must pass the "Other" rules
                    return self::isValidOther($value);
                },
                'message' => __('Please enter a clear relationship (3–32 chars, letters/numbers/space and basic punctuation only).'),
            ]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['account_id'], 'Accounts'));
        $rules->add($rules->existsIn(['participant_id'], 'Participants'));

        // prevent duplicate guardian→participant links
        $rules->add($rules->isUnique(
            ['account_id', 'participant_id'],
            'This guardian is already linked to that participant.'
        ));

        return $rules;
    }

    public function beforeMarshal(\Cake\Event\EventInterface $event, \ArrayObject $data, \ArrayObject $options): void
    {
        if (isset($data['relationship'])) {
            $raw  = (string)$data['relationship'];
            $norm = self::normaliseRelationship($raw);

            // If (case-insensitive) it equals a real menu item, snap to canonical form
            foreach (self::REL_ENUM as $canonical) {
                if (mb_strtolower($norm, 'UTF-8') === mb_strtolower($canonical, 'UTF-8')) {
                    $norm = $canonical;
                    break;
                }
            }

            $data['relationship'] = $norm;
        }
    }

    // -------- Helpers for validating/normalising "Other…" --------

    private static function isValidOther(string $v): bool
    {
        $v = trim($v);
        $len = mb_strlen($v, 'UTF-8');

        if ($v === '' || $len < 3 || $len > 32) {
            return false;
        }

        // Allowed characters only (Unicode letters/digits/space + mild punctuation)
        if (!preg_match('/^[\p{L}\p{N}\s\.,;&\-()\'\/]{3,32}$/u', $v)) {
            return false;
        }

        // At least two letters
        if (preg_match_all('/\p{L}/u', $v) < 2) {
            return false;
        }

        // Not numeric-only
        if (preg_match('/^\d+$/u', $v)) {
            return false;
        }

        // No long character runs like "aaaaa" (cap at 3)
        if (preg_match('/(.)\1{3,}/u', $v)) {
            return false;
        }

        // Obvious junk
        if (in_array(mb_strtolower($v, 'UTF-8'), self::REL_BANNED, true)) {
            return false;
        }

        // No leading/trailing punctuation
        if (preg_match('/^[\s\.,;&\-()\'\/]|[\s\.,;&\-()\'\/]$/u', $v)) {
            return false;
        }

        return true;
    }

    private static function normaliseRelationship(string $v): string
    {
        // collapse whitespace and trim
        $v = preg_replace('/\s+/u', ' ', trim($v) ?? '');
        // strip leading/trailing mild punctuation
        $v = preg_replace('/^[\s\.,;&\-()\'\/]+|[\s\.,;&\-()\'\/]+$/u', '', $v);

        if ($v === '') {
            return $v;
        }

        // Title-case per token; keep acronyms like GP, NDIS
        $tokens = preg_split('/(\s+|[\/\-])/u', $v, -1, PREG_SPLIT_DELIM_CAPTURE);
        $small  = ['of','and','the','for','to','a','an','in','on','at','by','or'];

        foreach ($tokens as $i => $t) {
            if ($t === null || $t === '') continue;
            if (preg_match('/^\s+$|^[\/\-]$/u', $t)) continue;

            $upper = mb_strtoupper($t, 'UTF-8');
            if (in_array($upper, ['GP','NDIS'], true)) {
                $tokens[$i] = $upper;
                continue;
            }

            $lower = mb_strtolower($t, 'UTF-8');
            if ($i > 0 && in_array($lower, $small, true)) {
                $tokens[$i] = $lower;
                continue;
            }

            $tokens[$i] =
                mb_strtoupper(mb_substr($lower, 0, 1, 'UTF-8'), 'UTF-8') .
                mb_substr($lower, 1, null, 'UTF-8');
        }

        $v = implode('', $tokens);

        // collapse excessive repeats to max 3
        $v = preg_replace('/(.)\1{3,}/u', '$1$1$1', $v);

        return $v;
    }
}
