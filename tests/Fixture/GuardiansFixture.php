<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * GuardiansFixture
 */
class GuardiansFixture extends TestFixture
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
                'account_id' => 1,
                'name' => 'Lorem ipsum dolor sit amet',
                'relationship_with_participant' => 'Lorem ipsum dolor sit amet',
                'created' => '2025-08-09 12:33:58',
                'modified' => '2025-08-09 12:33:58',
            ],
        ];
        parent::init();
    }
}
