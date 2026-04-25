<?php

/**
 * Inventory Module Routes
 * Auto-loaded by app/Config/Routes.php module scanner.
 */

$routes->group('inventory', [ 'namespace' => 'Modules\Inventory\Controllers' ], function ($routes) {

    // ── Dashboard ────────────────────────────────────────
    $routes->get('/', 'Dashboard::index', ['as' => 'inventory.dashboard']);
    $routes->get('available-stock', 'Dashboard::availableStock', ['as' => 'inventory.available']);
    $routes->get('stock-to-order', 'Dashboard::stockToOrder', ['as' => 'inventory.reorder']);
    $routes->post('product-wise-availability', 'Dashboard::productWiseAvailability');
    $routes->get('dashboard-summary', 'Dashboard::summary');
    $routes->post('product-cascading', 'Dashboard::productCascading');

    // ── Supplier Invoices ────────────────────────────────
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
    $routes->get('return/(:num)/(:num)', 'ReturnStock::form/$1/$2');
    $routes->post('return/save', 'ReturnStock::save');
    $routes->get('mismatch', 'ReturnStock::mismatch', ['as' => 'inventory.mismatch']);
    $routes->post('mismatch/list', 'ReturnStock::mismatchList');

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
