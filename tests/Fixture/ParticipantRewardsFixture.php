<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ParticipantRewardsFixture
 */
class ParticipantRewardsFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'id' => 1,
                'reward_id' => 1,
                'participant_id' => 1,
                'date_awarded' => '2025-08-09',
                'created' => '2025-08-09 12:34:57',
                'modified' => '2025-08-09 12:34:57',
            ],
        ];
        parent::init();
    }
}
