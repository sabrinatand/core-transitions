<?php
namespace App\Policy;

use App\Model\Entity\ProgressUpdate;
use Authorization\IdentityInterface;
use App\Service\Access\AssignmentAccess;

class ProgressUpdatePolicy
{
    protected AssignmentAccess $access;
    public function __construct() { $this->access = new AssignmentAccess(); }

    private function roleOf(IdentityInterface $u): string
    { return strtolower((string)($u->get('role') ?? '')); }

    public function canView(IdentityInterface $u, ProgressUpdate $pu): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;
        if ($role === 'supportworker') {
            return (int)$pu->participant_id > 0
                && $this->access->isAssignedTodayByAccount((int)$u->get('id'), (int)$pu->participant_id);
        }
        return false;
    }

    public function canAdd(IdentityInterface $u, ProgressUpdate $pu): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;
        if ($role === 'supportworker') {
            return (int)$pu->participant_id > 0
                && $this->access->isAssignedTodayByAccount((int)$u->get('id'), (int)$pu->participant_id);
        }
        return false;
    }

    public function canEdit(IdentityInterface $u, ProgressUpdate $pu): bool { return $this->canAdd($u, $pu); }
    public function canDelete(IdentityInterface $u, ProgressUpdate $pu): bool { return $this->canAdd($u, $pu); }
}
