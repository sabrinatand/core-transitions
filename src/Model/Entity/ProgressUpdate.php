<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ProgressUpdate Entity
 *
 * @property int $id
 * @property int $participant_id
 * @property int $account_id
 * @property string $notes
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Participant $participant
 * @property \App\Model\Entity\Account $account
 * @property int|null $activity_id
 * @property \App\Model\Entity\Activity $activity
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
        'participant_id' => true,
        'account_id' => true,
        'activity_id' => true,
        'activity' => true,
//        'notes' => true,
        'created' => true,
        'modified' => true,
        'participant' => true,
        'account' => true,
        'start_time' => true,
        'finish_time' => true,
        'title' => true,
        'support_provided' => true,
        'overall_wellbeing' => true,
        'progress_toward_goals' => true,
        'concerns' => true,
        'action_taken' => true,
        'next_steps' => true,
    ];
}
