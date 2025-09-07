<?php
namespace App\Service\Access;

use Cake\Datasource\FactoryLocator;
use Cake\I18n\FrozenDate;

class AssignmentAccess
{
    private $tables;

    public function __construct(?\Cake\Datasource\Locator\LocatorInterface $tables = null)
    {
        $this->tables = $tables ?: FactoryLocator::get('Table');
    }

    private function today(): FrozenDate
    {
        return FrozenDate::today('Australia/Melbourne');
    }

    // ------------------ SUPPORT WORKER ------------------
    public function isAssignedTodayByAccount(int $accountId, int $participantId): bool
    {
        $today = $this->today();
        return $this->tables->get('ParticipantSupportWorkers')->exists([
            'participant_id'   => $participantId,
            'account_id'       => $accountId,   // ✅ 直接用 account_id
            'start_date <='    => $today,
            'OR' => [
                ['end_date IS' => null],
                ['end_date >=' => $today],
            ],
        ]);
    }

    public function assignedParticipantIdsForTodayByAccount(int $accountId): array
    {
        $today = $this->today();
        $rows = $this->tables->get('ParticipantSupportWorkers')->find()
            ->select(['participant_id'])
            ->where([
                'account_id'    => $accountId,   // ✅ 直接用 account_id
                'start_date <=' => $today,
                'OR' => [
                    ['end_date IS' => null],
                    ['end_date >=' => $today],
                ],
            ])
            ->enableHydration(false)
            ->all();

        return array_values(array_unique(array_map(
            fn($r) => (int)$r['participant_id'],
            $rows->toArray()
        )));
    }

    // ------------------ GUARDIAN ------------------

    public function participantIdsForGuardianByAccount(int $accountId): array
    {
        $rows = $this->tables->get('GuardiansParticipants')->find()
            ->select(['participant_id'])
            ->where(['account_id' => $accountId])
            ->enableHydration(false)
            ->all();

        return array_values(array_unique(array_map(
            fn($r) => (int)$r['participant_id'],
            $rows->toArray()
        )));
    }

    public function isGuardianOfByAccount(int $accountId, int $participantId): bool
    {
        return $this->tables->get('GuardiansParticipants')->exists([
            'account_id'     => $accountId,
            'participant_id' => $participantId,
        ]);
    }
}
