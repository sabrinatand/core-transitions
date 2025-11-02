<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\Activity;
use Authorization\IdentityInterface;
use App\Service\Access\AssignmentAccess;
use Cake\ORM\TableRegistry;

/**
 * Activity authorization policy
 */
class ActivityPolicy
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

    private function isOnHold(Activity $a): bool
    {
        return strtolower((string)$a->status) === 'on_hold';
    }

    private function isGoalArchived(Activity $a): bool
    {
        foreach (['ndis_goal', 'goal'] as $prop) {
            $g = $a->get($prop);
            if ($g && isset($g->is_archived)) {
                return (int)$g->is_archived === 1;
            }
        }
        foreach (['is_archived', 'ndis_goals__is_archived'] as $field) {
            if ($a->has($field)) {
                return (int)$a->get($field) === 1;
            }
        }
        $goalId = (int)($a->goal_id ?? 0);
        if ($goalId <= 0) {
            return false;
        }
        $Goals = TableRegistry::getTableLocator()->get('NdisGoals');
        $row = $Goals->find()
            ->select(['is_archived'])
            ->where(['id' => $goalId])
            ->disableHydration()
            ->first();

        return (int)($row['is_archived'] ?? 0) === 1;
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
            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true;
            }
            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
        }

        if ($role === 'guardian') {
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
        $role = $this->roleOf($u);
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            if ($this->isOnHold($a) && $this->isGoalArchived($a)) {
                return false;
            }

            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true;
            }

            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
        }

        return false;
    }

    public function canDelete(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            $selfId = (int)$u->get('id');
            if ((int)$a->account_id === $selfId) {
                return true;
            }
            $assignedPids = $this->access->assignedParticipantIdsForTodayByAccount($selfId);
            return in_array((int)$a->participant_id, $assignedPids, true);
        }

        return false;
    }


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

