<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Reward Entity
 *
 * @property int $id
 * @property string $title
 * @property string|null $type
 * @property string|null $description
 * @property int|null $milestone_id
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Milestone $milestone
 * @property \App\Model\Entity\ParticipantReward[] $participant_rewards
 */
class Reward extends Entity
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
        'title' => true,
        'type' => true,
        'description' => true,
        'milestone_id' => true,
        'created' => true,
        'modified' => true,
        'milestone' => true,
        'participant_rewards' => true,
    ];
}
