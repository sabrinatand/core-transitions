<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ParticipantSupportWorkersTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\ParticipantSupportWorkersTable Test Case
 */
class ParticipantSupportWorkersTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\ParticipantSupportWorkersTable
     */
    protected $ParticipantSupportWorkers;

    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.ParticipantSupportWorkers',
        'app.Participants',
        'app.SupportWorkers',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('ParticipantSupportWorkers') ? [] : ['className' => ParticipantSupportWorkersTable::class];
        $this->ParticipantSupportWorkers = $this->getTableLocator()->get('ParticipantSupportWorkers', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->ParticipantSupportWorkers);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\ParticipantSupportWorkersTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\ParticipantSupportWorkersTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
