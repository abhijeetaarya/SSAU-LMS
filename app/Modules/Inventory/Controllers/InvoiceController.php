<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\InvoiceModel;
use Modules\Inventory\Models\StockOrderItemModel;
use Modules\Inventory\Models\InvoiceFileModel;
use Modules\Inventory\Models\PaymentModel;
use Modules\Inventory\Config\InventoryPermissions as Perm;

class InvoiceController extends BaseInventory
{
    protected InvoiceModel        $invoiceModel;
    protected StockOrderItemModel $itemModel;
    protected PaymentModel        $paymentModel;
    protected InvoiceFileModel    $fileModel;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->invoiceModel = new InvoiceModel();
        $this->itemModel    = new StockOrderItemModel();
        $this->paymentModel = new PaymentModel();
        $this->fileModel    = new InvoiceFileModel();
    }

    // ── List ─────────────────────────────────────────────

    public function index()
    {
        if ($denied = $this->requirePermission(Perm::INVOICE_VIEW)) return $denied;

        $this->data['title']         = 'Supplier Invoices';
        $this->data['invActivePage'] = 'invoices';
        $this->data['suppliers']     = $this->loadSuppliers();
        $this->data['warehouses']    = $this->loadWarehouses();
        $this->data['canCreate']     = $this->userCan(Perm::INVOICE_CREATE);
        $this->data['canEdit']       = $this->userCan(Perm::INVOICE_EDIT);
        $this->data['canDelete']     = $this->userCan(Perm::INVOICE_DELETE);
        $this->data['canPayment']    = $this->userCan(Perm::INVOICE_PAYMENT);

        $this->phptojs->put([
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\invoice\index', $this->data);
    }

    public function list()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');

        $params = $this->request->getPost();
        $result = $this->invoiceModel->getInvoiceListForDataTable($params);
        $result['summary'] = $this->invoiceModel->getInvoiceSummary($params);

        return $this->response->setJSON($result);
    }

    // ── Create / Store ───────────────────────────────────

    public function create()
    {
        if ($denied = $this->requirePermission(Perm::INVOICE_CREATE)) return $denied;

        $this->data['title']         = 'Add Stock';
        $this->data['invActivePage'] = 'invoice_create';
        $this->data['action']        = 'Add';
        $this->data['id']            = '';
        $this->data['suppliers']     = $this->loadSuppliers();
        $this->data['warehouses']    = $this->loadWarehouses();

        $this->phptojs->put([
            'action'   => 'Add',
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\invoice\form', $this->data);
    }

    public function store()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_CREATE)) return $denied;

        $post = $this->request->getPost();

        // Validate header fields
        $rules = [
            'supplier_id'    => 'required|integer',
            'invoice_no'     => 'required|max_length[100]',
            'invoice_date'   => 'required',
            'stock_in_date'  => 'required',
            'invoice_amount' => 'required|decimal',
            'total_amount'   => 'required|decimal',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Please provide all required fields.', $this->validator->getErrors());
        }

        // Check duplicate invoice number for this supplier
        if ($this->invoiceModel->isDuplicate((int) $post['supplier_id'], $post['invoice_no'])) {
            return $this->jsonError('Duplicate invoice. This supplier already has invoice #' . esc($post['invoice_no']));
        }

        // Parse product rows from form
        $products = $this->parseProductRows($post);
        if (empty($products)) {
            return $this->jsonError('At least one product is required.');
        }

        // Check duplicate product variants within this invoice
        $keys = array_map(fn($p) => "{$p['product_id']}-{$p['brand_id']}-{$p['size_id']}-{$p['model_id']}", $products);
        if (count($keys) !== count(array_unique($keys))) {
            return $this->jsonError('Duplicate product detected. Each product variant must be unique.');
        }

        // Transaction
        $db = $this->db;
        $db->transStart();

        $orderId = $this->invoiceModel->insert([
            'supplier_id'    => (int) $post['supplier_id'],
            'warehouse_id'   => (int) ($post['warehouse_id'] ?? $this->getDefaultWarehouseId()),
            'invoice_no'     => $post['invoice_no'],
            'invoice_date'   => $post['invoice_date'],
            'stock_in_date'  => $post['stock_in_date'],
            'invoice_amount' => (float) $post['invoice_amount'],
            'gst_amount'     => (float) ($post['gst_amount'] ?? 0),
            'total_amount'   => (float) $post['total_amount'],
            'remarks'        => $post['remarks'] ?? '',
            'added_by'       => $this->userId,
            'added_on'       => date('Y-m-d'),
        ]);

        foreach ($products as $p) {
            $this->itemModel->insert([
                'order_id'    => $orderId,
                'product_id'  => (int) $p['product_id'],
                'brand_id'    => (int) $p['brand_id'],
                'size_id'     => (int) $p['size_id'],
                'model_id'    => (int) $p['model_id'],
                'warehouse_id'=> (int) ($post['warehouse_id'] ?? $this->getDefaultWarehouseId()),
                'quantity'    => (int) $p['quantity'],
                'unit_price'  => (float) $p['unit_price'],
                'gst_applied' => $p['gst_applied'] ? 'Yes' : 'No',
                'price'       => (float) $p['price'],
                'remaining'   => (int) $p['quantity'],
                'status'      => 'In progress',
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to save invoice. Please try again.');
        }

        // Handle file uploads
        $this->handleFileUploads($orderId);

        // Audit log
        $this->auditLog('create', 'invoice', $orderId, [
            'metadata' => ['invoice_no' => $post['invoice_no'], 'total' => $post['total_amount']],
        ]);

        return $this->jsonSuccess('Invoice added successfully.', ['id' => $orderId]);
    }

    // ── Edit / Update ────────────────────────────────────

    public function edit(int $id)
    {
        if ($denied = $this->requirePermission(Perm::INVOICE_EDIT)) return $denied;

        $this->data['title']         = 'Edit Stock Order';
        $this->data['invActivePage'] = 'invoices';
        $this->data['action']        = 'Edit';
        $this->data['id']            = $id;
        $this->data['suppliers']     = $this->loadSuppliers();
        $this->data['warehouses']    = $this->loadWarehouses();
        $this->data['idata']         = $this->invoiceModel->find($id);
        $this->data['pdata']         = $this->itemModel->getByOrderId($id);
        $this->data['files']         = $this->fileModel->getByOrderId($id);

        $this->phptojs->put([
            'action'            => 'Edit',
            'products'          => $this->loadProductHierarchyFlat(),
            'selected_products' => $this->data['pdata'],
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\invoice\form', $this->data);
    }

    public function update(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_EDIT)) return $denied;

        $post = $this->request->getPost();

        $rules = [
            'supplier_id'    => 'required|integer',
            'invoice_no'     => 'required|max_length[100]',
            'invoice_date'   => 'required',
            'stock_in_date'  => 'required',
            'invoice_amount' => 'required|decimal',
            'total_amount'   => 'required|decimal',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Validation failed.', $this->validator->getErrors());
        }

        if ($this->invoiceModel->isDuplicate((int) $post['supplier_id'], $post['invoice_no'], $id)) {
            return $this->jsonError('Duplicate invoice number for this supplier.');
        }

        $products = $this->parseProductRows($post);
        if (empty($products)) {
            return $this->jsonError('At least one product is required.');
        }

        $db = $this->db;
        $db->transStart();

        $this->invoiceModel->update($id, [
            'supplier_id'    => (int) $post['supplier_id'],
            'warehouse_id'   => (int) ($post['warehouse_id'] ?? $this->getDefaultWarehouseId()),
            'invoice_no'     => $post['invoice_no'],
            'invoice_date'   => $post['invoice_date'],
            'stock_in_date'  => $post['stock_in_date'],
            'invoice_amount' => (float) $post['invoice_amount'],
            'gst_amount'     => (float) ($post['gst_amount'] ?? 0),
            'total_amount'   => (float) $post['total_amount'],
            'remarks'        => $post['remarks'] ?? '',
            'updated_by'     => $this->userId,
            'updated_on'     => date('Y-m-d'),
        ]);

        // Update or insert product rows
        foreach ($products as $p) {
            $itemId = ! empty($p['item_id']) ? (int) $p['item_id'] : 0;

            if ($itemId > 0) {
                // Existing row — update, recalculate remaining
                $existing = $this->itemModel->find($itemId);
                if ($existing) {
                    $assigned = (int) ($db->table('tbl_stock_assignments')
                        ->selectSum('assigned', 'total')
                        ->where('order_item_id', $itemId)
                        ->get()->getRow()->total ?? 0);

                    $returned = (int) ($db->table('tbl_stock_returns')
                        ->selectSum('quantity', 'total')
                        ->where('order_item_id', $itemId)
                        ->get()->getRow()->total ?? 0);

                    $newRemaining = (int) $p['quantity'] - ($assigned - $returned);

                    $this->itemModel->update($itemId, [
                        'product_id'  => (int) $p['product_id'],
                        'brand_id'    => (int) $p['brand_id'],
                        'size_id'     => (int) $p['size_id'],
                        'model_id'    => (int) $p['model_id'],
                        'quantity'    => (int) $p['quantity'],
                        'unit_price'  => (float) $p['unit_price'],
                        'gst_applied' => $p['gst_applied'] ? 'Yes' : 'No',
                        'price'       => (float) $p['price'],
                        'remaining'   => max(0, $newRemaining),
                        'status'      => $newRemaining <= 0 ? 'Completed' : 'In progress',
                    ]);
                }
            } else {
                // New row
                $this->itemModel->insert([
                    'order_id'    => $id,
                    'product_id'  => (int) $p['product_id'],
                    'brand_id'    => (int) $p['brand_id'],
                    'size_id'     => (int) $p['size_id'],
                    'model_id'    => (int) $p['model_id'],
                    'warehouse_id'=> (int) ($post['warehouse_id'] ?? $this->getDefaultWarehouseId()),
                    'quantity'    => (int) $p['quantity'],
                    'unit_price'  => (float) $p['unit_price'],
                    'gst_applied' => $p['gst_applied'] ? 'Yes' : 'No',
                    'price'       => (float) $p['price'],
                    'remaining'   => (int) $p['quantity'],
                    'status'      => 'In progress',
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to update invoice.');
        }

        $this->handleFileUploads($id);
        $this->auditLog('update', 'invoice', $id);

        return $this->jsonSuccess('Invoice updated successfully.');
    }

    // ── Delete ───────────────────────────────────────────

    public function destroy(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_DELETE)) return $denied;

        if ($this->invoiceModel->hasAssignedStock($id)) {
            return $this->jsonError('Cannot delete invoice with assigned stock.');
        }

        $db = $this->db;
        $db->transStart();

        $db->table('tbl_stock_order_files')->where('order_id', $id)->delete();
        $db->table('tbl_stock_payments')->where('order_id', $id)->delete();
        $db->table('tbl_stock_order_items')->where('order_id', $id)->delete();
        $this->invoiceModel->delete($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to delete invoice.');
        }

        $this->auditLog('delete', 'invoice', $id);

        return $this->jsonSuccess('Invoice deleted successfully.');
    }

    public function destroyProduct(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_EDIT)) return $denied;

        $item = $this->itemModel->find($id);
        if (! $item) {
            return $this->jsonError('Product row not found.');
        }

        if ($this->itemModel->hasAssignments($id)) {
            return $this->jsonError('Cannot delete product row with existing assignments.');
        }

        $this->itemModel->delete($id);

        // Recalculate invoice totals
        $orderId = (int) $item['order_id'];
        $newAmount = (float) ($this->db->table('tbl_stock_order_items')
            ->selectSum('price', 'total')
            ->where('order_id', $orderId)
            ->get()->getRow()->total ?? 0);

        $gstAmount = (float) ($this->db->table('tbl_stock_order_items')
            ->select("SUM(CASE WHEN gst_applied = 'Yes' THEN quantity * unit_price * 0.10 ELSE 0 END) AS total")
            ->where('order_id', $orderId)
            ->get()->getRow()->total ?? 0);

        $this->invoiceModel->update($orderId, [
            'invoice_amount' => $newAmount,
            'gst_amount'     => $gstAmount,
            'total_amount'   => $newAmount + $gstAmount,
            'updated_by'     => $this->userId,
            'updated_on'     => date('Y-m-d'),
        ]);

        return $this->jsonSuccess('Product row deleted.');
    }

    public function destroyFile(int $id)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_EDIT)) return $denied;

        $file = $this->fileModel->find($id);
        if (! $file) {
            return $this->jsonError('File not found.');
        }

        $this->fileModel->delete($id);

        return $this->jsonSuccess('File deleted.');
    }

    // ── Payment ──────────────────────────────────────────

    public function payment(int $id)
    {
        if ($denied = $this->requirePermission(Perm::INVOICE_PAYMENT)) return $denied;

        $invoice = $this->invoiceModel->getInvoiceWithProducts($id);
        if (! $invoice) {
            if ($this->request->isAJAX()) {
                return $this->response->setBody('<div class="text-center text-danger py-4">Invoice not found.</div>');
            }
            return redirect()->to(site_url('inventory/invoice'))->with('error', 'Invoice not found.');
        }

        // AJAX → return offcanvas partial
        if ($this->request->isAJAX()) {
            return $this->response->setBody(
                view('\Modules\Inventory\Views\invoice\payment_offcanvas', ['invoice' => $invoice])
            );
        }

        // Direct URL → full page
        $this->data['title']         = 'Invoice Payment';
        $this->data['invActivePage'] = 'invoices';
        $this->data['id']            = $id;
        $this->data['invoice']       = $invoice;
        $this->data['invoice_data']  = $invoice;
        $this->data['payments']      = $invoice['payments'] ?? [];
        $this->data['files']         = $invoice['files'] ?? [];

        return view('\Modules\Inventory\Views\invoice\payment', $this->data);
    }

    public function storePayment(int $orderId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_PAYMENT)) return $denied;

        $rules = [
            'paid_amount'    => 'required|decimal|greater_than[0]',
            'payment_date'   => 'required',
            'payment_method' => 'required|max_length[50]',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Validation failed.', $this->validator->getErrors());
        }

        $post = $this->request->getPost();

        $this->paymentModel->insert([
            'order_id'          => $orderId,
            'paid_amount'       => (float) $post['paid_amount'],
            'payment_date'      => $post['payment_date'],
            'payment_method'    => $post['payment_method'],
            'reference_no'      => $post['reference_no'] ?? null,
            'next_payment_date' => ! empty($post['next_payment_date']) ? $post['next_payment_date'] : null,
            'added_by'          => $this->userId,
            'added_on'          => date('Y-m-d'),
        ]);

        $this->recalculatePaymentStatus($orderId);

        $this->auditLog('payment_add', 'invoice', $orderId, [
            'metadata' => ['amount' => $post['paid_amount'], 'method' => $post['payment_method']],
        ]);

        return $this->jsonSuccess('Payment recorded.');
    }

    public function destroyPayment(int $orderId, int $paymentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_PAYMENT)) return $denied;

        $payment = $this->paymentModel->find($paymentId);
        if (! $payment || (int) $payment['order_id'] !== $orderId) {
            return $this->jsonError('Payment not found.');
        }

        $this->paymentModel->delete($paymentId);
        $this->recalculatePaymentStatus($orderId);

        $this->auditLog('payment_delete', 'invoice', $orderId, [
            'metadata' => ['payment_id' => $paymentId],
        ]);

        return $this->jsonSuccess('Payment deleted.');
    }

    // ── Product Detail (AJAX) ────────────────────────────

    public function productDetail(int $id)
    {
        $products = $this->itemModel->getByOrderId($id);
        return view('\Modules\Inventory\Views\partial\invoice_product_detail', ['pData' => $products]);
    }

    // ── Individual Invoice ───────────────────────────────

    public function createIndividual()
    {
        if ($denied = $this->requirePermission(Perm::INVOICE_INDIVIDUAL)) return $denied;

        $this->data['title']         = 'Add Individual Stock';
        $this->data['invActivePage'] = 'invoices';
        $this->data['action']        = 'Add';
        $this->data['id']            = '';
        $this->data['suppliers']     = $this->loadSuppliers();
        $this->data['warehouses']    = $this->loadWarehouses();

        $this->phptojs->put([
            'action'   => 'Add',
            'products' => $this->loadProductHierarchyFlat(),
        ]);
        $this->data['phptojs'] = $this->phptojs->getJsVars();

        return view('\Modules\Inventory\Views\invoice\individual_form', $this->data);
    }

    public function storeIndividual()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        if ($denied = $this->requirePermission(Perm::INVOICE_INDIVIDUAL)) return $denied;

        $post = $this->request->getPost();

        $rules = [
            'supplier_id'   => 'required|integer',
            'invoice_no'    => 'required|max_length[100]',
            'invoice_date'  => 'required',
            'stock_in_date' => 'required',
            'lead_id'       => 'required|integer',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Validation failed.', $this->validator->getErrors());
        }

        $products = $this->parseProductRows($post);
        if (empty($products)) {
            return $this->jsonError('At least one product is required.');
        }

        $db = $this->db;
        $db->transStart();

        $orderId = $this->invoiceModel->insert([
            'supplier_id'    => (int) $post['supplier_id'],
            'warehouse_id'   => (int) ($post['warehouse_id'] ?? $this->getDefaultWarehouseId()),
            'invoice_no'     => $post['invoice_no'],
            'invoice_date'   => $post['invoice_date'],
            'stock_in_date'  => $post['stock_in_date'],
            'invoice_amount' => (float) ($post['invoice_amount'] ?? 0),
            'gst_amount'     => (float) ($post['gst_amount'] ?? 0),
            'total_amount'   => (float) ($post['total_amount'] ?? 0),
            'is_individual'  => 1,
            'lead_id'        => (int) $post['lead_id'],
            'remarks'        => $post['remarks'] ?? '',
            'added_by'       => $this->userId,
            'added_on'       => date('Y-m-d'),
        ]);

        $leadId = (int) $post['lead_id'];

        foreach ($products as $p) {
            $itemId = $this->itemModel->insert([
                'order_id'    => $orderId,
                'product_id'  => (int) $p['product_id'],
                'brand_id'    => (int) $p['brand_id'],
                'size_id'     => (int) $p['size_id'],
                'model_id'    => (int) $p['model_id'],
                'warehouse_id'=> (int) ($post['warehouse_id'] ?? $this->getDefaultWarehouseId()),
                'quantity'    => (int) $p['quantity'],
                'unit_price'  => (float) $p['unit_price'],
                'gst_applied' => $p['gst_applied'] ? 'Yes' : 'No',
                'price'       => (float) $p['price'],
                'remaining'   => 0,
                'status'      => 'Completed',
            ]);

            // Immediately assign to customer
            $db->table('tbl_stock_assignments')->insert([
                'order_item_id' => $itemId,
                'lead_id'       => $leadId,
                'product_id'    => (int) $p['product_id'],
                'brand_id'      => (int) $p['brand_id'],
                'size_id'       => (int) $p['size_id'],
                'model_id'      => (int) $p['model_id'],
                'assigned'      => (int) $p['quantity'],
                'assigned_date' => date('Y-m-d'),
                'assigned_by'   => $this->userId,
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to save individual invoice.');
        }

        $this->handleFileUploads($orderId);
        $this->auditLog('create_individual', 'invoice', $orderId, ['lead_id' => $leadId]);

        return $this->jsonSuccess('Individual invoice created and stock assigned.');
    }

    // ── Supplier Balance ─────────────────────────────────

    public function supplierBalance(int $supplierId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        return $this->response->setJSON($this->invoiceModel->getSupplierBalance($supplierId));
    }

    public function invoiceSummary()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Direct access not allowed.');
        $filters = $this->request->getPost();
        return $this->response->setJSON($this->invoiceModel->getInvoiceSummary($filters));
    }

    // ── Private Helpers ──────────────────────────────────

    /**
     * Parse product rows from form POST data.
     * Supports both formats:
     *   - rows[N][product_id] (new views)
     *   - product_id_N (legacy/backup_v2)
     */
    private function parseProductRows(array $post): array
    {
        $products = [];

        // New format: rows[1][product_id], rows[2][product_id], ...
        if (! empty($post['rows']) && is_array($post['rows'])) {
            foreach ($post['rows'] as $row) {
                $pid   = (int) ($row['product_id'] ?? 0);
                $bid   = (int) ($row['brand_id'] ?? 0);
                $sid   = (int) ($row['size_id'] ?? 0);
                $mid   = (int) ($row['model_id'] ?? 0);
                $qty   = (int) ($row['quantity'] ?? 0);
                $price = (float) ($row['unit_price'] ?? 0);
                $gst   = (int) ($row['gst'] ?? 1);

                if ($pid > 0 && $bid > 0 && $sid > 0 && $mid > 0 && $qty > 0 && $price > 0) {
                    $lineTotal = $qty * $price;
                    $products[] = [
                        'item_id'     => $row['item_id'] ?? 0,
                        'product_id'  => $pid,
                        'brand_id'    => $bid,
                        'size_id'     => $sid,
                        'model_id'    => $mid,
                        'quantity'    => $qty,
                        'unit_price'  => $price,
                        'gst_applied' => $gst,
                        'price'       => $lineTotal,
                    ];
                }
            }
        }

        return $products;
    }

    /**
     * Handle file uploads for an order — upload to local storage.
     */
    private function handleFileUploads(int $orderId): void
    {
        $files = $this->request->getFileMultiple('files');
        if (empty($files) || ! $files[0]->isValid()) {
            return;
        }

        $uploadPath = WRITEPATH . 'uploads/stock_invoice/' . $orderId;
        if (! is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        foreach ($files as $file) {
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }

            $safeName = $file->getRandomName();
            $file->move($uploadPath, $safeName);

            $fileUrl = 'uploads/stock_invoice/' . $orderId . '/' . $safeName;

            $this->fileModel->insert([
                'order_id'  => $orderId,
                'filename'  => $safeName,
                'filepath'  => $uploadPath . '/' . $safeName,
                'fileurl'   => $fileUrl,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getClientMimeType(),
                'added_by'  => $this->userId,
                'added_on'  => date('Y-m-d'),
            ]);
        }
    }
}
