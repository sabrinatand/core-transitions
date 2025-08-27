<?php
namespace App\Service\Access;


use Cake\Datasource\FactoryLocator;
use Cake\I18n\FrozenDate;
use Cake\I18n\FrozenTime;


class AssignmentAccess
{
    private $tables;
    private bool $useMelbourne = true;


    public function __construct(?\Cake\Datasource\Locator\LocatorInterface $tables = null)
    { $this->tables = $tables ?: FactoryLocator::get('Table'); }


    public function today(): FrozenDate
    {
        return FrozenDate::today('Australia/Melbourne');
    }

    // ------------------ SUPPORT WORKER (existing) ------------------

    public function supportWorkerIdForAccount(int $accountId): ?int
    {
        // $accountId is actually the authenticated user's id (users.id)
        $SupportWorkers = $this->tables->get('SupportWorkers');

        // prefer user_id if present; fallback to account_id
        $fk = $SupportWorkers->hasField('user_id') ? 'user_id' : 'account_id';

        $sw = $SupportWorkers->find()
            ->select(['id'])
            ->where([$fk => $accountId])
            ->first();

        return $sw?->id ? (int)$sw->id : null;
    }


    public function isAssignedTodayByAccount(int $accountId, int $participantId): bool
    {
        $swId = $this->supportWorkerIdForAccount($accountId);
        return $swId ? $this->isAssignedToday($swId, $participantId) : false;
    }


    public function isAssignedToday(int $supportWorkerId, int $participantId): bool
    {
        $today = $this->today();
        return $this->tables->get('ParticipantSupportWorkers')->exists([
            'participant_id' => $participantId,
            'support_worker_id' => $supportWorkerId,
            'start_date <=' => $today,
            'OR' => [ ['end_date IS' => null], ['end_date >=' => $today] ],
        ]);
    }


    public function assignedParticipantIdsForTodayByAccount(int $accountId): array
    {
        $swId = $this->supportWorkerIdForAccount($accountId);
        return $swId ? $this->assignedParticipantIdsForToday($swId) : [];
    }


    public function assignedParticipantIdsForToday(int $supportWorkerId): array
    {
        $today = $this->today();
        $rows = $this->tables->get('ParticipantSupportWorkers')->find()
            ->select(['participant_id'])
            ->where([
                'support_worker_id' => $supportWorkerId,
                'start_date <=' => $today,
                'OR' => [ ['end_date IS' => null], ['end_date >=' => $today] ],
            ])->enableHydration(false)->all();


        return array_values(array_unique(array_map(fn($r) => (int)$r['participant_id'], $rows->toArray())));
    }

    // ------------------ GUARDIAN (NEW) ------------------

    /** Map an account (users.id) to a Guardian row id. */
    public function guardianIdForAccount(int $accountId): ?int
    {
        $Guardians = $this->tables->get('Guardians');

        // prefer user_id if present; fallback to account_id (mirrors your SW logic)
        $fk = $Guardians->hasField('user_id') ? 'user_id' : 'account_id';

        $g = $Guardians->find()
            ->select(['id'])
            ->where([$fk => $accountId])
            ->first();

        return $g?->id ? (int)$g->id : null;
    }

    /** True if this guardian is linked to the participant. */
    public function isGuardianOf(int $guardianId, int $participantId): bool
    {
        return $this->tables->get('GuardiansParticipants')->exists([
            'guardian_id'   => $guardianId,
            'participant_id'=> $participantId,
        ]);
    }

    /** Account-scoped check used by policies. */
    public function isGuardianOfByAccount(int $accountId, int $participantId): bool
    {
        $gid = $this->guardianIdForAccount($accountId);
        return $gid ? $this->isGuardianOf($gid, $participantId) : false;
    }

    /** All participant ids linked to a guardian account. */
    public function participantIdsForGuardianByAccount(int $accountId): array
    {
        $gid = $this->guardianIdForAccount($accountId);
        return $gid ? $this->participantIdsForGuardian($gid) : [];
    }

    /** All participant ids linked to a guardian id. */
    public function participantIdsForGuardian(int $guardianId): array
    {
        $rows = $this->tables->get('GuardiansParticipants')->find()
            ->select(['participant_id'])
            ->where(['guardian_id' => $guardianId])
            ->enableHydration(false)
            ->all();

        return array_values(array_unique(
            array_map(fn($r) => (int)$r['participant_id'], $rows->toArray())
        ));
    }
}
