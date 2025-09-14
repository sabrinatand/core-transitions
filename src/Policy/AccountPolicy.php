<?php
declare(strict_types=1);


namespace App\Policy;


use App\Model\Entity\Account;
use Authorization\IdentityInterface;


/**
 * Entity policy for a single Account row.
 */
class AccountPolicy
{
    /** Super admin bypass (optional, based on your schema) */
    public function before(IdentityInterface $user, string $ability, $resource)
    {
        $isSuper = (bool)($user->get('is_super_admin') ?? false);
        if ($isSuper) {
            return true; // allow all
        }
        return null;
    }


    public function canView(IdentityInterface $user, Account $account): bool
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        if (in_array($role, ['admin', 'supportworker'], true)) {
            return true;
        }
// participants can view themselves
        return ((int)$user->get('id') === (int)$account->id);
    }


    public function canAdd(IdentityInterface $user, Account $account): bool
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        return in_array($role, ['admin', 'supportworker'], true);
    }


    public function canEdit(IdentityInterface $user, Account $account): bool
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        if (in_array($role, ['admin', 'supportworker'], true)) {
            return true;
        }
// participants can edit their own profile
        return ((int)$user->get('id') === (int)$account->id);
    }


    public function canDelete(IdentityInterface $user, Account $account): bool
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        return in_array($role, ['admin', 'supportworker'], true);
    }
}
