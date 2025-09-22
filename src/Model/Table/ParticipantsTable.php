<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ParticipantsTable extends Table
{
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

        $this->hasMany('Activities', ['foreignKey' => 'participant_id']);
        $this->hasMany('Messages',   ['foreignKey' => 'participant_id']);
        $this->hasMany('NdisGoals',  ['foreignKey' => 'participant_id']);
        $this->hasMany('ParticipantRewards',      ['foreignKey' => 'participant_id']);
        $this->hasMany('ParticipantSupportWorkers',['foreignKey' => 'participant_id','dependent' => true,'cascadeCallbacks' => true]);

        // 🔧 key fix: link to Accounts (support workers) via join.account_id
        $this->belongsToMany('SupportWorkers', [
            'className'        => 'Accounts',
            'through'          => 'ParticipantSupportWorkers',
            'joinTable'        => 'participant_support_workers',
            'foreignKey'       => 'participant_id',   // participants.id
            'targetForeignKey' => 'account_id',       // accounts.id (support worker)
            'conditions'       => ['SupportWorkers.role' => 'supportworker'],
            'propertyName'     => 'support_workers',
            'sort'             => ['SupportWorkers.first_name' => 'ASC', 'SupportWorkers.last_name' => 'ASC'],
        ]);

        $this->hasMany('ProgressUpdates', ['foreignKey' => 'participant_id']);

        $this->addBehavior('NameCase', [
            'className' => \App\Model\Behavior\NameCaseBehavior::class,
            'fields'    => ['first_name', 'last_name'],
            'on'        => 'create',
        ]);

        $this->hasMany('GuardiansParticipants', [
            'foreignKey' => 'participant_id',
            'dependent'  => true,
            'cascadeCallbacks' => true,
        ]);

        $this->belongsToMany('Guardians', [
            'through'          => 'GuardiansParticipants',
            'foreignKey'       => 'participant_id',
            'targetForeignKey' => 'guardian_id',
            'joinTable'        => 'guardians_participants',
        ]);

        $this->belongsToMany('GuardianAccounts', [
            'className'        => 'Accounts',
            'through'          => 'GuardiansParticipants',
            'foreignKey'       => 'participant_id',
            'targetForeignKey' => 'account_id',
            'joinTable'        => 'guardians_participants',
        ]);
    }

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

        $validator
            ->scalar('first_name')->maxLength('first_name', 30)->requirePresence('first_name', 'create')
            ->notEmptyString('first_name', __('First name is required.'))
            ->add('first_name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('First name is required.'), 'last' => true])
            ->add('first_name', 'noTags', ['rule' => $noTags, 'message' => __('HTML is not allowed.')])
            ->add('first_name', 'noControlChars', ['rule' => $noControlChars, 'message' => __('Invalid characters.')])
            ->add('first_name', 'validCharacters', ['rule' => $hasLetters, 'message' => __('First name must include letters.')])
            ->add('first_name', 'atLeastTwoLetters', ['rule' => $atLeastTwoLetters, 'message' => __('First name must contain at least 2 letters.')]);

        $validator
            ->scalar('last_name')->maxLength('last_name', 30)->requirePresence('last_name', 'create')
            ->notEmptyString('last_name', __('Last name is required.'))
            ->add('last_name', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Last name is required.'), 'last' => true])
            ->add('last_name', 'noTags', ['rule' => $noTags, 'message' => __('HTML is not allowed.')])
            ->add('last_name', 'noControlChars', ['rule' => $noControlChars, 'message' => __('Invalid characters.')])
            ->add('last_name', 'validCharacters', ['rule' => $hasLetters, 'message' => __('Last name must include letters.')])
            ->add('last_name', 'atLeastTwoLetters', ['rule' => $atLeastTwoLetters, 'message' => __('Last name must contain at least 2 letters.')]);

        $validator
            ->allowEmptyDate('date_of_birth')
            ->add('date_of_birth', 'realisticYear', [
                'rule' => function ($value) {
                    if ($value instanceof \DateTimeInterface) $year = (int)$value->format('Y');
                    else {
                        $s = (string)$value;
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) $year = (int)substr($s, 0, 4);
                        elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $s)) $year = (int)substr($s, 6, 4);
                        else return 'Date format must be YYYY-MM-DD or DD/MM/YYYY.';
                    }
                    $nowY = (int)date('Y');
                    if ($year < 1900) return 'Year must be 1900 or later.';
                    if ($year > $nowY) return 'Year cannot be in the future.';
                    return true;
                },
                'message' => 'Invalid date of birth.'
            ]);

        $validator
            ->scalar('diagnosis')->allowEmptyString('diagnosis')->maxLength('diagnosis', 300, __('Diagnosis must be 300 characters or fewer.'))
            ->add('diagnosis', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Diagnosis cannot be only spaces.'), 'last' => true])
            ->add('diagnosis', 'noTags', ['rule' => $noTags, 'message' => __('HTML is not allowed in diagnosis.')])
            ->add('diagnosis', 'noControlChars', ['rule' => $noControlChars, 'message' => __('Diagnosis contains invalid characters.')]);

        $validator
            ->scalar('notes')->allowEmptyString('notes')->maxLength('notes', 800, __('Notes must be 800 characters or fewer.'))
            ->add('notes', 'notWhitespaceOnly', ['rule' => $notWhitespaceOnly, 'message' => __('Notes cannot be only spaces.'), 'last' => true])
            ->add('notes', 'noTags', ['rule' => $noTags, 'message' => __('HTML is not allowed in notes.')])
            ->add('notes', 'noControlChars', ['rule' => $noControlChars, 'message' => __('Notes contain invalid characters.')]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['account_id']), ['errorField' => 'account_id']);
        $rules->add($rules->existsIn(['account_id'], 'Accounts'), ['errorField' => 'account_id']);
        return $rules;
    }
}
