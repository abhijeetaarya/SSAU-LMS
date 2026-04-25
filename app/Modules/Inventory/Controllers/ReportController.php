<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Config\InventoryPermissions as Perm;

class ReportController extends BaseInventory
{
    public function index()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Inventory Reports';
        $this->data['invActivePage'] = 'reports';

        return view('\Modules\Inventory\Views\report\index', $this->data);
    }

    public function stockSummary()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Stock Summary Report';
        $this->data['invActivePage'] = 'reports';
        // TODO: Fetch stock summary data

        return view('\Modules\Inventory\Views\report\stock_summary', $this->data);
    }

    public function stockMovement()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Stock Movement Report';
        $this->data['invActivePage'] = 'reports';
        // TODO: Fetch from tbl_stock_ledger with date range

        return view('\Modules\Inventory\Views\report\stock_movement', $this->data);
    }

    public function supplierLedger()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Supplier Ledger';
        $this->data['invActivePage'] = 'reports';
        $this->data['suppliers']     = $this->loadSuppliers();

        return view('\Modules\Inventory\Views\report\supplier_ledger', $this->data);
    }

    public function reorder()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Reorder Report';
        $this->data['invActivePage'] = 'reports';

        return view('\Modules\Inventory\Views\report\reorder', $this->data);
    }

    public function aging()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Aging Report';
        $this->data['invActivePage'] = 'reports';

        return view('\Modules\Inventory\Views\report\aging', $this->data);
    }

    public function returnAnalysis()
    {
        if ($denied = $this->requirePermission(Perm::REPORT_VIEW)) return $denied;

        $this->data['title']         = 'Return Analysis';
        $this->data['invActivePage'] = 'reports';

        return view('\Modules\Inventory\Views\report\return_analysis', $this->data);
    }

    public function export(string $type)
    {
        if ($denied = $this->requirePermission(Perm::EXPORT)) return $denied;
        // TODO: Implement CSV/Excel export per report type
        return $this->jsonError('Not implemented yet.');
    }
}
