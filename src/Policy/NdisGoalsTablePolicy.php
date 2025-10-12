<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query;
use App\Service\Access\AssignmentAccess;
use Cake\ORM\TableRegistry;

class NdisGoalsTablePolicy
{
    protected AssignmentAccess $access;

    public function __construct()
    {
        $this->access = new AssignmentAccess();
    }

    public function scopeIndex(IdentityInterface $user, Query $query): Query
    {
        return $this->scopeByRole($user, $query);
    }

    public function scopeArchived(IdentityInterface $user, Query $query): Query
    {
        return $this->scopeByRole($user, $query);
    }
    public function canArchived(IdentityInterface $user): bool
    {
        return strtolower((string)$user->get('role')) === 'admin';
    }

    private function scopeByRole(IdentityInterface $user, Query $query): Query
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'participant') {
            $accId = (int)$user->get('id');
            $pid = TableRegistry::getTableLocator()->get('Participants')
                ->find()
                ->select(['id'])
                ->where(['account_id' => $accId])
                ->first()?->id;

            return $pid
                ? $query->where(['NdisGoals.participant_id' => (int)$pid])
                : $query->where(['1 = 0']);
        }

        if ($role === 'supportworker') {
            $ids = $this->access->assignedParticipantIdsForTodayByAccount((int)$user->get('id'));
            return $ids
                ? $query->where(['NdisGoals.participant_id IN' => $ids])
                : $query->where(['1 = 0']);
        }

        if ($role === 'guardian') {
            $ids = $this->access->guardianParticipantIdsByAccount((int)$user->get('id'));
            return $ids
                ? $query->where(['NdisGoals.participant_id IN' => $ids])
                : $query->where(['1 = 0']);
        }
        return $query->where(['1 = 0']);
    }
}
