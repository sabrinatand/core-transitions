<?php
namespace App\Policy;

use App\Model\Entity\Activity;
use Authorization\IdentityInterface;
use App\Service\Access\AssignmentAccess;

class ActivityPolicy
{
    protected AssignmentAccess $access;
    public function __construct() { $this->access = new AssignmentAccess(); }

    private function roleOf(IdentityInterface $u): string
    { return strtolower((string)($u->get('role') ?? '')); }

    public function canView(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;

        if ($role === 'participant') {
            // View only if this activity belongs to them
            return (int)$a->participant_id > 0 && (int)$a->participant?->account_id === (int)$u->get('id')
                || (int)$a->participant_id === (int)($u->get('participant_id') ?? 0);
        }

        if ($role === 'supportworker') {
            $accId = (int)$u->get('id');
            $assignedToday = $this->access->isAssignedTodayByAccount($accId, (int)$a->participant_id);
            $mySwId = $this->access->supportWorkerIdForAccount($accId);
            $authoredByMe = $mySwId !== null && (int)$a->support_worker_id === (int)$mySwId;

            // NEW: view allowed if assigned today OR the activity was authored by this SW (historical access)
            return $assignedToday || $authoredByMe;
        }

        return false;
    }

    // Manage: admin OR support worker assigned to that participant (today)
    public function canAdd(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;
        if ($role === 'supportworker') {
            return (int)$a->participant_id > 0
                && $this->access->isAssignedTodayByAccount((int)$u->get('id'), (int)$a->participant_id);
        }
        return false;
    }

    public function canEdit(IdentityInterface $u, Activity $a): bool { return $this->canAdd($u, $a); }
    public function canDelete(IdentityInterface $u, Activity $a): bool { return $this->canAdd($u, $a); }
}
