<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;
use Authentication\PasswordHasher\DefaultPasswordHasher;

/**
 * Account Entity
 *
 * @property int $id
 * @property string $email
 * @property string $password
 * @property string $role
 * @property bool $is_active
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime|null $modified
 *
 * @property \App\Model\Entity\Admin $admin
 * @property \App\Model\Entity\Guardian $guardian
 * @property \App\Model\Entity\Participant $participant
 * @property \App\Model\Entity\SupportWorker $support_worker
 * @property \App\Model\Entity\Photo[] $photos
 * @property \App\Model\Entity\ProgressUpdate[] $progress_updates
 */
class Account extends Entity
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
        'email' => true,
        'password' => true,
        'confirm_password' => true,
        'role' => true,
        'is_active' => true,
        'created' => true,
        'modified' => true,
        'reset_token' => true,
        'reset_token_expiry' => true,
//        'admin' => true,
//        'guardian' => true,
        'participant' => true,
//        'support_worker' => true,
        'photos' => true,
        'progress_updates' => true,
        'is_super_admin' => true,
        'first_name' => true,
        'last_name' => true,
    ];

    /**
     * Fields that are excluded from JSON versions of the entity.
     *
     * @var list<string>
     */
    protected array $_hidden = [
        'password',
        'confirm_password',
    ];

    protected function _setPassword(?string $password): ?string
    {
        if ($password === null || $password === '') {
            return null;
        }
        return (new DefaultPasswordHasher())->hash($password);
    }
}
