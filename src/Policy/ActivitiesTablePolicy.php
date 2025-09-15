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

        $role = strtolower((string)$user->get('role'));
        if ($role === 'participant') {
            return $query->where(['Activities.participant_id' => (int)$user->get('id')]);
        }
        // supportworker/admin rules…
        return $query;

        if ($role === 'supportworker') {
            $accId = (int)$user->get('id');
            $ids   = $this->access->assignedParticipantIdsForTodayByAccount($accId);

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

        return $query->where(['1 = 0']);
    }
}
