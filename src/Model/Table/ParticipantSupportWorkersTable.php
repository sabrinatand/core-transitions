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

        // Support worker as a generic Accounts alias (role-scoped)
        // Use this association in queries/contain instead of a "SupportWorkers" alias
        $this->belongsTo('Accounts', [
            'className'  => 'Accounts',
            'foreignKey' => 'account_id',
            'joinType'   => 'INNER',
            'conditions' => ['Accounts.role' => 'supportworker'],
        ]);

        // IMPORTANT:
        // Removed/omitted: $this->belongsTo('SupportWorkers', [...])
        // to avoid: "The existing `SupportWorkers` association on `ParticipantSupportWorkers`
        // is incompatible with the `SupportWorkers` association on `Accounts`"
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('participant_id', 'Select a participant.');

        $validator
            ->notEmptyString('account_id', 'Select a support worker.');

        $validator
            ->date('start_date')
            ->requirePresence('start_date', 'create')
            ->notEmptyDate('start_date', 'Start date is required.');

        $validator
            ->date('end_date')
            ->allowEmptyDate('end_date');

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

    public function findActive($q)
    {
        $today = FrozenDate::today();
        return $q->where(['start_date <=' => $today])
            ->andWhere(function ($exp) use ($today) {
                return $exp->isNull('end_date')->or_(['end_date >=' => $today]);
            });
    }
}
