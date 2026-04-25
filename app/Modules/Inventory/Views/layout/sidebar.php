<?php
/**
 * Inventory Module — Redesigned Sidebar
 * Collapsible groups, cleaner hierarchy, fully responsive.
 * Variable $invActivePage is set by the controller to highlight the active link.
 */
?>
<link rel="stylesheet" href="<?= base_url('public/assets/css/inventory/inventory.css') ?>" />
<?php
$user       = auth()->user();
$activePage = $invActivePage ?? '';

$isActive = function (string|array $pages) use ($activePage): string {
    foreach ((array) $pages as $p) {
        if ($activePage === $p) return 'active';
    }
    return '';
};

// Determine which group should be open based on active page
$stockPages      = ['available_stock', 'stock_to_order', 'invoices', 'invoice_create'];
$allocationPages = ['allocated', 'assign_customer', 'assign_product', 'returns', 'mismatch'];
$warehousePages  = ['warehouses', 'adjustments', 'transfers', 'serial'];
$insightsPages   = ['reports', 'audit_log'];

$isGroupOpen = function (array $pages) use ($activePage): string {
    return in_array($activePage, $pages) ? 'open' : '';
};

$pic       = $user->profile_pic;
$avatarSrc = $pic ?: base_url('public/assets/img/avatars/3.png');
?>

<aside id="layout-menu" class="layout-menu menu-vertical menu">
    <div class="app-brand demo">
        <a href="<?= base_url('inventory') ?>" class="app-brand-link gap-xl-0 gap-2">
            <span class="app-brand-logo demo me-1">
                <i class="fas fa-boxes-stacked" style="font-size:1.3rem;color:#7367f0;"></i>
            </span>
            <span class="app-brand-text demo menu-text fw-semibold ms-2">Inventory</span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
            <i class="menu-toggle-icon d-xl-inline-block align-middle"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-1">

        <!-- Back to Main App -->
        <li class="menu-item">
            <a href="<?= base_url('dashboard') ?>" class="menu-link">
                <i class="menu-icon fas fa-arrow-left"></i>
                <div>Main Menu</div>
            </a>
        </li>

        <!-- Dashboard -->
        <li class="menu-item <?= $isActive('dashboard') ?>">
            <a href="<?= base_url('inventory') ?>" class="menu-link">
                <i class="menu-icon fas fa-chart-pie"></i>
                <div>Dashboard</div>
            </a>
        </li>

        <li class="menu-header small text-uppercase"><span class="menu-header-text">Manage</span></li>

        <!-- Stock Management -->
        <li class="menu-item <?= $isGroupOpen($stockPages) ?>">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon fas fa-cubes"></i>
                <div>Stock</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item <?= $isActive('available_stock') ?>">
                    <a href="<?= base_url('inventory/available-stock') ?>" class="menu-link"><div>Available Stock</div></a>
                </li>
                <li class="menu-item <?= $isActive('stock_to_order') ?>">
                    <a href="<?= base_url('inventory/stock-to-order') ?>" class="menu-link"><div>Stock to Order</div></a>
                </li>
                <?php if ($user->can('inventory.invoice.view')): ?>
                <li class="menu-item <?= $isActive(['invoices', 'invoice_create']) ?>">
                    <a href="<?= base_url('inventory/invoice') ?>" class="menu-link"><div>Supplier Invoices</div></a>
                </li>
                <?php endif; ?>
            </ul>
        </li>

        <!-- Allocation & Dispatch -->
        <?php if ($user->can('inventory.allocated.view')): ?>
        <li class="menu-item <?= $isGroupOpen($allocationPages) ?>">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon fas fa-share-from-square"></i>
                <div>Allocation</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item <?= $isActive('allocated') ?>">
                    <a href="<?= base_url('inventory/allocated') ?>" class="menu-link"><div>Allocated Stock</div></a>
                </li>
                <?php if ($user->can('inventory.assign.customer')): ?>
                <li class="menu-item <?= $isActive('assign_customer') ?>">
                    <a href="<?= base_url('inventory/assign/customer') ?>" class="menu-link"><div>Assign by Customer</div></a>
                </li>
                <?php endif; ?>
                <?php if ($user->can('inventory.assign.product')): ?>
                <li class="menu-item <?= $isActive('assign_product') ?>">
                    <a href="<?= base_url('inventory/assign/product') ?>" class="menu-link"><div>Assign by Product</div></a>
                </li>
                <?php endif; ?>
                <?php if ($user->can('inventory.return.view')): ?>
                <li class="menu-item <?= $isActive('returns') ?>">
                    <a href="<?= base_url('inventory/return') ?>" class="menu-link"><div>Returns</div></a>
                </li>
                <?php endif; ?>
                <?php if ($user->can('inventory.mismatch.view')): ?>
                <li class="menu-item <?= $isActive('mismatch') ?>">
                    <a href="<?= base_url('inventory/mismatch') ?>" class="menu-link"><div>Mismatch</div></a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <!-- Warehouse -->
        <?php if ($user->can('inventory.warehouse.view')): ?>
        <li class="menu-item <?= $isGroupOpen($warehousePages) ?>">
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon fas fa-warehouse"></i>
                <div>Warehouse</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item <?= $isActive('warehouses') ?>">
                    <a href="<?= base_url('inventory/warehouse') ?>" class="menu-link"><div>Locations</div></a>
                </li>
                <?php if ($user->can('inventory.adjustment.view')): ?>
                <li class="menu-item <?= $isActive('adjustments') ?>">
                    <a href="<?= base_url('inventory/adjustment') ?>" class="menu-link"><div>Adjustments</div></a>
                </li>
                <?php endif; ?>
                <?php if ($user->can('inventory.transfer.view')): ?>
                <li class="menu-item <?= $isActive('transfers') ?>">
                    <a href="<?= base_url('inventory/transfer') ?>" class="menu-link"><div>Transfers</div></a>
                </li>
                <?php endif; ?>
                <?php if ($user->can('inventory.serial.view')): ?>
                <li class="menu-item <?= $isActive('serial') ?>">
                    <a href="<?= base_url('inventory/serial') ?>" class="menu-link"><div>Serial Numbers</div></a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <li class="menu-header small text-uppercase"><span class="menu-header-text">Insights</span></li>

        <?php if ($user->can('inventory.report.view')): ?>
        <li class="menu-item <?= $isActive('reports') ?>">
            <a href="<?= base_url('inventory/report') ?>" class="menu-link">
                <i class="menu-icon fas fa-chart-bar"></i>
                <div>Reports</div>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($user->can('inventory.audit.view')): ?>
        <li class="menu-item <?= $isActive('audit_log') ?>">
            <a href="<?= base_url('inventory/audit-log') ?>" class="menu-link">
                <i class="menu-icon fas fa-clock-rotate-left"></i>
                <div>Audit Log</div>
            </a>
        </li>
        <?php endif; ?>

    </ul>

    <!-- Sidebar Footer -->
    <div class="mt-auto sidebar-bottom" style="border-top:1px solid rgba(0,0,0,.06);">
        <div class="sb-expanded px-3 py-2">
            <div class="d-flex align-items-center gap-2 mb-2">
                <img src="<?= esc($avatarSrc) ?>" class="rounded-circle flex-shrink-0" width="32" height="32" style="object-fit:cover" alt="">
                <div style="overflow:hidden;min-width:0">
                    <div style="font-size:.78rem;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($currentUser->alias_name ?? '') ?></div>
                    <div style="font-size:.66rem;color:#98a2b3"><?= esc(ucfirst($user->getGroups()[0] ?? '')) ?></div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('user-profile') ?>" class="sb-btn flex-grow-1 text-center text-decoration-none d-block"><i class="far fa-user me-1"></i>Profile</a>
                <a href="<?= base_url('auth/logout') ?>" class="sb-btn sb-btn-logout flex-grow-1 text-center text-decoration-none d-block"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
        <div class="sb-collapsed flex-column align-items-center gap-1 py-2">
            <a href="<?= base_url('user-profile') ?>" title="<?= esc($currentUser->alias_name ?? '') ?>">
                <img src="<?= esc($avatarSrc) ?>" class="rounded-circle" width="28" height="28" style="object-fit:cover;border:2px solid #e5e7eb" alt="">
            </a>
            <a href="<?= base_url('user-profile') ?>" class="sb-icon-btn" title="Profile"><i class="far fa-user"></i></a>
            <a href="<?= base_url('auth/logout') ?>" class="sb-icon-btn logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</aside>
