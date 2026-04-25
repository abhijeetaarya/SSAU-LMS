<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\InvoiceModel;
use Modules\Inventory\Models\StockOrderProductModel;
use Modules\Inventory\Models\InvoiceFileModel;
use Modules\Inventory\Models\PaymentModel;
use Modules\Inventory\Config\InventoryPermissions;
use App\Services\S3Service;

class InvoiceController extends BaseInventory
{
    public array $aclMap = [
        'index'           => 'inventory.invoice.view',
        'list'            => 'inventory.invoice.view',
        'create'          => 'inventory.invoice.create',
        'store'           => 'inventory.invoice.create',
        'edit'            => 'inventory.invoice.edit',
        'update'          => 'inventory.invoice.edit',
        'destroy'         => 'inventory.invoice.delete',
        'destroyProduct'  => 'inventory.invoice.edit',
        'destroyFile'     => 'inventory.invoice.edit',
        'payment'         => 'inventory.invoice.payment',
        'storePayment'    => 'inventory.invoice.payment',
        'destroyPayment'  => 'inventory.invoice.payment',
        'productDetail'   => 'inventory.invoice.view',
        'createIndividual'=> 'inventory.invoice.individual',
        'storeIndividual' => 'inventory.invoice.individual',
        'supplierBalance' => 'inventory.invoice.view',
        'invoiceSummary'  => 'inventory.invoice.view',
    ];

    protected InvoiceModel          $invoiceModel;
    protected StockOrderProductModel $sopModel;
    protected InvoiceFileModel      $fileModel;
    protected PaymentModel          $paymentModel;

    public function __construct()
    {
        $this->invoiceModel = model(InvoiceModel::class);
        $this->sopModel     = model(StockOrderProductModel::class);
        $this->fileModel    = model(InvoiceFileModel::class);
        $this->paymentModel = model(PaymentModel::class);
    }

    // ── List ───────────────────────────────────��─────────

    public function index()
    {
        $this->data['title']         = 'Inventory';
        $this->data['sub_title']     = 'Supplier Invoices';
        $this->data['invActivePage'] = 'invoices';
        $this->data['products']      = $this->loadProductHierarchy();
        $this->data['suppliers']     = $this->loadSuppliers();

        $this->data['canCreate']  = $this->userCan(InventoryPermissions::INVOICE_CREATE);
        $this->data['canEdit']    = $this->userCan(InventoryPermissions::INVOICE_EDIT);
        $this->data['canDelete']  = $this->userCan(InventoryPermissions::INVOICE_DELETE);
        $this->data['canPayment'] = $this->userCan(InventoryPermissions::INVOICE_PAYMENT);

        return view('\Modules\Inventory\Views\invoice\index', $this->data);
    }

    /**
     * DataTables server-side AJAX.
     */
    public function list()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $params = $this->request->getPost();
        $result = $this->invoiceModel->getInvoiceListForDataTable($params);

        // Add summary data
        $result['summary'] = $this->invoiceModel->getInvoiceSummary($params);

