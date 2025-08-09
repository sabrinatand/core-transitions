<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\NdisGoalsTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\NdisGoalsTable Test Case
 */
class NdisGoalsTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\NdisGoalsTable
     */
    protected $NdisGoals;

    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.NdisGoals',
        'app.Participants',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('NdisGoals') ? [] : ['className' => NdisGoalsTable::class];
        $this->NdisGoals = $this->getTableLocator()->get('NdisGoals', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->NdisGoals);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\NdisGoalsTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\NdisGoalsTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
