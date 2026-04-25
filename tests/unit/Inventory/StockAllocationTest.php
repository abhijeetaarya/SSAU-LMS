<?php

namespace Tests\Unit\Inventory;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Modules\Inventory\Libraries\StockAllocation;

/**
 * Unit tests for StockAllocation FIFO logic.
 */
class StockAllocationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $seed        = 'App\Database\Seeds\InventorySeeder';

    protected StockAllocation $allocation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->allocation = new StockAllocation(db_connect());
    }

    // ── Available Quantity Tests ──────────────────────────

    public function testGetAvailableQuantityWithStock(): void
    {
        // Product 1, Brand 1, Size 1, Model 1
        // Seeder: quantity=50, assigned=20 (10+10), returned=2
        // Available = 50 - (20 - 2) = 32
        $available = $this->allocation->getAvailableQuantity(1, 1, 1, 1);
        $this->assertEquals(32, $available);
    }

    public function testGetAvailableQuantityNoStock(): void
    {
        // Non-existent product variant
        $available = $this->allocation->getAvailableQuantity(999, 999, 999, 999);
        $this->assertEquals(0, $available);
    }

    public function testValidateAvailabilitySufficient(): void
    {
        $result = $this->allocation->validateAvailability(1, 1, 1, 1, 10);
        $this->assertTrue($result);
    }

    public function testValidateAvailabilityInsufficient(): void
    {
        $result = $this->allocation->validateAvailability(1, 1, 1, 1, 100);
        $this->assertFalse($result);
    }

    // ── FIFO Allocation Tests ────────────────────────────

    public function testBuildAllocationPlanSingleSop(): void
    {
        // Product 1, Brand 1, Size 2, Model 2 has 30 remaining in SOP#2
        $plan = $this->allocation->buildAllocationPlan(1, 1, 2, 2, 5);

        $this->assertIsArray($plan);
        $this->assertNotEmpty($plan);
        $this->assertEquals(5, array_sum(array_column($plan, 'quantity')));

        // Should come from SOP#2 (first available)
        $this->assertEquals(2, $plan[0]['order_product_id']);
    }

    public function testBuildAllocationPlanInsufficientThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient stock');

        $this->allocation->buildAllocationPlan(1, 1, 1, 1, 500);
    }

    public function testBuildAllocationPlanZeroQuantityThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Quantity must be greater than 0');

        $this->allocation->buildAllocationPlan(1, 1, 1, 1, 0);
    }

    // ── Sold Quantity Validation ──────────────────────────

    public function testValidateAgainstSoldQuantityValid(): void
    {
        // This test depends on lead_product_detail having data
        // If no sold data, balance should be 0 - net_assigned
        $result = $this->allocation->validateAgainstSoldQuantity(1, 1, 1, 1, 0);
        $this->assertTrue($result['valid']);
    }

    public function testValidateAgainstSoldQuantityExcessReturnsError(): void
    {
        // Try to assign 1000 to a lead - should fail
        $result = $this->allocation->validateAgainstSoldQuantity(1, 1, 1, 1, 1000);
        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['error']);
    }

    // ── Execute Allocation Plan ──────────────────────────

    public function testExecuteAllocationPlanInsertsRecords(): void
    {
        $plan = [
            ['order_product_id' => 2, 'quantity' => 3],
        ];

        $ids = $this->allocation->executeAllocationPlan($plan, 99, 1, 1, 2, 2, 1);

        $this->assertCount(1, $ids);
        $this->assertGreaterThan(0, $ids[0]);

        // Verify record in database
        $record = db_connect()->table('inv_stock_assigned')
            ->where('id', $ids[0])
            ->get()->getRowArray();

        $this->assertNotNull($record);
        $this->assertEquals(99, (int) $record['lead_id']);
        $this->assertEquals(3, (int) $record['assigned']);
        $this->assertEquals(2, (int) $record['order_product_id']);
    }
}
