<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * NdisGoal Entity
 *
 * @property int $id
 * @property int $participant_id
 * @property string $title
 * @property string|null $description
 * @property string $status
 * @property \Cake\I18n\Date|null $target_date
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Participant $participant
 */
class NdisGoal extends Entity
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
        'title' => true,
        'description' => true,
        'status' => true,
        'target_date' => true,
        'created' => true,
        'modified' => true,
        'participant' => true,
        'difficulty' => true,
        'is_archived' => true,
        'edit_log'  => true,
        'created_by_id' => true,
        'show_on_dashboard' => true,
    ];
    protected array $_virtual = ['status_label'];

    private const STATUS_LABELS = [
        'planned'     => 'Not Started',
        'in_progress' => 'In Progress',
        'on_hold'     => 'On Hold',
        'completed'   => 'Completed',
    ];
    protected function _getStatusLabel(): string
    {
        $status = (string)($this->status ?? '');
        return self::STATUS_LABELS[$status] ?? $status;
    }
}
