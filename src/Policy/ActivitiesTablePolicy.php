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

        // Derive participant_id from query if present; otherwise constrain using role.
        $cond = $query->clause('where');
        // We’ll layer role constraints instead of parsing finder options.
        if ($role === 'participant') {
            // Only their own activities
            $accId = (int)$user->get('id');
            return $query->matching('Participants', fn($q) => $q->where(['Participants.account_id' => $accId]));
        }

        if ($role === 'supportworker') {
            $ids = $this->access->assignedParticipantIdsForTodayByAccount((int)$user->get('id'));
            return $ids ? $query->where(['Activities.participant_id IN' => $ids]) : $query->where(['1 = 0']);
        }

        // Guardians not listed as allowed in your controller; deny by default
        return $query->where(['1 = 0']);
    }
}
