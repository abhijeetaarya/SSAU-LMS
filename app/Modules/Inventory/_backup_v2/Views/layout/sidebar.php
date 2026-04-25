<?php
/**
 * Inventory Module — Dedicated Sidebar (Sneat-compatible)
 *
 * Uses the same layout-menu / menu-item / menu-link structure as left_menu.php
 * so the Sneat admin template's JS, CSS, and collapse behaviour work identically.
 *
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

$pic       = $user->profile_pic;
$avatarSrc = $pic ?: base_url('public/assets/img/avatars/3.png');
?>

<style>
/* Lighter menu icons */
.layout-menu .menu-icon { font-size: .95rem !important; opacity: .7; }
.layout-menu .menu-item.active > .menu-link .menu-icon { opacity: 1; }

/* Sidebar bottom: expanded vs collapsed */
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

<!-- Menu -->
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
		<!-- Back to Main Menu -->
		<li class="menu-item">
			<a href="<?= base_url('dashboard') ?>" class="menu-link">
				<i class="menu-icon fas fa-arrow-left"></i>
				<div>Back to Main Menu</div>
			</a>
		</li>

		<li class="menu-header small text-uppercase">
			<span class="menu-header-text">Overview</span>
		</li>

		<li class="menu-item <?= $isActive('dashboard') ?>">
			<a href="<?= base_url('inventory') ?>" class="menu-link">
				<i class="menu-icon fas fa-chart-pie"></i>
				<div>Dashboard</div>
			</a>
		</li>

		<li class="menu-item <?= $isActive('available_stock') ?>">
			<a href="<?= base_url('inventory/available-stock') ?>" class="menu-link">
				<i class="menu-icon fas fa-cubes"></i>
				<div>Available Stock</div>
			</a>
		</li>

		<li class="menu-item <?= $isActive('stock_to_order') ?>">
			<a href="<?= base_url('inventory/stock-to-order') ?>" class="menu-link">
				<i class="menu-icon fas fa-cart-shopping"></i>
				<div>Stock to Order</div>
			</a>
		</li>

		<li class="menu-header small text-uppercase">
			<span class="menu-header-text">Operations</span>
		</li>

		<?php if ($user->can('inventory.invoice.view')): ?>
		<li class="menu-item <?= $isActive('invoices') ?>">
			<a href="<?= base_url('inventory/invoice') ?>" class="menu-link">
				<i class="menu-icon fas fa-file-invoice"></i>
				<div>Supplier Invoices</div>
			</a>
		</li>
		<?php endif; ?>

		<?php if ($user->can('inventory.allocated.view')): ?>
		<li class="menu-item <?= $isActive('allocated') ?>">
			<a href="<?= base_url('inventory/allocated') ?>" class="menu-link">
				<i class="menu-icon fas fa-share-from-square"></i>
				<div>Allocated Stock</div>
			</a>
		</li>
		<?php endif; ?>

		<?php if ($user->can('inventory.return.view')): ?>
		<li class="menu-item <?= $isActive('returns') ?>">
			<a href="<?= base_url('inventory/return') ?>" class="menu-link">
				<i class="menu-icon fas fa-rotate-left"></i>
				<div>Returns</div>
			</a>
		</li>
		<?php endif; ?>

		<?php if ($user->can('inventory.mismatch.view')): ?>
		<li class="menu-item <?= $isActive('mismatch') ?>">
			<a href="<?= base_url('inventory/mismatch') ?>" class="menu-link">
				<i class="menu-icon fas fa-triangle-exclamation"></i>
				<div>Mismatch</div>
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

		<li class="menu-header small text-uppercase">
			<span class="menu-header-text">Quick Actions</span>
		</li>

		<?php if ($user->can('inventory.invoice.create')): ?>
		<li class="menu-item <?= $isActive('invoice_create') ?>">
			<a href="<?= base_url('inventory/invoice/create') ?>" class="menu-link">
				<i class="menu-icon fas fa-plus-circle"></i>
				<div>Add Stock</div>
			</a>
		</li>
		<?php endif; ?>

		<?php if ($user->can('inventory.assign.customer')): ?>
		<li class="menu-item <?= $isActive('assign_customer') ?>">
			<a href="<?= base_url('inventory/assign/customer') ?>" class="menu-link">
				<i class="menu-icon fas fa-user-plus"></i>
				<div>Assign by Customer</div>
			</a>
		</li>
		<?php endif; ?>

		<?php if ($user->can('inventory.assign.product')): ?>
		<li class="menu-item <?= $isActive('assign_product') ?>">
			<a href="<?= base_url('inventory/assign/product') ?>" class="menu-link">
				<i class="menu-icon fas fa-boxes-packing"></i>
				<div>Assign by Product</div>
			</a>
		</li>
		<?php endif; ?>
	</ul>

	<!-- Bottom: User + Logout -->
	<div class="mt-auto sidebar-bottom" style="border-top:1px solid rgba(0,0,0,.06);">
		<!-- Expanded -->
		<div class="sb-expanded px-3 py-2">
			<div class="d-flex align-items-center gap-2 mb-2">
				<img src="<?= esc($avatarSrc) ?>" class="rounded-circle flex-shrink-0" width="32" height="32" style="object-fit:cover">
				<div style="overflow:hidden;min-width:0">
					<div style="font-size:.78rem;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($currentUser->alias_name ?? '') ?></div>
					<div style="font-size:.66rem;color:#98a2b3"><?= esc(ucfirst($user->getGroups()[0] ?? '')) ?></div>
				</div>
			</div>
			<div class="d-flex gap-2">
				<a href="<?= base_url('user-profile') ?>" class="sb-btn flex-grow-1 text-center text-decoration-none d-block">
					<i class="far fa-user me-1"></i> Profile
				</a>
				<a href="<?= base_url('auth/logout') ?>" class="sb-btn sb-btn-logout flex-grow-1 text-center text-decoration-none d-block">
					<i class="fas fa-sign-out-alt me-1"></i> Logout
				</a>
			</div>
		</div>
		<!-- Collapsed -->
		<div class="sb-collapsed flex-column align-items-center gap-1 py-2">
			<a href="<?= base_url('user-profile') ?>" title="<?= esc($currentUser->alias_name ?? '') ?>">
				<img src="<?= esc($avatarSrc) ?>" class="rounded-circle" width="28" height="28" style="object-fit:cover;border:2px solid #e5e7eb">
			</a>
			<a href="<?= base_url('user-profile') ?>" class="sb-icon-btn" title="Profile"><i class="far fa-user"></i></a>
			<a href="<?= base_url('auth/logout') ?>" class="sb-icon-btn logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
		</div>
	</div>
</aside>
<div class="menu-mobile-toggler d-xl-none rounded-1">
	<a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
		<i class="fas fa-bars"></i>
		<i class="fas fa-chevron-right"></i>
	</a>
</div>
<!-- / Menu -->
