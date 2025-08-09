<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ProgressUpdate Entity
 *
 * @property int $id
 * @property int|null $milestone_id
 * @property int $participant_id
 * @property int|null $goal_id
 * @property int $account_id
 * @property string $notes
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Milestone $milestone
 * @property \App\Model\Entity\Participant $participant
 * @property \App\Model\Entity\NdisGoal $goal
 * @property \App\Model\Entity\Account $account
 */
class ProgressUpdate extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'milestone_id' => true,
        'participant_id' => true,
        'goal_id' => true,
        'account_id' => true,
        'notes' => true,
        'created' => true,
        'modified' => true,
        'milestone' => true,
        'participant' => true,
        'goal' => true,
        'account' => true,
    ];
}
