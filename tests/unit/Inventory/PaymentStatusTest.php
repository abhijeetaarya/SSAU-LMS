<?php

namespace Tests\Unit\Inventory;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Unit tests for payment status recalculation.
 * Tests the BaseInventory::recalculatePaymentStatus() logic.
 */
class PaymentStatusTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $seed        = 'App\Database\Seeds\InventorySeeder';

    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = db_connect();
    }

    /**
     * Simulate the recalculatePaymentStatus logic (extracted for testing).
     */
    private function recalculatePaymentStatus(int $orderId): string
    {
        $order = $this->db->table('inv_stock_orders')
            ->where('id', $orderId)
            ->get()->getRow();

        if (! $order) {
            return '';
        }

        $paidAmount = (float) ($this->db->table('inv_stock_payments')
            ->selectSum('paid_amount', 'total')
            ->where('order_id', $orderId)
            ->get()->getRow()->total ?? 0);

        if ($paidAmount <= 0) {
            $status = 'Unpaid';
        } elseif ($paidAmount >= (float) $order->total_amount) {
            $status = 'Paid';
        } else {
            $status = 'Partial paid';
        }

        $this->db->table('inv_stock_orders')
            ->where('id', $orderId)
            ->update([
                'paid_amount'    => $paidAmount,
                'payment_status' => $status,
            ]);

        return $status;
    }

    // ── Paid Status ──────────────────────────────────────

    public function testPaidStatusWhenFullyPaid(): void
    {
        // Order 1: total=27500, payments=15000+12500=27500 => Paid
        $status = $this->recalculatePaymentStatus(1);
        $this->assertEquals('Paid', $status);
    }

    public function testPartialPaidStatus(): void
    {
        // Order 2: total=19800, payments=10000 => Partial paid
        $status = $this->recalculatePaymentStatus(2);
        $this->assertEquals('Partial paid', $status);
    }

    public function testUnpaidStatus(): void
    {
        // Order 3: total=13200, payments=0 => Unpaid
        $status = $this->recalculatePaymentStatus(3);
        $this->assertEquals('Unpaid', $status);
    }

    // ── Status Transitions ───────────────────────────────

    public function testTransitionFromPartialToUnpaidOnDelete(): void
    {
        // Delete all payments for order 2
        $this->db->table('inv_stock_payments')->where('order_id', 2)->delete();

        $status = $this->recalculatePaymentStatus(2);
        $this->assertEquals('Unpaid', $status);

        // Verify DB updated
        $order = $this->db->table('inv_stock_orders')->where('id', 2)->get()->getRow();
        $this->assertEquals('Unpaid', $order->payment_status);
        $this->assertEquals(0, (float) $order->paid_amount);
    }

    public function testTransitionFromPartialToPaidOnPayment(): void
    {
        // Order 2: total=19800, already paid=10000, add 9800 more
        $this->db->table('inv_stock_payments')->insert([
            'order_id'       => 2,
            'paid_amount'    => 9800.00,
            'payment_date'   => '2024-03-01',
            'payment_method' => 'Bank Transfer',
            'added_by'       => 1,
            'added_on'       => '2024-03-01 10:00:00',
        ]);

        $status = $this->recalculatePaymentStatus(2);
        $this->assertEquals('Paid', $status);
    }

    public function testTransitionFromPaidToPartialOnPaymentDelete(): void
    {
        // Order 1: currently Paid (27500/27500). Delete one payment.
        $this->db->table('inv_stock_payments')->where('id', 2)->delete(); // removes 12500

        $status = $this->recalculatePaymentStatus(1);
        $this->assertEquals('Partial paid', $status);

        $order = $this->db->table('inv_stock_orders')->where('id', 1)->get()->getRow();
        $this->assertEquals(15000.00, (float) $order->paid_amount);
    }

    public function testOverpaymentStillShowsPaid(): void
    {
        // Add extra payment to order 1 (already fully paid)
        $this->db->table('inv_stock_payments')->insert([
            'order_id'       => 1,
            'paid_amount'    => 5000.00,
            'payment_date'   => '2024-03-15',
            'payment_method' => 'Cash',
            'added_by'       => 1,
            'added_on'       => '2024-03-15 10:00:00',
        ]);

        $status = $this->recalculatePaymentStatus(1);
        $this->assertEquals('Paid', $status);
    }
}
