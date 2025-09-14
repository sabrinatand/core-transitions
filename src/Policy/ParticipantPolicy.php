<?php
namespace App\Policy;

use App\Model\Entity\Participant;
use Authorization\IdentityInterface;
use App\Service\Access\AssignmentAccess;

class ParticipantPolicy
{
    protected AssignmentAccess $access;
    public function __construct() { $this->access = new AssignmentAccess(); }

    private function roleOf(IdentityInterface $u): string
    { return strtolower((string)($u->get('role') ?? '')); }

    public function canView(IdentityInterface $u, Participant $p): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;

        if ($role === 'participant') {
            // Either identity carries participant_id, or match by account_id
            $pid = (int)($u->get('participant_id') ?? 0);
            return $pid ? $pid === (int)$p->id
                : (int)$p->account_id === (int)$u->get('id');
        }

        if ($role === 'supportworker') {
            return $this->access->isAssignedTodayByAccount((int)$u->get('id'), (int)$p->id);
        }

        if ($role === 'guardian') {
            return $this->access->isGuardianOfByAccount((int)$u->get('id'), (int)$p->account_id);
        }


        return false;
    }

    // Manage = admin only
    public function canAdd(IdentityInterface $u, Participant $p): bool     { return $this->roleOf($u) === 'admin'; }
    public function canEdit(IdentityInterface $u, Participant $p): bool    { return $this->roleOf($u) === 'admin'; }
    public function canDelete(IdentityInterface $u, Participant $p): bool  { return $this->roleOf($u) === 'admin'; }
}
