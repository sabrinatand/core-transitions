<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * SupportWorker Entity
 *
 * @property int $id
 * @property int $account_id
 * @property string $first_name
 * @property string $last_name
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Account $account
 * @property \App\Model\Entity\Activity[] $activities
 * @property \App\Model\Entity\ParticipantSupportWorker[] $participant_support_workers
 */
class SupportWorker extends Entity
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
        'created' => true,
        'modified' => true,
        'account' => true,
        'activities' => true,
        'participant_support_workers' => true,
    ];
}
