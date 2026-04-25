<?php

namespace Modules\Inventory\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Inventory\Config\InventoryPermissions;

abstract class BaseInventory extends BaseController
{
    protected int    $userId;
    protected int    $userGroupId;
    protected string $userName;
    protected string $userEmail;
    protected string $userPhone;
    protected ?int   $vendorId;

    /** @var array Products hierarchy cache [pid => ['name'=>..., 'brand'=>[...]]] */
    protected array $products = [];

    /** @var array Suppliers list */
    protected array $suppliers = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $user  = auth()->user();
        $ctx   = $this->ctx();

        $this->userId      = $ctx['user_id'];
        $this->userGroupId = $ctx['user_group_id'];
        $this->userGroup   = $ctx['group_name'];
        $this->userName    = $user->username ?? '';
        $this->userEmail   = $user->email ?? '';
        $this->userPhone   = $user->phone ?? '';
        $this->vendorId    = $ctx['vendor_id'];

        // Load shared data into views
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
     * Update remaining quantity for a stock order product.
     * Fixes CI3 bug: now properly accounts for returns.
     * Consolidated from 3 controllers into one method.
     */
    protected function updateRemaining(int $orderProductId): void
    {
        $db = $this->db;

        $assigned = (int) ($db->table('inv_stock_assigned')
            ->selectSum('assigned', 'total')
            ->where('order_product_id', $orderProductId)
            ->get()->getRow()->total ?? 0);

        $returned = (int) ($db->table('inv_stock_returns')
            ->selectSum('quantity', 'total')
            ->where('order_product_id', $orderProductId)
            ->get()->getRow()->total ?? 0);

        $quantity = (int) ($db->table('inv_stock_order_products')
            ->select('quantity')
            ->where('id', $orderProductId)
            ->get()->getRow()->quantity ?? 0);

        $remaining = $quantity - ($assigned - $returned);

        $db->table('inv_stock_order_products')
            ->where('id', $orderProductId)
            ->update([
                'remaining' => max(0, $remaining),
                'status'    => ($remaining <= 0 ? 'Completed' : 'In progress'),
            ]);
    }

    /**
     * Recalculate and persist payment_status for an invoice.
     * Fixes CI3 bug #13: now called after every add/delete payment.
     */
    protected function recalculatePaymentStatus(int $orderId): void
    {
        $db    = $this->db;
        $order = $db->table('inv_stock_orders')->where('id', $orderId)->get()->getRow();

        if (! $order) {
            return;
        }

        $paidAmount = (float) ($db->table('inv_stock_payments')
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

        $db->table('inv_stock_orders')
            ->where('id', $orderId)
            ->update([
                'paid_amount'    => $paidAmount,
                'payment_status' => $status,
            ]);
    }

    // ── Audit Log ─────────────────────────────────────���──

    protected function auditLog(string $action, string $entityType, int $entityId, array $extra = []): void
    {
        $this->db->table('inv_stock_audit_log')->insert([
            'action'           => $action,
            'entity_type'      => $entityType,
            'entity_id'        => $entityId,
            'lead_id'          => $extra['lead_id'] ?? null,
            'order_product_id' => $extra['order_product_id'] ?? null,
            'quantity'         => $extra['quantity'] ?? null,
            'metadata'         => isset($extra['metadata']) ? json_encode($extra['metadata']) : null,
            'performed_by'     => $this->userId,
            'performed_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Product Hierarchy ────────────────────────────────

    /**
     * Load products hierarchy from DB (cached 5 min).
     * Returns nested array: [pid => [name, brand => [id => [name, size => ...]]]]
     */
    protected function loadProductHierarchy(): array
    {
        $cache = \Config\Services::cache();
        $key   = 'inventory_product_hierarchy';

        $products = $cache->get($key);
        if ($products !== null) {
            return $products;
        }

        $products  = [];
        $db        = $this->db;

        // Load product types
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

            // Load brands (product_detail VIEW uses pbid/psid/pmid)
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

                // Load sizes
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

                    // Load models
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

    /**
     * Invalidate product hierarchy cache after stock changes.
     */
    protected function invalidateProductCache(): void
    {
        \Config\Services::cache()->delete('inventory_product_hierarchy');
    }

    /**
     * Load active suppliers list.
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
     * Get product variant description string.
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
