<?php

/**
 * Inventory Module Routes
 * Auto-loaded by app/Config/Routes.php module scanner.
 *
 * Table naming: tbl_stock_* / tbl_warehouses / tbl_warehouse_locations
 * Existing read-only: tbl_product, tbl_product_brand, tbl_product_size, tbl_product_model,
 *                     tbl_suppliers, product_detail (VIEW), lead_product_detail (VIEW)
 */

$routes->group('inventory', ['namespace' => 'Modules\Inventory\Controllers', 'filter' => 'adminAcl:perm,sidebar.inventory'], function ($routes) {

    // ── Dashboard ────────────────────────────────────────
    $routes->get('/', 'Dashboard::index', ['as' => 'inventory.dashboard']);
    $routes->get('available-stock', 'Dashboard::availableStock', ['as' => 'inventory.available']);
    $routes->get('stock-to-order', 'Dashboard::stockToOrder', ['as' => 'inventory.reorder']);
    $routes->post('product-wise-availability', 'Dashboard::productWiseAvailability');
    $routes->get('dashboard-summary', 'Dashboard::summary');
    $routes->post('product-cascading', 'Dashboard::productCascading');

    // ── Supplier Invoices (Stock Orders) ─────────────────
    $routes->get('invoice', 'InvoiceController::index', ['as' => 'inventory.invoice.index']);
    $routes->post('invoice/list', 'InvoiceController::list');
    $routes->get('invoice/create', 'InvoiceController::create', ['as' => 'inventory.invoice.create']);
    $routes->post('invoice/store', 'InvoiceController::store');
    $routes->get('invoice/(:num)/edit', 'InvoiceController::edit/$1');
    $routes->post('invoice/(:num)/update', 'InvoiceController::update/$1');
    $routes->post('invoice/(:num)/delete', 'InvoiceController::destroy/$1');
    $routes->post('invoice/product/(:num)/delete', 'InvoiceController::destroyProduct/$1');
    $routes->post('invoice/file/(:num)/delete', 'InvoiceController::destroyFile/$1');
    $routes->get('invoice/(:num)/payment', 'InvoiceController::payment/$1');
    $routes->post('invoice/(:num)/payment/store', 'InvoiceController::storePayment/$1');
    $routes->post('invoice/(:num)/payment/(:num)/delete', 'InvoiceController::destroyPayment/$1/$2');
    $routes->get('invoice/(:num)/detail', 'InvoiceController::productDetail/$1');
    $routes->get('invoice/create-individual', 'InvoiceController::createIndividual');
    $routes->post('invoice/store-individual', 'InvoiceController::storeIndividual');
    $routes->get('invoice/supplier-balance/(:num)', 'InvoiceController::supplierBalance/$1');
    $routes->post('invoice/summary', 'InvoiceController::invoiceSummary');

    // ── Stock Allocation ─────────────────────────────────
    $routes->get('allocated', 'StockRelease::index', ['as' => 'inventory.allocated']);
    $routes->post('allocated/list', 'StockRelease::list');
    $routes->get('assign/customer', 'StockRelease::assignByCustomer');
    $routes->get('assign/customer/(:num)', 'StockRelease::assignByCustomer/$1');
    $routes->post('assign/customer/save', 'StockRelease::saveAssignment');
    $routes->get('assign/product', 'StockRelease::assignByProduct');
    $routes->post('assign/product/save', 'StockRelease::saveProductAssignment');
    $routes->get('assignment/(:num)/edit', 'StockRelease::editAssignment/$1');
    $routes->post('assignment/(:num)/delete', 'StockRelease::destroyAssignment/$1');
    $routes->post('assignment/all/(:num)/delete', 'StockRelease::destroyAllAssignments/$1');
    $routes->post('search-customers', 'StockRelease::searchCustomers');
    $routes->post('customer-products/(:num)', 'StockRelease::customerProducts/$1');
    $routes->post('available-quantity', 'StockRelease::availableQuantity');

    // ── Return Stock ─────────────────────────────────────
    $routes->get('return', 'ReturnStock::index', ['as' => 'inventory.return']);
    $routes->post('return/list', 'ReturnStock::returnList');
    $routes->get('return/(:num)/(:num)', 'ReturnStock::form/$1/$2');
    $routes->post('return/save', 'ReturnStock::save');
    $routes->get('return/pending', 'ReturnStock::pending');
    $routes->post('return/(:num)/approve', 'ReturnStock::approve/$1');
    $routes->post('return/(:num)/reject', 'ReturnStock::reject/$1');
    $routes->get('mismatch', 'ReturnStock::mismatch', ['as' => 'inventory.mismatch']);
    $routes->post('mismatch/list', 'ReturnStock::mismatchList');

    // ── Warehouse Management ─────────────────────────────
    $routes->get('warehouse', 'WarehouseController::index', ['as' => 'inventory.warehouse']);
    $routes->get('warehouse/create', 'WarehouseController::create');
    $routes->post('warehouse/store', 'WarehouseController::store');
    $routes->get('warehouse/(:num)/edit', 'WarehouseController::edit/$1');
    $routes->post('warehouse/(:num)/update', 'WarehouseController::update/$1');
    $routes->post('warehouse/(:num)/delete', 'WarehouseController::destroy/$1');
    $routes->post('warehouse/(:num)/locations', 'WarehouseController::locations/$1');
    $routes->post('warehouse/location/store', 'WarehouseController::storeLocation');
    $routes->post('warehouse/location/(:num)/delete', 'WarehouseController::destroyLocation/$1');

    // ── Stock Adjustments ────────────────────────────────
    $routes->get('adjustment', 'AdjustmentController::index', ['as' => 'inventory.adjustment']);
    $routes->post('adjustment/list', 'AdjustmentController::list');
    $routes->get('adjustment/create', 'AdjustmentController::create');
    $routes->post('adjustment/store', 'AdjustmentController::store');
    $routes->post('adjustment/(:num)/approve', 'AdjustmentController::approve/$1');
    $routes->post('adjustment/(:num)/reject', 'AdjustmentController::reject/$1');

    // ── Stock Transfers ──────────────────────────────────
    $routes->get('transfer', 'TransferController::index', ['as' => 'inventory.transfer']);
    $routes->post('transfer/list', 'TransferController::list');
    $routes->get('transfer/create', 'TransferController::create');
    $routes->post('transfer/store', 'TransferController::store');
    $routes->post('transfer/(:num)/complete', 'TransferController::complete/$1');
    $routes->post('transfer/(:num)/cancel', 'TransferController::cancel/$1');

    // ── Serial Numbers ───────────────────────────────────
    $routes->get('serial', 'SerialNumberController::index', ['as' => 'inventory.serial']);
    $routes->post('serial/list', 'SerialNumberController::list');
    $routes->get('serial/(:num)/history', 'SerialNumberController::history/$1');

    // ── Reports ──────────────────────────────────────────
    $routes->get('report', 'ReportController::index', ['as' => 'inventory.report']);
    $routes->get('report/stock-summary', 'ReportController::stockSummary');
    $routes->get('report/stock-movement', 'ReportController::stockMovement');
    $routes->get('report/supplier-ledger', 'ReportController::supplierLedger');
    $routes->get('report/reorder', 'ReportController::reorder');
    $routes->get('report/aging', 'ReportController::aging');
    $routes->get('report/return-analysis', 'ReportController::returnAnalysis');
    $routes->post('report/export/(:segment)', 'ReportController::export/$1');

    // ── Audit Log ────────────────────────────────────────
    $routes->get('audit-log', 'AuditLog::index', ['as' => 'inventory.audit']);
    $routes->post('audit-log/list', 'AuditLog::list');

    // ── Packing Slip ─────────────────────────────────────
    $routes->get('packingslip/(:num)', 'PackingSlip::index/$1');
    $routes->post('packingslip/save-data', 'PackingSlip::saveData');
    $routes->post('packingslip/save-signature', 'PackingSlip::saveSignature');
    $routes->post('packingslip/upload-files', 'PackingSlip::uploadFiles');
    $routes->post('packingslip/file/(:num)/delete', 'PackingSlip::deleteFile/$1');
    $routes->post('packingslip/generate/(:num)', 'PackingSlip::generate/$1');
    $routes->post('packingslip/signature-modal', 'PackingSlip::signatureModal');
});
