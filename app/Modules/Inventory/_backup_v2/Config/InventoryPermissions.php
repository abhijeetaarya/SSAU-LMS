<?php

namespace Modules\Inventory\Config;

/**
 * Centralised permission keys for the Inventory module.
 *
 * Usage in controllers:
 *   if (! auth()->user()->can(InventoryPermissions::INVOICE_CREATE)) { ... }
 *
 * Usage in route filters:
 *   'filter' => 'adminAcl:perm:inventory.invoice.create'
 */
class InventoryPermissions
{
    // ── Dashboard ────────────────────────────────────────
    public const DASHBOARD_VIEW        = 'inventory.dashboard.view';
    public const AVAILABLE_STOCK_VIEW  = 'inventory.stock.available';
    public const STOCK_TO_ORDER_VIEW   = 'inventory.stock.reorder';

    // ── Supplier Invoices ────────────────────────────────
    public const INVOICE_VIEW          = 'inventory.invoice.view';
    public const INVOICE_CREATE        = 'inventory.invoice.create';
    public const INVOICE_EDIT          = 'inventory.invoice.edit';
    public const INVOICE_DELETE        = 'inventory.invoice.delete';
    public const INVOICE_PAYMENT       = 'inventory.invoice.payment';
    public const INVOICE_INDIVIDUAL    = 'inventory.invoice.individual';

    // ── Stock Allocation ─────────────────────────────────
    public const ALLOCATED_VIEW        = 'inventory.allocated.view';
    public const ASSIGN_CUSTOMER       = 'inventory.assign.customer';
    public const ASSIGN_PRODUCT        = 'inventory.assign.product';
    public const ASSIGNMENT_EDIT       = 'inventory.assignment.edit';
    public const ASSIGNMENT_DELETE      = 'inventory.assignment.delete';

    // ── Return Stock ─────────────────────────────────────
    public const RETURN_VIEW           = 'inventory.return.view';
    public const RETURN_CREATE         = 'inventory.return.create';
    public const MISMATCH_VIEW         = 'inventory.mismatch.view';

    // ── Packing Slip ─────────────────────────────────────
    public const PACKINGSLIP_VIEW      = 'inventory.packingslip.view';
    public const PACKINGSLIP_GENERATE  = 'inventory.packingslip.generate';
    public const PACKINGSLIP_SIGN      = 'inventory.packingslip.sign';

    // ── Export / Audit ───────────────────────────────────
    public const EXPORT                = 'inventory.export';
    public const AUDIT_VIEW            = 'inventory.audit.view';

    /**
     * All permissions grouped by module section.
     * Useful for seeding or ACL matrix UI.
     */
    public static function all(): array
    {
        return [
            'Dashboard' => [
                self::DASHBOARD_VIEW,
                self::AVAILABLE_STOCK_VIEW,
                self::STOCK_TO_ORDER_VIEW,
            ],
            'Invoices' => [
                self::INVOICE_VIEW,
                self::INVOICE_CREATE,
                self::INVOICE_EDIT,
                self::INVOICE_DELETE,
                self::INVOICE_PAYMENT,
                self::INVOICE_INDIVIDUAL,
            ],
            'Stock Allocation' => [
                self::ALLOCATED_VIEW,
                self::ASSIGN_CUSTOMER,
                self::ASSIGN_PRODUCT,
                self::ASSIGNMENT_EDIT,
                self::ASSIGNMENT_DELETE,
            ],
            'Return Stock' => [
                self::RETURN_VIEW,
                self::RETURN_CREATE,
                self::MISMATCH_VIEW,
            ],
            'Packing Slip' => [
                self::PACKINGSLIP_VIEW,
                self::PACKINGSLIP_GENERATE,
                self::PACKINGSLIP_SIGN,
            ],
            'General' => [
                self::EXPORT,
                self::AUDIT_VIEW,
            ],
        ];
    }
}
