<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query;
use Cake\ORM\TableRegistry;
use App\Service\Access\AssignmentAccess;

class AccountsTablePolicy
{
    protected AssignmentAccess $access;

    public function __construct()
    {
        $this->access = new AssignmentAccess();
    }

    public function scopeIndex(IdentityInterface $user, Query $query): Query
    {
        $role  = strtolower((string)($user->get('role') ?? ''));
        $alias = $query->getRepository()->getAlias();

        switch ($role) {
            case 'admin':
                return $query->where([$alias . '.role' => 'participant']);

            case 'supportworker':
                $ids = $this->access->assignedParticipantIdsForTodayByAccount((int)$user->get('id'));
                return $ids
                    ? $query->where([$alias . '.id IN' => $ids, $alias . '.role' => 'participant'])
                    : $query->where(['1 = 0']);

            case 'guardian':
                $ids = $this->access->guardianParticipantIdsByAccount((int)$user->get('id'));
                return $ids
                    ? $query->where([$alias . '.id IN' => $ids, $alias . '.role' => 'participant'])
                    : $query->where(['1 = 0']);

            case 'participant':
                return $query->where([
                    $alias . '.id'   => (int)$user->get('id'),
                    $alias . '.role' => 'participant'
                ]);

            default:
                return $query->where(['1 = 0']);
        }
    }
}
