<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query;

class AccountsTablePolicy
{
    public function scopeIndex(IdentityInterface $user, Query $query): Query
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        $alias = $query->getRepository()->getAlias();

        switch ($role) {
            case 'admin':
                return $query->where([$alias . '.role' => 'participant']);

            case 'supportworker':
                $ids = $this->assignedParticipantIdsForSupportWorker((int)$user->get('id'));
                return $ids && count($ids)
                    ? $query->where([$alias . '.id IN' => $ids])
                    : $query->where(['1 = 0']);

            case 'participant':
                return $query->where([$alias . '.id' => (int)$user->get('id')]);

            default:
                return $query->where(['1 = 0']);
        }
    }


    protected function assignedParticipantIdsForSupportWorker(int $supportWorkerId): array
    {
        $table = \Cake\ORM\TableRegistry::getTableLocator()->get('ParticipantSupportWorkers');

        $rows = $table->find()
            ->select(['participant_id'])
            ->where(['account_id' => $supportWorkerId])
            ->all();

        return $rows->extract('participant_id')->toList();
    }
}
