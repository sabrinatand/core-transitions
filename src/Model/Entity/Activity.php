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
 * @property int $account_id            Support worker account_id
 * @property int $participant_id
 * @property string|null $title
 * @property string|null $description
 * @property string|null $location
 * @property string|null $status
 * @property \Cake\I18n\FrozenDate|null $activity_date
 * @property \Cake\I18n\FrozenTime|null $occurred_at
 * @property \Cake\I18n\FrozenTime $created
 * @property \Cake\I18n\FrozenTime|null $modified
 * @property string|null $start_time
 * @property string|null $finish_time
 *
 * @property \App\Model\Entity\NdisGoal $goal
 * @property \App\Model\Entity\Milestone $milestone
 * @property \App\Model\Entity\Account $account
 * @property \App\Model\Entity\Participant $participant
 * @property \App\Model\Entity\Photo[] $photos
 */
class Activity extends Entity
{
    protected array $_accessible = [
        'goal_id'        => true,
        'account_id'     => true,
        'milestone_id'   => true,
        'participant_id' => true,
        'title'          => true,
        'description'    => true,
        'location'       => true,
        'status'         => true,
        'activity_date'  => true,
        'occurred_at'    => true,
        'created'        => true,
        'modified'       => true,
        'start_time'     => true,
        'finish_time'    => true,
        'goal'           => true,
        'milestone'      => true,
        'account'        => true,
        'participant'    => true,
        'photos'         => true,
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
