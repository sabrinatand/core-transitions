<?php
/**
 * Plan
 * 1) Add a Table policy for Accounts to scope queries coming from ParticipantsController@index.
 * 2) Add an Entity policy for Account for view/add/edit/delete checks used elsewhere.
 * 3) Keep rules simple: admin/supportworker allowed; participants can view/edit their own.
 * 4) If you use a super-admin flag, grant early allow.
 */


// =============================================
// File: src/Policy/AccountsTablePolicy.php
// =============================================


declare(strict_types=1);


namespace App\Policy;


use Authorization\IdentityInterface;
use Cake\ORM\Query;


/**
 * Table policy for Accounts (used by Authorization->applyScope() on Query).
 */
class AccountsTablePolicy
{
    /**
     * Scope for index-like listings.
     * - admin/supportworker: list participant accounts
     * - others: empty result
     */
    public function scopeIndex(IdentityInterface $user, Query $query): Query
    {
        $role = strtolower((string)($user->get('role') ?? ''));
        $alias = $query->getRepository()->getAlias();


        if (in_array($role, ['admin', 'supportworker'], true)) {
            return $query->where([sprintf('%s.role', $alias) => 'participant']);
        }
// deny by returning empty set
        return $query->where(['1 =' => 0]);
    }
}
