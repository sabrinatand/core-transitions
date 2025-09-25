<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cake\I18n\FrozenDate;

/**
 * ParticipantSupportWorkers Model (junction)
 *
 * Columns: id, participant_id, account_id, start_date, end_date, created, modified
 *
 * Associations:
 *  - Participants: Accounts row with role=participant
 *  - Accounts:     Accounts row with role=supportworker (the SW)
 *
 * NOTE:
 *  Do NOT add an alias named "SupportWorkers" here — it collides with
 *  the BelongsToMany('SupportWorkers') you likely have on Participants/Accounts.
 */
class ParticipantSupportWorkersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('participant_support_workers');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        // Participant (Account with role=participant)
        $this->belongsTo('Participants', [
            'className'  => 'Accounts',
            'foreignKey' => 'participant_id',
            'joinType'   => 'INNER',
            'conditions' => ['Participants.role' => 'participant'],
        ]);

        // Support worker (Accounts alias, role-scoped)
        $this->belongsTo('Accounts', [
            'className'  => 'Accounts',
            'foreignKey' => 'account_id',
            'joinType'   => 'INNER',
            'conditions' => ['Accounts.role' => 'supportworker'],
        ]);

        // IMPORTANT:
        // Do NOT add a "SupportWorkers" alias here to avoid association name collisions.
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('participant_id', 'Select a participant.');

        $validator
            ->notEmptyString('account_id', 'Select a support worker.');

        // Enforce YYYY-MM-DD with a 4-digit year, then ensure it's a valid date
        $ymdMessage = 'Use format YYYY-MM-DD (4-digit year).';

        $validator
            ->scalar('start_date')
            ->add('start_date', 'ymdFormat', [
                'rule'    => ['custom', '/^\d{4}-\d{2}-\d{2}$/'],
                'message' => $ymdMessage,
            ])
            ->date('start_date', ['ymd'], 'Invalid start date.')
            ->requirePresence('start_date', 'create')
            ->notEmptyDate('start_date', 'Start date is required.');

        $validator
            ->scalar('end_date')
            ->allowEmptyDate('end_date')
            ->add('end_date', 'ymdFormatIfPresent', [
                'rule' => function ($value, $context) {
                    if ($value === null || $value === '') return true;
                    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$value);
                },
                'message' => $ymdMessage,
            ])
            ->date('end_date', ['ymd'], 'Invalid end date.');

        // end_date must be strictly later than start_date (when provided)
        $validator->add('end_date', 'afterStart', [
            'rule' => function ($value, $context) {
                if ($value === null || $value === '') {
                    return true; // optional end date
                }
                $start = $context['data']['start_date'] ?? null;
                if (!$start) return true; // start handled by its own rules

                try {
                    // Prefer strict parsing; fallback to FrozenDate ctor if needed
                    $s = FrozenDate::parseDate((string)$start, 'yyyy-MM-dd') ?? new FrozenDate($start);
                    $e = FrozenDate::parseDate((string)$value, 'yyyy-MM-dd') ?? new FrozenDate($value);
                } catch (\Throwable $e) {
                    return false;
                }
                return $e > $s;
            },
            'message' => 'End date must be later than start date.',
        ]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['participant_id'], 'Participants'));
        $rules->add($rules->existsIn(['account_id'], 'Accounts'));

        // Enforce one record per participant/support worker pair
        $rules->add(
            $rules->isUnique(
                ['participant_id', 'account_id'],
                'This participant is already linked to this support worker.'
            ),
            ['errorField' => 'account_id']
        );

        return $rules;
    }

    /**
     * Scope for "active" links as of today:
     *  start_date <= today AND (end_date IS NULL OR end_date >= today)
     */
    public function findActive($q)
    {
        $today = FrozenDate::today();
        return $q->where(['start_date <=' => $today])
            ->andWhere(function ($exp) use ($today) {
                return $exp->isNull('end_date')->or_(['end_date >=' => $today]);
            });
    }
}
