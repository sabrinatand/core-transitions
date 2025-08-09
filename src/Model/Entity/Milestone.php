<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Milestone Entity
 *
 * @property int $id
 * @property int $goal_id
 * @property string $title
 * @property string|null $description
 * @property bool $is_completed
 * @property \Cake\I18n\Date|null $due_date
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\NdisGoal $goal
 * @property \App\Model\Entity\Activity[] $activities
 * @property \App\Model\Entity\ProgressUpdate[] $progress_updates
 * @property \App\Model\Entity\Reward[] $rewards
 */
class Milestone extends Entity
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
        'goal_id' => true,
        'title' => true,
        'description' => true,
        'is_completed' => true,
        'due_date' => true,
        'created' => true,
        'modified' => true,
        'goal' => true,
        'activities' => true,
        'progress_updates' => true,
        'rewards' => true,
    ];
}
