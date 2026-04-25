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
		<a href="<?= base_url('dashboard') ?>" class="app-brand-link gap-xl-0 gap-2">
			<span class="app-brand-logo demo me-1">
				<img src="<?= base_url('public/assets/img/favicon/favicon-24x24.png') ?>" width="24" height="24" />
			</span>
			<span class="app-brand-text demo menu-text fw-semibold ms-2"><?= esc($appConfig->company_name) ?></span>
		</a>
		<a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
			<i class="menu-toggle-icon d-xl-inline-block align-middle"></i>
		</a>
	</div>
	<div class="menu-inner-shadow"></div>

	<ul class="menu-inner py-1">
		<?php foreach (sidebarMenuItems() as $item): ?>

			<?php if (! empty($item['children'])): ?>
				<!-- Parent with children -->
				<li class="menu-item <?= menu_active($item['active'] ?? '') ?>">
					<a href="javascript:void(0);" class="menu-link menu-toggle">
						<i class="menu-icon <?= esc($item['icon']) ?>"></i>
						<div><?= esc($item['label']) ?></div>
					</a>
					<ul class="menu-sub">
						<?php foreach ($item['children'] as $child): ?>
						<li class="menu-item <?= menu_active($child['active'] ?? '') ?>">
							<a href="<?= esc($child['final_url']) ?>" class="menu-link">
								<div><?= esc($child['label']) ?></div>
							</a>
						</li>
						<?php endforeach; ?>
					</ul>
				</li>
			<?php else: ?>
				<!-- Single item -->
				<li class="menu-item <?= menu_active($item['active'] ?? '') ?>">
					<a href="<?= esc($item['final_url']) ?>" class="menu-link">
						<i class="menu-icon <?= esc($item['icon']) ?>"></i>
						<div><?= esc($item['label']) ?></div>
					</a>
				</li>
			<?php endif; ?>

			<?php if (($item['url'] ?? '') === 'dashboard'): ?>
				<!-- Dynamic: Pinned lead views (loaded via AJAX) -->
				<div id="leadPinnedViewsWrap"></div>
			<?php endif; ?>

		<?php endforeach; ?>
	</ul>

	<?php
	$pic = auth()->user()->profile_pic;
	$avatarSrc = $pic ?: base_url('public/assets/img/avatars/3.png');
	?>
	<!-- Bottom: User + Logout -->
	<div class="mt-auto sidebar-bottom" style="border-top:1px solid rgba(0,0,0,.06);">
		<!-- Expanded -->
		<div class="sb-expanded px-3 py-2">
			<div class="d-flex align-items-center gap-2 mb-2">
				<img src="<?= esc($avatarSrc) ?>" class="rounded-circle flex-shrink-0" width="32" height="32" style="object-fit:cover">
				<div style="overflow:hidden;min-width:0">
					<div style="font-size:.78rem;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= esc($currentUser->alias_name ?? '') ?></div>
					<div style="font-size:.66rem;color:#98a2b3"><?= esc(ucfirst(session()->get('userGroup') ?? '')) ?></div>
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