<style>
/* Sidebar shared styles (same as main left_menu) */
.layout-menu .menu-icon { font-size: .95rem !important; opacity: .7; }
.layout-menu .menu-item.active > .menu-link .menu-icon { opacity: 1; }
.layout-menu:not(:hover) .sidebar-bottom .sb-expanded,
.layout-menu-collapsed .layout-menu:not(:hover) .sidebar-bottom .sb-expanded { display: none !important; }
.sidebar-bottom .sb-collapsed { display: none !important; }
.layout-menu:not(:hover) .sidebar-bottom .sb-collapsed,
.layout-menu-collapsed .layout-menu:not(:hover) .sidebar-bottom .sb-collapsed { display: flex !important; }
.layout-menu:hover .sidebar-bottom .sb-expanded { display: block !important; }
.layout-menu:hover .sidebar-bottom .sb-collapsed { display: none !important; }
html:not(.layout-menu-collapsed) .sidebar-bottom .sb-expanded { display: block !important; }
html:not(.layout-menu-collapsed) .sidebar-bottom .sb-collapsed { display: none !important; }
.sb-btn { font-size:.72rem; padding:5px 0; border-radius:6px; border:1px solid rgba(0,0,0,.1); background:transparent; color:#475467; transition:all .15s; }
.sb-btn:hover { background:rgba(0,0,0,.04); }
.sb-btn-logout { color:#d92d20; border-color:rgba(217,45,32,.2); }
.sb-btn-logout:hover { background:rgba(217,45,32,.06); color:#b42318; }
.sb-icon-btn { width:32px; height:32px; border-radius:8px; display:flex; align-items:center; justify-content:center; color:#667085; transition:all .15s; text-decoration:none; }
.sb-icon-btn:hover { background:rgba(0,0,0,.06); color:#101828; }
.sb-icon-btn.logout:hover { background:rgba(217,45,32,.08); color:#d92d20; }
</style>
