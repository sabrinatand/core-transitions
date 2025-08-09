<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\SupportWorkersTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\SupportWorkersTable Test Case
 */
class SupportWorkersTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\SupportWorkersTable
     */
    protected $SupportWorkers;

    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.SupportWorkers',
        'app.Accounts',
        'app.Activities',
        'app.ParticipantSupportWorkers',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('SupportWorkers') ? [] : ['className' => SupportWorkersTable::class];
        $this->SupportWorkers = $this->getTableLocator()->get('SupportWorkers', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->SupportWorkers);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\SupportWorkersTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\SupportWorkersTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
