<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Photo Entity
 *
 * @property int $id
 * @property int $activity_id
 * @property string $file_path
 * @property string|null $caption
 * @property int $account_id
 * @property \Cake\I18n\DateTime $uploaded_at
 * @property bool $is_visible
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Activity $activity
 * @property \App\Model\Entity\Account $account
 */
class Photo extends Entity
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
        'activity_id' => true,
        'file_path' => true,
        'caption' => true,
        'account_id' => true,
        'uploaded_at' => true,
        'is_visible' => true,
        'created' => true,
        'modified' => true,
        'activity' => true,
        'account' => true,
    ];
}
