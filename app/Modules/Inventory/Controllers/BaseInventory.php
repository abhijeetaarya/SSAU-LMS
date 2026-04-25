<?php

namespace Modules\Inventory\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Inventory\Config\InventoryPermissions;

/**
 * Base controller for all Inventory module controllers.
 *
 * Table conventions (new):
 *   tbl_stock_orders, tbl_stock_order_items, tbl_stock_assignments,
 *   tbl_stock_returns, tbl_stock_payments, tbl_stock_order_files,
 *   tbl_stock_activity_log, tbl_stock_packing_slips, tbl_stock_packing_slip_files,
 *   tbl_warehouses, tbl_warehouse_locations, tbl_stock_adjustments,
 *   tbl_stock_transfers, tbl_stock_ledger, tbl_stock_serial_numbers
 *
 * Read-only (already exist in Master module):
 *   tbl_product, tbl_product_brand, tbl_product_size, tbl_product_model,
 *   tbl_suppliers, product_detail (VIEW), lead_product_detail (VIEW)
 */
abstract class BaseInventory extends BaseController
{
    protected int    $userId;
    protected int    $userGroupId;
    // $userGroup inherited from BaseController (untyped)
    protected string $userName;
    protected string $userEmail;
    protected string $userPhone;
    protected ?int   $vendorId;
    // $db inherited from BaseController (untyped)

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $user = auth()->user();
        $ctx  = $this->ctx();

        $this->userId      = $ctx['user_id'];
        $this->userGroupId = $ctx['user_group_id'];
        $this->userGroup   = $ctx['group_name'];
        $this->userName    = $user->username ?? '';
        $this->userEmail   = $user->email ?? '';
        $this->userPhone   = $user->phone ?? '';
        $this->vendorId    = $ctx['vendor_id'];
        $this->db          = db_connect();

        // Ensure phptojs is available (parent only sets it inside auth check)
        if ($this->phptojs === null) {
            $this->phptojs = new \App\Libraries\PHPtoJS();
        }

        // Shared view data
        $this->data['userId']      = $this->userId;
        $this->data['userGroup']   = $this->userGroup;
        $this->data['userGroupId'] = $this->userGroupId;

