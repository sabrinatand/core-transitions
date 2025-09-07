<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query;
use App\Service\Access\AssignmentAccess;

class ProgressUpdatesTablePolicy
{
    protected AssignmentAccess $access;

    public function __construct()
    {
        $this->access = new AssignmentAccess();
    }

    public function scopeIndex(IdentityInterface $user, Query $query): Query
    {
        $role = strtolower((string)($user->get('role') ?? ''));

        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'supportworker') {
            $ids = $this->access->assignedParticipantIdsForTodayByAccount((int)$user->get('id'));
            return $ids
                ? $query->where(['ProgressUpdates.participant_id IN' => $ids])
                : $query->where(['1 = 0']);
        }

        return $query->where(['1 = 0']);
    }
}
