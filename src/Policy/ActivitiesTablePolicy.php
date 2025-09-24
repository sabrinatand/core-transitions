<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query;
use App\Service\Access\AssignmentAccess;

class ActivitiesTablePolicy
{
    protected AssignmentAccess $access;
    public function __construct() { $this->access = new AssignmentAccess(); }

    public function scopeIndex(IdentityInterface $user, Query $query): Query
    {
        $role = strtolower((string)($user->get('role') ?? ''));

        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'participant') {
            return $query->where(['Activities.participant_id' => (int)$user->get('id')]);
        }

        if ($role === 'supportworker') {
            $accId = (int)$user->get('id');
            $ids   = $this->access->assignedParticipantIdsForTodayByAccount($accId);

            // Allow SW to see:
            // - activities they created (Activities.account_id = self)
            // - activities for participants they’re assigned to (participant_id IN ids)
            $or = ['Activities.account_id' => $accId];
            if (!empty($ids)) {
                $or = [
                    'OR' => [
                        ['Activities.participant_id IN' => $ids],
                        ['Activities.account_id' => $accId],
                    ],
                ];
            }
            return $query->where($or);
        }

        if ($role === 'guardian') {
            $accId = (int)$user->get('id');
            $pids  = $this->access->guardianParticipantIdsByAccount($accId);
            return !empty($pids)
                ? $query->where(['Activities.participant_id IN' => $pids])
                : $query->where(['1 = 0']);
        }

        return $query->where(['1 = 0']);
    }
}