        // Default active page for inventory sidebar (override in controller methods)
        $this->data['invActivePage'] = '';
    }

    // ── Permission Helpers ───────────────────────────────

    protected function userCan(string $permission): bool
    {
        return auth()->user()->can($permission);
    }

    protected function requirePermission(string $permission): ?ResponseInterface
    {
        if (! $this->userCan($permission)) {
            if ($this->request->isAJAX()) {
                return $this->jsonError('You do not have permission to perform this action.');
            }
            session()->setFlashdata('no_access_message', 'Access denied.');
            return redirect()->route('no-access');
        }
        return null;
    }

    // ── JSON Response Helpers ────────────────────────────

    protected function jsonSuccess(string $msg, array $extra = []): ResponseInterface
    {
        return $this->jsonResponse(array_merge([
            'error' => 'No',
            'msg'   => $msg,
        ], $extra));
    }

    protected function jsonError(string $msg, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->jsonResponse([
            'error'  => 'Yes',
            'msg'    => $msg,
            'errors' => $errors,
        ], $status);
    }

    // ── Shared Stock Logic ───────────────────────────────

    /**
     * Update remaining quantity for a stock order item.
     * Consolidated single source of truth — replaces 3 inconsistent CI3 methods.
     * Properly accounts for returns (CI3 Return_stock version did NOT).
     */
    protected function updateRemaining(int $orderItemId): void
    {
        $db = $this->db;

        $assigned = (int) ($db->table('tbl_stock_assignments')
            ->selectSum('assigned', 'total')
            ->where('order_item_id', $orderItemId)
            ->get()->getRow()->total ?? 0);

        $returned = (int) ($db->table('tbl_stock_returns')
            ->selectSum('quantity', 'total')
            ->where('order_item_id', $orderItemId)
            ->get()->getRow()->total ?? 0);

        $quantity = (int) ($db->table('tbl_stock_order_items')
            ->select('quantity')
            ->where('id', $orderItemId)
            ->get()->getRow()->quantity ?? 0);

        $remaining = $quantity - ($assigned - $returned);

        $db->table('tbl_stock_order_items')
            ->where('id', $orderItemId)
            ->update([
                'remaining' => max(0, $remaining),
                'status'    => ($remaining <= 0 ? 'Completed' : 'In progress'),
            ]);
    }

    /**
     * Recalculate and persist payment_status for a stock order.
     */
    protected function recalculatePaymentStatus(int $orderId): void
    {
        $db    = $this->db;
        $order = $db->table('tbl_stock_orders')->where('id', $orderId)->get()->getRow();

        if (! $order) {
            return;
        }

        $paidAmount = (float) ($db->table('tbl_stock_payments')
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

        $db->table('tbl_stock_orders')
            ->where('id', $orderId)
            ->update([
                'paid_amount'    => $paidAmount,
                'payment_status' => $status,
            ]);
    }

    // ── Audit Log ────────────────────────────────────────

    protected function auditLog(string $action, string $entityType, int $entityId, array $extra = []): void
    {
        $this->db->table('tbl_stock_activity_log')->insert([
            'action'        => $action,
            'entity_type'   => $entityType,
            'entity_id'     => $entityId,
            'lead_id'       => $extra['lead_id'] ?? null,
            'order_item_id' => $extra['order_item_id'] ?? null,
            'quantity'       => $extra['quantity'] ?? null,
            'metadata'       => isset($extra['metadata']) ? json_encode($extra['metadata']) : null,
            'performed_by'   => $this->userId,
            'performed_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Product Hierarchy (Cached) ───────────────────────

    /**
     * Load product→brand→size→model hierarchy from DB (cached 5 min).
     * Reads from existing Master module tables:
     *   tbl_product, product_detail (VIEW)
     */
    protected function loadProductHierarchy(): array
    {
        $cache = \Config\Services::cache();
        $key   = 'inventory_product_hierarchy';

        $products = $cache->get($key);
        if ($products !== null) {
            return $products;
        }

        $products = [];
        $db       = $this->db;

        $types = $db->table('tbl_product')
            ->where('status', 1)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        foreach ($types as $type) {
            $pid = (int) $type['id'];
            $products[$pid] = [
                'name'  => $type['name'],
                'brand' => [],
            ];

            $brands = $db->table('product_detail')
                ->select('pbid, brand')
                ->where('pid', $pid)
                ->groupBy(['pbid', 'brand'])
                ->orderBy('brand', 'ASC')
                ->get()->getResultArray();

            foreach ($brands as $b) {
                $bid = (int) $b['pbid'];
                $products[$pid]['brand'][$bid] = [
                    'name' => $b['brand'],
                    'size' => [],
                ];

                $sizes = $db->table('product_detail')
                    ->select('psid, size')
                    ->where('pid', $pid)
                    ->where('pbid', $bid)
                    ->groupBy(['psid', 'size'])
                    ->orderBy('size', 'ASC')
                    ->get()->getResultArray();

                foreach ($sizes as $s) {
                    $sid = (int) $s['psid'];
                    $products[$pid]['brand'][$bid]['size'][$sid] = [
                        'name'  => $s['size'],
                        'model' => [],
                    ];

                    $models = $db->table('product_detail')
                        ->select('pmid, model')
                        ->where('pid', $pid)
                        ->where('pbid', $bid)
                        ->where('psid', $sid)
                        ->groupBy(['pmid', 'model'])
                        ->orderBy('model', 'ASC')
                        ->get()->getResultArray();

                    foreach ($models as $m) {
                        $mid = (int) $m['pmid'];
                        $products[$pid]['brand'][$bid]['size'][$sid]['model'][$mid] = [
                            'name' => $m['model'],
                        ];
                    }
                }
            }
        }

        $cache->save($key, $products, 300); // 5 min TTL
        return $products;
    }

    protected function invalidateProductCache(): void
    {
        \Config\Services::cache()->delete('inventory_product_hierarchy');
        \Config\Services::cache()->delete('inventory_product_hierarchy_flat');
    }

    /**
     * Return the product hierarchy as a flat JS-friendly array.
     *
     * Output format:
     * [
     *   { id: 1, name: 'Panel', brands: [
     *       { id: 5, name: 'Trina', sizes: [
     *           { id: 8, name: '6.6kW', models: [
     *               { id: 12, name: 'TSM-DE09R.08' }
     *           ]}
     *       ]}
     *   ]}
     * ]
     */
    protected function loadProductHierarchyFlat(): array
    {
        $cache = \Config\Services::cache();
        $key   = 'inventory_product_hierarchy_flat';

        $flat = $cache->get($key);
        if ($flat !== null) {
            return $flat;
        }

        $hierarchy = $this->loadProductHierarchy();
        $flat = [];

        foreach ($hierarchy as $pid => $product) {
            $brands = [];
            foreach (($product['brand'] ?? []) as $bid => $brand) {
                $sizes = [];
                foreach (($brand['size'] ?? []) as $sid => $size) {
                    $models = [];
                    foreach (($size['model'] ?? []) as $mid => $model) {
                        $models[] = ['id' => $mid, 'name' => $model['name']];
                    }
                    $sizes[] = ['id' => $sid, 'name' => $size['name'], 'models' => $models];
                }
                $brands[] = ['id' => $bid, 'name' => $brand['name'], 'sizes' => $sizes];
            }
            $flat[] = ['id' => $pid, 'name' => $product['name'], 'brands' => $brands];
        }

        $cache->save($key, $flat, 300);
        return $flat;
    }

    /**
     * Load active suppliers from existing tbl_suppliers table.
     */
    protected function loadSuppliers(): array
    {
        return $this->db->table('tbl_suppliers')
            ->select('id, name')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Load active warehouses.
     */
    protected function loadWarehouses(): array
    {
        return $this->db->table('tbl_warehouses')
            ->select('id, name, code, is_default')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get default warehouse ID.
     */
    protected function getDefaultWarehouseId(): ?int
    {
        $row = $this->db->table('tbl_warehouses')
            ->select('id')
            ->where('is_default', 1)
            ->where('status', 1)
            ->get()->getRow();

        return $row ? (int) $row->id : null;
    }

    /**
     * Get product variant description string from product_detail VIEW.
     */
    protected function getVariantDescription(int $pid, int $bid, int $sid, int $mid): string
    {
        $row = $this->db->table('product_detail pd')
            ->select('p.name as product, pd.brand, pd.size, pd.model')
            ->join('tbl_product p', 'p.id = pd.pid')
            ->where('pd.pid', $pid)
            ->where('pd.pbid', $bid)
            ->where('pd.psid', $sid)
            ->where('pd.pmid', $mid)
            ->get()->getRow();

        if (! $row) {
            return 'Unknown product';
        }

        return "{$row->product} - {$row->brand} {$row->size} {$row->model}";
    }
}
