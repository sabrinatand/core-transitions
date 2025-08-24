<?php
namespace App\Policy;


use Authorization\IdentityInterface;
use App\Model\Entity\NdisGoal;
use App\Service\Access\AssignmentAccess;


class NdisGoalPolicy
{
    protected AssignmentAccess $access;
    public function __construct() { $this->access = new AssignmentAccess(); }


    private function roleOf(IdentityInterface $u): string
    { return strtolower((string)($u->get('role') ?? '')); }


    private function canSee(IdentityInterface $u, NdisGoal $g): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;
        $pid = (int)($g->participant_id ?? 0);
        if ($pid <= 0) return false;
        if ($role === 'participant') return (int)($u->get('participant_id') ?? 0) === $pid;
        if ($role === 'supportworker') return $this->access->isAssignedTodayByAccount((int)$u->get('id'), $pid);
        return false;
    }


    public function canView(IdentityInterface $u, NdisGoal $g): bool { return $this->canSee($u, $g); }
    public function canEdit(IdentityInterface $u, NdisGoal $g): bool { return $this->canSee($u, $g); }
    public function canDelete(IdentityInterface $u, NdisGoal $g): bool { return $this->canSee($u, $g); }
    public function canArchive(IdentityInterface $u, NdisGoal $g): bool { return $this->canSee($u, $g); }
    public function canUnarchive(IdentityInterface $u, NdisGoal $g): bool { return $this->canSee($u, $g); }


    public function canAdd(IdentityInterface $u, NdisGoal $g): bool
    {
// If participants must NOT add, keep this false for them
        if ($this->roleOf($u) === 'admin') return true;
        if ($this->roleOf($u) === 'supportworker') {
            $pid = (int)($g->participant_id ?? 0);
            return $pid > 0 && $this->access->isAssignedTodayByAccount((int)$u->get('id'), $pid);
        }
        return false; // participant/others cannot add
    }
}