        return $this->jsonResponse($result);
    }

    /**
     * Invoice summary AJAX.
     */
    public function invoiceSummary()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $params  = $this->request->getPost();
        $summary = $this->invoiceModel->getInvoiceSummary($params);

        return $this->jsonResponse(['error' => 'No', 'summary' => $summary]);
    }

    // ── Create / Store ───────────────────────────────────

    public function create()
    {
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_CREATE)) return $deny;

        $this->data['title']         = 'Add Stock Invoice';
        $this->data['invActivePage'] = 'invoice_create';
        $this->data['action']        = 'Add';
        $this->data['invoice']       = null;
        $this->data['products']  = $this->loadProductHierarchy();
        $this->data['suppliers'] = $this->loadSuppliers();

        return view('\Modules\Inventory\Views\invoice\form', $this->data);
    }

    public function store()
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_CREATE)) return $deny;

        $post = $this->request->getPost();

        // Validate header
        $rules = [
            'supplier_id'    => 'required|integer',
            'invoice_no'     => 'required|max_length[100]',
            'invoice_date'   => 'required|valid_date',
            'stock_in_date'  => 'required|valid_date',
            'invoice_amount' => 'required|decimal',
            'total_amount'   => 'required|decimal',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonError('Validation failed.', $this->validator->getErrors());
        }

        // Check duplicate invoice
        if ($this->invoiceModel->isDuplicate((int) $post['supplier_id'], $post['invoice_no'])) {
            return $this->jsonError('Duplicate invoice. This supplier already has invoice #' . esc($post['invoice_no']));
        }

        // Parse products
        $products = $this->parseProductRows($post);
        if (empty($products)) {
            return $this->jsonError('At least one product is required.');
        }

        // Check duplicate product variants
        $productKeys = array_map(fn($p) => "{$p['product_id']}-{$p['brand_id']}-{$p['size_id']}-{$p['model_id']}", $products);
        if (count($productKeys) !== count(array_unique($productKeys))) {
            return $this->jsonError('Duplicate product detected. Each product variant must be unique.');
        }

        // Transaction (fixes CI3 bug #14)
        $db = $this->db;
        $db->transStart();

        $orderId = $this->invoiceModel->insert([
            'supplier_id'    => (int) $post['supplier_id'],
            'invoice_no'     => $post['invoice_no'],
            'invoice_date'   => $post['invoice_date'],
            'stock_in_date'  => $post['stock_in_date'],
            'invoice_amount' => (float) $post['invoice_amount'],
            'gst_amount'     => (float) ($post['gst_amount'] ?? 0),
            'total_amount'   => (float) $post['total_amount'],
            'remarks'        => $post['remarks'] ?? '',
            'added_by'       => $this->userId,
            'added_on'       => date('Y-m-d H:i:s'),
        ]);

        foreach ($products as $p) {
            $this->sopModel->insert([
                'order_id'    => $orderId,
                'product_id'  => (int) $p['product_id'],
                'brand_id'    => (int) $p['brand_id'],
                'size_id'     => (int) $p['size_id'],
                'model_id'    => (int) $p['model_id'],
                'quantity'    => (int) $p['quantity'],
                'unit_price'  => (float) $p['unit_price'],
                'gst_applied' => (int) ($p['gst_applied'] ?? 0),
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

        // Invalidate product cache
        $this->invalidateProductCache();

        // Audit log
        $this->auditLog('create', 'invoice', $orderId, [
            'metadata' => ['invoice_no' => $post['invoice_no'], 'total' => $post['total_amount']],
        ]);

        return $this->jsonSuccess('Invoice added successfully.', ['id' => $orderId]);
    }

    // ── Edit / Update ────────────────────────────────────

    public function edit(int $id)
    {
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_EDIT)) return $deny;

        $invoice = $this->invoiceModel->getInvoiceWithProducts($id);
        if (! $invoice) {
            return redirect()->to(site_url('inventory/invoice'))->with('error', 'Invoice not found.');
        }

        $this->data['title']         = 'Edit Stock Invoice';
        $this->data['invActivePage'] = 'invoices';
        $this->data['action']        = 'Edit';
        $this->data['invoice']       = $invoice;
        $this->data['products']  = $this->loadProductHierarchy();
        $this->data['suppliers'] = $this->loadSuppliers();

        return view('\Modules\Inventory\Views\invoice\form', $this->data);
    }

    public function update(int $id)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_EDIT)) return $deny;

        $post = $this->request->getPost();

        $rules = [
            'supplier_id'    => 'required|integer',
            'invoice_no'     => 'required|max_length[100]',
            'invoice_date'   => 'required|valid_date',
            'stock_in_date'  => 'required|valid_date',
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
            'invoice_no'     => $post['invoice_no'],
            'invoice_date'   => $post['invoice_date'],
            'stock_in_date'  => $post['stock_in_date'],
            'invoice_amount' => (float) $post['invoice_amount'],
            'gst_amount'     => (float) ($post['gst_amount'] ?? 0),
            'total_amount'   => (float) $post['total_amount'],
            'remarks'        => $post['remarks'] ?? '',
            'updated_by'     => $this->userId,
            'updated_on'     => date('Y-m-d H:i:s'),
        ]);

        // Update or insert product rows
        foreach ($products as $p) {
            $sopId = ! empty($p['sop_id']) ? (int) $p['sop_id'] : 0;

            if ($sopId > 0) {
                // Existing row - update
                $existing = $this->sopModel->find($sopId);
                if ($existing) {
                    // Calculate remaining accounting for already-assigned stock
                    $assigned = (int) ($db->table('inv_stock_assigned')
                        ->selectSum('assigned', 'total')
                        ->where('order_product_id', $sopId)
                        ->get()->getRow()->total ?? 0);

                    $returned = (int) ($db->table('inv_stock_returns')
                        ->selectSum('quantity', 'total')
                        ->where('order_product_id', $sopId)
                        ->get()->getRow()->total ?? 0);

                    $newRemaining = (int) $p['quantity'] - ($assigned - $returned);

                    $this->sopModel->update($sopId, [
                        'product_id'  => (int) $p['product_id'],
                        'brand_id'    => (int) $p['brand_id'],
                        'size_id'     => (int) $p['size_id'],
                        'model_id'    => (int) $p['model_id'],
                        'quantity'    => (int) $p['quantity'],
                        'unit_price'  => (float) $p['unit_price'],
                        'gst_applied' => (int) ($p['gst_applied'] ?? 0),
                        'price'       => (float) $p['price'],
                        'remaining'   => max(0, $newRemaining),
                        'status'      => $newRemaining <= 0 ? 'Completed' : 'In progress',
                    ]);
                }
            } else {
                // New row
                $this->sopModel->insert([
                    'order_id'    => $id,
                    'product_id'  => (int) $p['product_id'],
                    'brand_id'    => (int) $p['brand_id'],
                    'size_id'     => (int) $p['size_id'],
                    'model_id'    => (int) $p['model_id'],
                    'quantity'    => (int) $p['quantity'],
                    'unit_price'  => (float) $p['unit_price'],
                    'gst_applied' => (int) ($p['gst_applied'] ?? 0),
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
        $this->invalidateProductCache();
        $this->auditLog('update', 'invoice', $id);

        return $this->jsonSuccess('Invoice updated successfully.');
    }

    // ── Delete ───────────────────────────────────────────

    public function destroy(int $id)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_DELETE)) return $deny;

        if ($this->invoiceModel->hasAssignedStock($id)) {
            return $this->jsonError('Cannot delete invoice with assigned stock.');
        }

        $db = $this->db;
        $db->transStart();

        // Delete files from S3
        $files = $this->fileModel->getByOrderId($id);
        if (! empty($files)) {
            $s3 = new S3Service();
            foreach ($files as $file) {
                if (! empty($file['filepath'])) {
                    $s3->delete($file['filepath']);
                }
            }
        }

        // Cascade deletes via FK, but explicit for clarity
        $db->table('inv_stock_order_files')->where('order_id', $id)->delete();
        $db->table('inv_stock_payments')->where('order_id', $id)->delete();
        $db->table('inv_stock_order_products')->where('order_id', $id)->delete();
        $this->invoiceModel->delete($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to delete invoice.');
        }

        $this->invalidateProductCache();
        $this->auditLog('delete', 'invoice', $id);

        return $this->jsonSuccess('Invoice deleted successfully.');
    }

    public function destroyProduct(int $sopId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_EDIT)) return $deny;

        $sop = $this->sopModel->find($sopId);
        if (! $sop) {
            return $this->jsonError('Product row not found.');
        }

        if ($this->sopModel->hasAssignments($sopId)) {
            return $this->jsonError('Cannot delete product row with existing assignments.');
        }

        $this->sopModel->delete($sopId);

        // Recalculate invoice amount
        $orderId = (int) $sop['order_id'];
        $newAmount = (float) ($this->db->table('inv_stock_order_products')
            ->selectSum('price', 'total')
            ->where('order_id', $orderId)
            ->get()->getRow()->total ?? 0);

        $gstAmount = (float) ($this->db->table('inv_stock_order_products')
            ->select('SUM(CASE WHEN gst_applied = 1 THEN quantity * unit_price * 0.10 ELSE 0 END) AS total')
            ->where('order_id', $orderId)
            ->get()->getRow()->total ?? 0);

        $this->invoiceModel->update($orderId, [
            'invoice_amount' => $newAmount,
            'gst_amount'     => $gstAmount,
            'total_amount'   => $newAmount + $gstAmount,
            'updated_by'     => $this->userId,
            'updated_on'     => date('Y-m-d H:i:s'),
        ]);

        $this->invalidateProductCache();

        return $this->jsonSuccess('Product row deleted.');
    }

    public function destroyFile(int $fileId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_EDIT)) return $deny;

        $file = $this->fileModel->find($fileId);
        if (! $file) {
            return $this->jsonError('File not found.');
        }

        // Delete from S3
        if (! empty($file['filepath'])) {
            $s3 = new S3Service();
            $s3->delete($file['filepath']);
        }

        $this->fileModel->delete($fileId);

        return $this->jsonSuccess('File deleted.');
    }

    // ── Payment ──────────────────────────────────────────

    public function payment(int $id)
    {
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_PAYMENT)) return $deny;

        $invoice = $this->invoiceModel->getInvoiceWithProducts($id);
        if (! $invoice) {
            if ($this->request->isAJAX()) {
                return $this->response->setBody('<div class="text-center text-danger py-4">Invoice not found.</div>');
            }
            return redirect()->to(site_url('inventory/invoice'))->with('error', 'Invoice not found.');
        }

        // AJAX request → return offcanvas partial (no layout)
        if ($this->request->isAJAX()) {
            return $this->response->setBody(
                view('\Modules\Inventory\Views\invoice\payment_offcanvas', ['invoice' => $invoice])
            );
        }

        // Direct URL → full page view
        $this->data['title']         = 'Invoice Payment';
        $this->data['invActivePage'] = 'invoices';
        $this->data['invoice']       = $invoice;

        return view('\Modules\Inventory\Views\invoice\payment', $this->data);
    }

    public function storePayment(int $orderId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_PAYMENT)) return $deny;

        $rules = [
            'paid_amount'    => 'required|decimal|greater_than[0]',
            'payment_date'   => 'required|valid_date',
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
            'next_payment_date' => ! empty($post['next_payment_date']) ? $post['next_payment_date'] : null,
            'added_by'          => $this->userId,
            'added_on'          => date('Y-m-d H:i:s'),
        ]);

        // Recalculate payment status (fixes CI3 bug #13)
        $this->recalculatePaymentStatus($orderId);

        $this->auditLog('payment_add', 'invoice', $orderId, [
            'metadata' => ['amount' => $post['paid_amount'], 'method' => $post['payment_method']],
        ]);

        return $this->jsonSuccess('Payment recorded.');
    }

    public function destroyPayment(int $orderId, int $paymentId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_PAYMENT)) return $deny;

        $payment = $this->paymentModel->find($paymentId);
        if (! $payment || (int) $payment['order_id'] !== $orderId) {
            return $this->jsonError('Payment not found.');
        }

        $this->paymentModel->delete($paymentId);

        // Recalculate (fixes CI3 bug #13: status now properly recalculated on delete)
        $this->recalculatePaymentStatus($orderId);

        $this->auditLog('payment_delete', 'invoice', $orderId, [
            'metadata' => ['payment_id' => $paymentId],
        ]);

        return $this->jsonSuccess('Payment deleted.');
    }

    // ── Product Detail (AJAX) ────────────────────────────

    public function productDetail(int $orderId)
    {
        $products = $this->sopModel->getByOrderId($orderId);

        // Always render HTML partial for DataTable child rows
        return view('\Modules\Inventory\Views\partial\invoice_product_detail', [
            'products' => $products,
        ]);
    }

    // ── Individual Invoice ───────────────────────────────

    public function createIndividual()
    {
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_INDIVIDUAL)) return $deny;

        $this->data['title']         = 'Add Individual Stock Invoice';
        $this->data['invActivePage'] = 'invoice_create';
        $this->data['products']      = $this->loadProductHierarchy();
        $this->data['suppliers']     = $this->loadSuppliers();

        return view('\Modules\Inventory\Views\invoice\individual_form', $this->data);
    }

    public function storeIndividual()
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::INVOICE_INDIVIDUAL)) return $deny;

        $post = $this->request->getPost();

        $rules = [
            'supplier_id'  => 'required|integer',
            'invoice_no'   => 'required|max_length[100]',
            'invoice_date' => 'required|valid_date',
            'stock_in_date'=> 'required|valid_date',
            'lead_id'      => 'required|integer',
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

        // Create invoice marked as individual
        $orderId = $this->invoiceModel->insert([
            'supplier_id'    => (int) $post['supplier_id'],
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
            'added_on'       => date('Y-m-d H:i:s'),
        ]);

        $leadId = (int) $post['lead_id'];

        foreach ($products as $p) {
            $sopId = $this->sopModel->insert([
                'order_id'    => $orderId,
                'product_id'  => (int) $p['product_id'],
                'brand_id'    => (int) $p['brand_id'],
                'size_id'     => (int) $p['size_id'],
                'model_id'    => (int) $p['model_id'],
                'quantity'    => (int) $p['quantity'],
                'unit_price'  => (float) $p['unit_price'],
                'gst_applied' => (int) ($p['gst_applied'] ?? 0),
                'price'       => (float) $p['price'],
                'remaining'   => 0,
                'status'      => 'Completed',
            ]);

            // Immediately assign to customer
            $db->table('inv_stock_assigned')->insert([
                'order_product_id' => $sopId,
                'lead_id'          => $leadId,
                'product_id'       => (int) $p['product_id'],
                'brand_id'         => (int) $p['brand_id'],
                'size_id'          => (int) $p['size_id'],
                'model_id'         => (int) $p['model_id'],
                'assigned'         => (int) $p['quantity'],
                'assigned_date'    => date('Y-m-d'),
                'assigned_by'      => $this->userId,
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to save individual invoice.');
        }

        $this->handleFileUploads($orderId);
        $this->invalidateProductCache();
        $this->auditLog('create_individual', 'invoice', $orderId, ['lead_id' => $leadId]);

        return $this->jsonSuccess('Individual invoice created and stock assigned.');
    }

    // ── Supplier Balance ─────────────────────────────────

    public function supplierBalance(int $supplierId)
    {
        $balance = $this->invoiceModel->getSupplierBalance($supplierId);

        return $this->jsonResponse(['error' => 'No', 'balance' => $balance]);
    }

    // ── Private Helpers ──────────────────────────────────

    private function parseProductRows(array $post): array
    {
        $products = [];
        $i = 1;

        while (isset($post["product_id_{$i}"])) {
            $pid  = (int) ($post["product_id_{$i}"] ?? 0);
            $bid  = (int) ($post["brand_id_{$i}"] ?? 0);
            $sid  = (int) ($post["size_id_{$i}"] ?? 0);
            $mid  = (int) ($post["model_id_{$i}"] ?? 0);
            $qty  = (int) ($post["quantity_{$i}"] ?? 0);
            $price = (float) ($post["unit_price_{$i}"] ?? 0);
            $gst  = (int) ($post["gst_applied_{$i}"] ?? 0);

            if ($pid > 0 && $bid > 0 && $sid > 0 && $mid > 0 && $qty > 0 && $price > 0) {
                $lineTotal = $qty * $price;
                $products[] = [
                    'sop_id'      => $post["sop_id_{$i}"] ?? 0,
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
            $i++;
        }

        return $products;
    }

    private function handleFileUploads(int $orderId): void
    {
        $files = $this->request->getFileMultiple('files');
        if (empty($files) || ! $files[0]->isValid()) {
            return;
        }

        $s3 = new S3Service();

        foreach ($files as $file) {
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }

            // Safe filename (fixes CI3 bug #11)
            $ext      = $file->getClientExtension();
            $safeName = uniqid('inv_') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $s3Key    = "inventory/invoices/{$orderId}/{$safeName}";

            // Move to temp location then upload
            $tempPath = $file->getTempName();

            $result = $s3->upload_file_aws_s3([
                'file'   => $tempPath,
                's3_key' => $s3Key,
            ]);

            if (($result['error'] ?? 'Yes') === 'No') {
                $this->fileModel->insert([
                    'order_id' => $orderId,
                    'filename' => $safeName,
                    'filepath' => $s3Key,
                    'fileurl'  => $result['file_url'] ?? '',
                    'added_by' => $this->userId,
                    'added_on' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
