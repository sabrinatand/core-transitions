<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * GuardiansParticipantsFixture
 */
class GuardiansParticipantsFixture extends TestFixture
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
                'guardian_id' => 1,
                'participant_id' => 1,
                'relationship' => 'Lorem ipsum dolor sit amet',
                'created' => '2025-08-17 11:49:23',
            ],
        ];
        parent::init();
    }
}
