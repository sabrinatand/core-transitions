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
            // Allow if:
            //   - this SW created the activity, OR
            //   - the activity belongs to a participant they are actively assigned to today
            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true;
            }

            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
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
            // Mirror ActivitiesTablePolicy: own activities OR assigned participant activities
            $pids = $this->access->assignedParticipantIdsForTodayByAccount($id);
            return $query->where([
                'OR' => [
                    ['Activities.account_id' => $id],
                    !empty($pids) ? ['Activities.participant_id IN' => $pids] : ['1 = 0'],
                ]
            ]);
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
