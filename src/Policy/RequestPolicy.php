<?php
namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\Core\Configure;
use Psr\Http\Message\ServerRequestInterface;

class RequestPolicy
{
    public function canAccess(IdentityInterface $user, ServerRequestInterface $req): bool
    {
        \Cake\Log\Log::debug('ACL snapshot: ' . json_encode(Configure::read('RequestAcl')));

        $role = strtolower(trim((string)$user->get('role')));
        $map  = array_change_key_case((array)Configure::read('RequestAcl', []), CASE_LOWER);

        $c = strtolower((string)$req->getParam('controller'));
        $a = strtolower((string)$req->getParam('action'));

        // Log the incoming request
        \Cake\Log\Log::debug("AUTHZ check: role={$role} ctrl={$c} action={$a}");

        if (!isset($map[$c][$a])) {
            \Cake\Log\Log::debug("AUTHZ: no ACL rule for {$c}.{$a} → DENY");
            return false; // safer default: deny if not mapped
        }

        $rule = $map[$c][$a];

        // Special handling for PagesController::display
        if ($c === 'pages' && $a === 'display') {
            $pass = (array)$req->getParam('pass');
            $page = strtolower((string)($pass[0] ?? ''));

            \Cake\Log\Log::debug("AUTHZ page={$page}");

            if (!isset($rule[$page])) {
                \Cake\Log\Log::debug("AUTHZ: unknown page {$page} → DENY");
                return false;
            }

            $allowed = array_map('strtolower', (array)$rule[$page]);
            $ok = in_array($role, $allowed, true);

            \Cake\Log\Log::debug("AUTHZ allowed=".json_encode($allowed)." result=".(int)$ok);

            return $ok;
        }

        // Non-Pages: simple role list
        $allowed = array_map('strtolower', (array)$rule);
        $ok = in_array($role, $allowed, true);

        \Cake\Log\Log::debug("AUTHZ non-pages allowed=".json_encode($allowed)." result=".(int)$ok);

        return $ok;
    }
}
