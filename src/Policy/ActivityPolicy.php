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
    {
        return strtolower((string)($u->get('role') ?? ''));
    }

    public function canView(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);

        if ($role === 'admin') {
            return true;
        }

        if ($role === 'participant') {
            return (int)$a->participant_id === (int)$u->get('id');
        }

        if ($role === 'supportworker') {
            // Your existing rule: SW sees activities they created
            return (int)$a->account_id === (int)$u->get('id');
        }

        if ($role === 'guardian') {
            // Guardian can view if they are linked to the participant on this activity
            return $this->access->isGuardianOfByAccount(
                (int)$u->get('id'),
                (int)$a->participant_id
            );
        }

        return false;
    }

    public function canAdd(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);

        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            return (int)$a->account_id === (int)$u->get('id');
        }

        return false;
    }

    public function canEdit(IdentityInterface $u, Activity $a): bool
    {
        return $this->canAdd($u, $a);
    }

    public function canDelete(IdentityInterface $u, Activity $a): bool
    {
        return $this->canAdd($u, $a);
    }

    // Kept for completeness; Authorization::applyScope() uses the TablePolicy above.
    public function scopeIndex(IdentityInterface $u, $query, array $options)
    {
        $role = $this->roleOf($u);
        $id   = (int)$u->get('id');

        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'participant') {
            return $query->where(['Activities.participant_id' => $id]);
        }

        if ($role === 'supportworker') {
            return $query->where(['Activities.account_id' => $id]);
        }

        if ($role === 'guardian') {
            $pids = $this->access->guardianParticipantIdsByAccount($id);
            return !empty($pids)
                ? $query->where(['Activities.participant_id IN' => $pids])
                : $query->where(['1 = 0']);
        }

        return $query->where(['1 = 0']);
    }
}
