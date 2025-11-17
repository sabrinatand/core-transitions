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
        $userId = (int)($u->get('id') ?? 0);
        if ($role === 'admin') return true;
        if ($role === 'supportworker') {
            return (int)$pu->participant_id > 0
                && $this->access->isAssignedTodayByAccount((int)$u->get('id'), (int)$pu->participant_id);
        }
        if ($role === 'participant') {
            return $userId > 0 && $userId === (int)$pu->participant_id;
        }
        return false;
    }

    public function canAdd(IdentityInterface $u, ProgressUpdate $pu): bool
    {
        $role = $this->roleOf($u);

        // Admins can always add shift notes
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            $participantId = (int)$pu->participant_id;

            // When the entity is still "blank" (GET/new form), allow showing the form.
            // The real assignment check happens once participant_id is set (POST).
            if ($participantId <= 0) {
                return true;
            }

            // Once participant_id is known, enforce the "assigned today" rule
            return $this->access->isAssignedTodayByAccount(
                (int)$u->get('id'),
                $participantId
            );
        }

        return false;
    }

    public function canEdit(IdentityInterface $u, ProgressUpdate $pu): bool { return $this->canAdd($u, $pu);
        $role   = $this->roleOf($u);
        $userId = (int)($u->get('id') ?? 0);
        if ($role === 'admin') return true;
        if ($role === 'supportworker') return $userId > 0 && (int)$pu->account_id === $userId;
        return false;
    }
    public function canDelete(IdentityInterface $u, ProgressUpdate $pu): bool { return $this->canAdd($u, $pu); }
}
