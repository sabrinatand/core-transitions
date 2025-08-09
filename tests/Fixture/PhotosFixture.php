<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * PhotosFixture
 */
class PhotosFixture extends TestFixture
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
                'activity_id' => 1,
                'file_path' => 'Lorem ipsum dolor sit amet',
                'caption' => 'Lorem ipsum dolor sit amet',
                'account_id' => 1,
                'uploaded_at' => '2025-08-09 12:34:38',
                'is_visible' => 1,
                'created' => '2025-08-09 12:34:38',
                'modified' => '2025-08-09 12:34:38',
            ],
        ];
        parent::init();
    }
}
