<?php
// FILE: src/Model/Entity/GuardiansParticipant.php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class GuardiansParticipant extends Entity
{
    protected array $_accessible = [
        'guardian_id'     => true,
        'participant_id'  => true,
        'relationship'    => true,
        'created'         => true,
        'guardian'        => true,
        'participant'     => true,
    ];
}
