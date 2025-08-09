<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * ParticipantSupportWorkersFixture
 */
class ParticipantSupportWorkersFixture extends TestFixture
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
                'participant_id' => 1,
                'support_worker_id' => 1,
                'start_date' => '2025-08-09',
                'end_date' => '2025-08-09',
                'created' => '2025-08-09 12:35:03',
                'modified' => '2025-08-09 12:35:03',
            ],
        ];
        parent::init();
    }
}
