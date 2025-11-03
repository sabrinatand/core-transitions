<?php
declare(strict_types=1);

namespace App\Policy\Controller\ContentBlocks;

use Authorization\IdentityInterface;

class ContentBlocksControllerPolicy
{
    public function canIndex(IdentityInterface $user): bool   { return $user->role === 'admin'; }
    public function canEdit(IdentityInterface $user): bool    { return $user->role === 'admin'; }
    public function canRestore(IdentityInterface $user): bool { return $user->role === 'admin'; }
    public function canUpload(IdentityInterface $user): bool  { return $user->role === 'admin'; }
}
