<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use App\Model\Entity\NdisGoal;
use App\Service\Access\AssignmentAccess;

class NdisGoalPolicy
{
    protected AssignmentAccess $access;

    public function __construct()
    {
        $this->access = new AssignmentAccess();
    }

    private function roleOf(IdentityInterface $u): string
    {
        return strtolower((string)($u->get('role') ?? ''));
    }

    /**
     * Determine if the user can see a specific goal.
     * - admin: can see all
     * - participant: can see own goals (participant_id == identity id)
     * - supportworker: can see goals for participants they are assigned to (today)
     * - guardian: can see goals for participants they are guardian of
     */
    private function canSee(IdentityInterface $u, NdisGoal $g): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') {
            return true;
        }

        $pid = (int)($g->participant_id ?? 0);
        if ($pid <= 0) {
            return false;
        }

        if ($role === 'participant') {
            return (int)$u->get('id') === $pid;
        }

        if ($role === 'supportworker') {
            return $this->access->isAssignedTodayByAccount((int)$u->get('id'), $pid);
        }

        if ($role === 'guardian') {
            return $this->access->isGuardianOfByAccount((int)$u->get('id'), $pid);
        }

        return false;
    }

    /** Destructive/manage actions are admin-only. */
    private function canManage(IdentityInterface $u): bool
    {
        return $this->roleOf($u) === 'admin';
    }

    // ───────────────────────── entity-level ─────────────────────────

    public function canView(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->canSee($u, $g);
    }

    /** Edit is now admin-only. */
    public function canEdit(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->roleOf($u) === 'admin';
    }

    public function canDelete(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->roleOf($u) === 'admin';
    }

    public function canArchive(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->canManage($u);
    }

    public function canUnarchive(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->canManage($u);
    }

    /** Add is now admin-only. */
    public function canAdd(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->roleOf($u) === 'admin';
    }

    // ─────────────────────── collection/table-level ───────────────────────

    /** Anyone with one of these roles can load the index (rows are scoped elsewhere). */
    public function canIndex(IdentityInterface $u): bool
    {
        return in_array($this->roleOf($u), ['admin','supportworker','guardian','participant'], true);
    }

    /** Archived listing is admin-only (read-only for others can be opened later if needed). */
    public function canArchived(IdentityInterface $u): bool
    {
        return $this->roleOf($u) === 'admin';
    }

    // Optional duplicate for older checks
    public function delete(IdentityInterface $u, NdisGoal $g): bool
    {
        return $this->roleOf($u) === 'admin';
    }
}
