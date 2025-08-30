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
        if ($role === 'admin') return $query;

        if ($role === 'participant') {
            // Only their own activities (via linked account)
            $accId = (int)$user->get('id');
            return $query->matching('Participants', fn($q) => $q->where(['Participants.account_id' => $accId]));
        }

        if ($role === 'supportworker') {
            // NEW: show activities for participants assigned TODAY OR activities authored by this SW historically
            $accId = (int)$user->get('id');
            $ids   = $this->access->assignedParticipantIdsForTodayByAccount($accId);
            $swId  = $this->access->supportWorkerIdForAccount($accId);

            // If no SW id, deny
            if ($swId === null) {
                return $query->where(['1 = 0']);
            }

            // Build OR condition:
            // - participant assigned today
            // - OR activity.support_worker_id == me
            $or = ['Activities.support_worker_id' => (int)$swId];
            if ($ids) {
                $or = ['OR' => [
                    ['Activities.participant_id IN' => $ids],
                    ['Activities.support_worker_id' => (int)$swId],
                ]];
            }

            return $query->where($or);
        }

        // Guardians/others: deny by default
        return $query->where(['1 = 0']);
    }
}
