<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * ParticipantSupportWorker Entity
 *
 * @property int $id
 * @property int $participant_id
 * @property int $support_worker_id
 * @property \Cake\I18n\Date $start_date
 * @property \Cake\I18n\Date|null $end_date
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Participant $participant
 * @property \App\Model\Entity\SupportWorker $support_worker
 */
class ParticipantSupportWorker extends Entity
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
        'support_worker_id' => true,
        'start_date' => true,
        'end_date' => true,
        'created' => true,
        'modified' => true,
        'participant' => true,
        'support_worker' => true,
    ];
}
