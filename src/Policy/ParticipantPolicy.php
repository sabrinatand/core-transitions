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
    {
        return strtolower((string)($u->get('role') ?? ''));
    }

    public function canView(IdentityInterface $u, Participant $p): bool
    {
        $role = $this->roleOf($u);
        if ($role === 'admin') return true;
        if ($role === 'participant') return (int)$u->get('participant_id') === (int)$p->id;
        if ($role === 'supportworker') {
            return $this->access->isAssignedTodayByAccount((int)$u->get('id'), (int)$p->id);
        }
        //guardians can view their linked participants
        if ($role === 'guardian') {
            return $this->access->isGuardianOfByAccount((int)$u->get('id'), (int)$p->id);
        }
        return false;
    }
}
