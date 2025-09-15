<?php
namespace App\Policy;

use App\Model\Entity\Activity;
use Authorization\IdentityInterface;

class ActivityPolicy
{
    private function roleOf(IdentityInterface $u): string
    {
        return strtolower((string)($u->get('role') ?? ''));
    }

    public function canView(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);

        if ($role === 'admin') {
            return true;
        }

        if ($role === 'participant') {
            return (int)$a->participant_id === (int)$u->get('id');
        }

        if ($role === 'supportworker') {
            return (int)$a->account_id === (int)$u->get('id');
        }

        return false;
    }

    public function canAdd(IdentityInterface $u, Activity $a): bool
    {
        $role = $this->roleOf($u);

        if ($role === 'admin') {
            return true;
        }

        if ($role === 'supportworker') {
            // 允许添加，只要 account_id = 自己
            return (int)$a->account_id === (int)$u->get('id');
        }

        return false;
    }

    public function canEdit(IdentityInterface $u, Activity $a): bool
    {
        return $this->canAdd($u, $a);
    }

    public function canDelete(IdentityInterface $u, Activity $a): bool
    {
        return $this->canAdd($u, $a);
    }

    public function scopeIndex(IdentityInterface $u, $query, array $options)
    {
        $role = $this->roleOf($u);
        $id   = (int)$u->get('id');

        if ($role === 'admin') {
            return $query;
        }

        if ($role === 'participant') {
            return $query->where(['Activities.participant_id' => $id]);
        }

        if ($role === 'supportworker') {
            return $query->where(['Activities.account_id' => $id]);
        }

        return $query->where(['1 = 0']);
    }
}
