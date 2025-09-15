<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query;
use App\Service\Access\AssignmentAccess;

class ParticipantsTablePolicy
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

        if ($role === 'participant') {
            return $query->where(['Participants.account_id' => (int)$user->get('id')]);
        }

        if ($role === 'supportworker') {
            $ids = $this->access->assignedParticipantIdsForTodayByAccount((int)$user->get('id'));
            return $ids
                ? $query->where(['Participants.id IN' => $ids])
                : $query->where(['1 = 0']);
        }


        if ($role === 'guardian') {
            $ids = $this->access->guardianParticipantIdsByAccount((int)$user->get('id'));
            return $ids
                ? $query->where(['Participants.id IN' => $ids])
                : $query->where(['1 = 0']);
        }
        return $query->where(['1 = 0']);
    }
}

