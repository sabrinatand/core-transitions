<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Participant Entity
 *
 * @property int $id
 * @property int $account_id
 * @property string $first_name
 * @property string $last_name
 * @property \Cake\I18n\Date|null $date_of_birth
 * @property string|null $diagnosis
 * @property string|null $notes
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Account $account
 * @property \App\Model\Entity\Activity[] $activities
 * @property \App\Model\Entity\Message[] $messages
 * @property \App\Model\Entity\NdisGoal[] $ndis_goals
 * @property \App\Model\Entity\ParticipantReward[] $participant_rewards
 * @property \App\Model\Entity\ParticipantSupportWorker[] $participant_support_workers
 * @property \App\Model\Entity\ProgressUpdate[] $progress_updates
 */
class Participant extends Entity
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
        'account_id' => true,
        'first_name' => true,
        'last_name' => true,
        'date_of_birth' => true,
        'diagnosis' => true,
        'notes' => true,
        'created' => true,
        'modified' => true,
        'account' => true,
        'activities' => true,
        'messages' => true,
        'ndis_goals' => true,
        'participant_rewards' => true,
        'participant_support_workers' => true,
        'progress_updates' => true,
    ];
}
