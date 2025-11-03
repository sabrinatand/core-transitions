<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use App\Service\Access\AssignmentAccess;
use Cake\ORM\Query\Query;
use Cake\ORM\Query\SelectQuery;

/**
 * ActivitiesTable policy (list/index scope)
 */
class ActivitiesTablePolicy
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
     * Scope: index
     *
     * @param IdentityInterface $user
     * @param SelectQuery|Query $query
     * @param array $options
     * @return SelectQuery|Query
     */
    public function scopeIndex(
        IdentityInterface $user,
        SelectQuery|Query $query,
        array $options = []
    ): SelectQuery|Query {
        $role = $this->roleOf($user);
        $id   = (int)$user->get('id');

        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'participant') {
            return $query->where(['Activities.participant_id' => $id]);
        }

        if ($role === 'supportworker') {
            $assignedPids = (array)$this->access->assignedParticipantIdsForTodayByAccount($id);
            $pidCond = !empty($assignedPids) ? ['Activities.participant_id IN' => $assignedPids] : ['1 = 0'];

            return $query->where([
                'OR' => [
                    ['Activities.account_id' => $id],
                    $pidCond,
                ]
            ]);
        }

        if ($role === 'guardian') {
            $pids = (array)$this->access->guardianParticipantIdsByAccount($id);
            return !empty($pids)
                ? $query->where(['Activities.participant_id IN' => $pids])
                : $query->where(['1 = 0']);
        }

        return $query->where(['1 = 0']);
    }
}


