<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use App\Model\Entity\NdisGoal;
use App\Service\Access\AssignmentAccess;
use Cake\ORM\TableRegistry;

class NdisGoalPolicy
{
    protected AssignmentAccess $access;
    public function __construct() { $this->access = new AssignmentAccess(); }

    private function roleOf(IdentityInterface $u): string
    { return strtolower((string)($u->get('role') ?? '')); }

    // --- READ gate: who can VIEW a goal? ---
    private function canSee(IdentityInterface $u, NdisGoal $g): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;

        $pid = (int)($g->participant_id ?? 0);
        if ($pid <= 0) return false;

        //Allow participant readonly to ONLY their own ndis-goal information
        if ($role === 'participant') {
            $accId = (int)$u->get('id');
            $Participants = TableRegistry::getTableLocator()->get('Participants');
            return $Participants->exists(['id' => $pid, 'account_id' => $accId]);
        }
        // allow supportworker (read-only)
        if ($role === 'supportworker') {
            return $this->access->isAssignedTodayByAccount((int)$u->get('id'), $pid);
        }

        // allow guardians (read-only)
         if ($role === 'guardian') {
             return $this->access->isGuardianOfByAccount((int)$u->get('id'), $pid);
         }

        return false;
    }



    // --- WRITE gate: who can EDIT/DELETE/ARCHIVE? ---
    private function canManage(IdentityInterface $u, NdisGoal $g): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;

        if ($role === 'supportworker') {
            $pid = (int)($g->participant_id ?? 0);
            return $pid > 0 && $this->access->isAssignedTodayByAccount((int)$u->get('id'), $pid);
        }

        return false; // participants/guardians/others cannot manage
    }

    public function canView(IdentityInterface $u, NdisGoal $g): bool      { return $this->canSee($u, $g); }
    public function canEdit(IdentityInterface $u, NdisGoal $g): bool      { return $this->canManage($u, $g); }
    public function canDelete(IdentityInterface $u, NdisGoal $g): bool    { return $this->canManage($u, $g); }
    public function canArchive(IdentityInterface $u, NdisGoal $g): bool   { return $this->canManage($u, $g); }
    public function canUnarchive(IdentityInterface $u, NdisGoal $g): bool { return $this->canManage($u, $g); }

    public function canAdd(IdentityInterface $u, NdisGoal $g): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;
        if ($role === 'supportworker') {
            $pid = (int)($g->participant_id ?? 0);
            return $pid > 0 && $this->access->isAssignedTodayByAccount((int)$u->get('id'), $pid);
        }
        return false; // participants/guardians cannot add
    }
    public function delete(IdentityInterface $user, NdisGoal $goal)
    {
        return $user->get('role') === 'admin';
    }

}
