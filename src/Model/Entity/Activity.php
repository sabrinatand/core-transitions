<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Activity Entity
 *
 * @property int $id
 * @property int $goal_id
 * @property int|null $milestone_id
 * @property int|null $support_worker_id
 * @property int $participant_id
 * @property string|null $description
 * @property string|null $location
 * @property \Cake\I18n\Date $activity_date
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\NdisGoal $goal
 * @property \App\Model\Entity\Milestone $milestone
 * @property \App\Model\Entity\SupportWorker $support_worker
 * @property \App\Model\Entity\Participant $participant
 * @property \App\Model\Entity\Photo[] $photos
 */
class Activity extends Entity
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
        'goal_id'           => true,
        'account_id'        => true,
        'milestone_id'      => true,
        'participant_id'    => true,
        'title'             => true,
        'description'       => true,
        'location'          => true,
        'status'            => true,
        'activity_date'     => true,
        'occurred_at'       => true,
        'created'           => true,
        'modified'          => true,
        'goal'              => true,
        'milestone'         => true,
        'participant'       => true,
        'start_time'        => true,
        'finish_time'       => true,
    ];

    protected function _getStatusLabel(): ?string
    {
        $map = [
            'scheduled'   => 'Scheduled',
            'in_progress' => 'In Progress',
            'done'        => 'Done',
            'cancelled'   => 'Cancelled',
        ];
        $s = (string)($this->status ?? '');
        return $map[$s] ?? $s;
    }

}
