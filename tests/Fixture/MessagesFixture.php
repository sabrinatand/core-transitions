<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * MessagesFixture
 */
class MessagesFixture extends TestFixture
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
                'sender_id' => 1,
                'receiver_id' => 1,
                'participant_id' => 1,
                'text' => 'Lorem ipsum dolor sit amet, aliquet feugiat. Convallis morbi fringilla gravida, phasellus feugiat dapibus velit nunc, pulvinar eget sollicitudin venenatis cum nullam, vivamus ut a sed, mollitia lectus. Nulla vestibulum massa neque ut et, id hendrerit sit, feugiat in taciti enim proin nibh, tempor dignissim, rhoncus duis vestibulum nunc mattis convallis.',
                'attachment_url' => 'Lorem ipsum dolor sit amet',
                'sent_at' => '2025-08-09 12:35:09',
                'is_read' => 1,
                'created' => '2025-08-09 12:35:09',
                'modified' => '2025-08-09 12:35:09',
            ],
        ];
        parent::init();
    }
}
