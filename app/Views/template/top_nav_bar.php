<style>
.nav-icon-btn { font-size:.95rem; color:#667085; transition:color .15s; }
.nav-icon-btn:hover { color:#101828; }
.ql-grid a { display:flex; flex-direction:column; align-items:center; text-align:center; padding:10px 6px; border-radius:8px; text-decoration:none; color:#475467; font-size:.73rem; font-weight:500; transition:background .15s; }
.ql-grid a:hover { background:#f2f4f7; }
.ql-grid a i { font-size:1.15rem; margin-bottom:4px; }
.user-dd-item { display:flex; align-items:center; gap:10px; padding:7px 16px; color:#344054; font-size:.82rem; transition:background .12s; }
.user-dd-item:hover { background:#f9fafb; color:#101828; }
.user-dd-item i { width:16px; text-align:center; font-size:.85rem; color:#98a2b3; }
</style>

<!-- Navbar -->
<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
	<div class="layout-menu-toggle navbar-nav align-items-xl-center me-4 me-xl-0 d-xl-none">
		<a class="nav-item nav-link px-0 me-xl-6" href="javascript:void(0)">
			<i class="fas fa-bars nav-icon-btn"></i>
		</a>
	</div>

	<div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">

		<?php
		$appSwitcher    = \App\Services\AppSwitcherService::class;
		$availableApps  = $appSwitcher::userApps();
		$activeAppKey   = $appSwitcher::current();
		$activeApp      = $availableApps[$activeAppKey] ?? $availableApps['solar'];
		?>
		<?php if (count($availableApps) > 1): ?>
		<!-- App Switcher -->
		<div class="navbar-nav align-items-center me-3">
			<div class="nav-item dropdown">
				<a class="nav-link dropdown-toggle d-flex align-items-center gap-2 px-2 py-1"
				   href="javascript:void(0);" data-bs-toggle="dropdown"
				   style="background:var(--bs-gray-100);border-radius:8px;font-size:.82rem;font-weight:600;color:var(--bs-heading-color);border:1px solid var(--bs-gray-200);">
					<i class="<?= esc($activeApp['icon']) ?>" style="font-size:.9rem"></i>
					<span class="d-none d-sm-inline"><?= esc($activeApp['label']) ?></span>
					<i class="fas fa-chevron-down" style="font-size:.55rem;opacity:.5"></i>
				</a>
				<ul class="dropdown-menu py-1" style="min-width:180px;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.1)">
					<?php foreach ($availableApps as $appKey => $app): ?>
					<li>
						<a class="dropdown-item d-flex align-items-center gap-2 py-2 <?= ($appKey === $activeAppKey) ? 'active' : '' ?>"
						   href="<?= base_url('switch-app/' . $appKey) ?>"
						   style="font-size:.82rem;border-radius:6px;margin:2px 6px;<?= ($appKey === $activeAppKey) ? 'font-weight:600;' : '' ?>">
							<i class="<?= esc($app['icon']) ?>" style="font-size:.85rem;width:18px;text-align:center"></i>
							<?= esc($app['label']) ?>
							<?php if ($appKey === $activeAppKey): ?>
							<i class="fas fa-check ms-auto" style="font-size:.65rem;opacity:.6"></i>
							<?php endif; ?>
						</a>
					</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php endif; ?>

		<div class="navbar-nav align-items-center">
			<div class="nav-item navbar-search-wrapper mb-0">
				<a class="nav-item nav-link px-0 d-flex align-items-center gap-2" href="javascript:void(0);" id="globalSearchTrigger">
					<i class="fa-solid fa-magnifying-glass nav-icon-btn"></i>
					<span class="d-none d-md-inline text-body-secondary" style="font-size:.82rem;">Search</span>
					<kbd class="d-none d-md-inline-block ms-1" style="font-size:.65rem;padding:2px 6px;border-radius:4px;background:#f2f4f7;color:#667085;border:1px solid #e4e7ec;">Ctrl+K</kbd>
				</a>
			</div>
		</div>

		<?php $pc = $profileCompletion ?? session('profileCompletion'); ?>
		<?php if (!empty($pc) && ($pc['percent'] ?? 0) < 100): ?>
		<div class="mx-auto">
			<div class="alert alert-warning d-flex align-items-center mb-0 py-1 px-3" style="font-size:.78rem;border-radius:8px;border:1px solid #fec84b;">
				<i class="fas fa-exclamation-circle me-2 text-warning"></i>
				<div>
					<strong>Profile:</strong> <?= esc($pc['message']) ?>
					<div class="d-flex align-items-center gap-2 mt-1">
						<div class="progress" style="width:100px;height:5px;"><div class="progress-bar bg-warning" style="width:<?= (int)$pc['percent'] ?>%"></div></div>
						<a href="<?= site_url('user-profile') ?>" class="small text-decoration-none fw-semibold">Complete &rarr;</a>
					</div>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<ul class="navbar-nav flex-row align-items-center ms-md-auto">

			<!-- Theme -->
			<li class="nav-item dropdown me-1">
				<a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill" id="nav-theme" href="javascript:void(0);" data-bs-toggle="dropdown">
					<i class="far fa-sun nav-icon-btn theme-icon-active"></i>
				</a>
				<ul class="dropdown-menu dropdown-menu-end py-1">
					<li><button type="button" class="dropdown-item active py-2" data-bs-theme-value="light"><i class="far fa-sun me-2 text-warning"></i>Light</button></li>
					<li><button type="button" class="dropdown-item py-2" data-bs-theme-value="dark"><i class="far fa-moon me-2 text-info"></i>Dark</button></li>
					<li><button type="button" class="dropdown-item py-2" data-bs-theme-value="system"><i class="fas fa-desktop me-2 text-secondary"></i>System</button></li>
				</ul>
			</li>

			<!-- Quick Links -->
			<li class="nav-item dropdown me-1">
				<a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill" href="javascript:void(0);" data-bs-toggle="dropdown">
					<i class="fas fa-th-large nav-icon-btn"></i>
				</a>
				<div class="dropdown-menu dropdown-menu-end p-3" style="width:260px;">
					<div class="text-uppercase fw-semibold text-muted mb-2" style="font-size:.65rem;letter-spacing:.5px">Quick Links</div>
					<div class="row g-0 ql-grid">
						<div class="col-4"><a href="<?= base_url('dashboard') ?>"><i class="fas fa-home" style="color:#696cff"></i>Home</a></div>
						<div class="col-4"><a href="<?= base_url('calendar') ?>"><i class="far fa-calendar-alt" style="color:#03c3ec"></i>Calendar</a></div>
						<?php if (!in_array(session('userGroup'), ['vendor', 'quality', 'teamleader', 'agent'])): ?>
						<div class="col-4"><a href="<?= base_url('leads') ?>"><i class="far fa-address-book" style="color:#71dd37"></i>Leads</a></div>
						<div class="col-4"><a href="<?= base_url('followup/queue') ?>"><i class="fas fa-headset" style="color:#fdb528"></i>Follow-ups</a></div>
						<div class="col-4"><a href="<?= base_url('quotation') ?>"><i class="fas fa-file-invoice-dollar" style="color:#8b5cf6"></i>Quotations</a></div>
						<?php endif; ?>
						<div class="col-4"><a href="<?= base_url('write-to-us') ?>"><i class="fas fa-pen-fancy" style="color:#f97316"></i>Write to Us</a></div>
						<?php if (!in_array(session('userGroup'), ['vendor', 'quality', 'teamleader', 'agent'])): ?>
						<div class="col-4"><a href="<?= base_url('comm-log') ?>"><i class="fas fa-paper-plane" style="color:#06b6d4"></i>Comm Log</a></div>
						<?php endif; ?>
						<div class="col-4"><a href="<?= base_url('screen-recording') ?>"><i class="fas fa-display" style="color:#0ea5e9"></i>Screen Rec</a></div>
						<?php if (auth()->user()->can('master.access')): ?>
						<div class="col-4"><a href="<?= base_url('users') ?>"><i class="far fa-user-circle" style="color:#8592a3"></i>Users</a></div>
						<div class="col-4"><a href="<?= base_url('master') ?>"><i class="fas fa-sliders-h" style="color:#ff4560"></i>Settings</a></div>
						<?php endif; ?>
					</div>
				</div>
			</li>

			<!-- Bookmarks -->
			<li class="nav-item dropdown me-1">
				<a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill position-relative"
				   href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="bookmarkNavBtn">
					<i class="fas fa-bookmark nav-icon-btn" id="bookmarkIcon"></i>
					<span class="badge bg-primary rounded-pill" id="bookmarkBadge" style="display:none;position:absolute;top:2px;right:2px;font-size:.55rem;padding:1px 4px">0</span>
				</a>
				<div class="dropdown-menu dropdown-menu-end p-0" id="bookmarkDropdown" style="width:300px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.12);border:1px solid var(--bs-gray-200);overflow:hidden">
					<!-- Header -->
					<div style="padding:10px 14px;background:var(--bs-primary);color:#fff;display:flex;justify-content:space-between;align-items:center">
						<span style="font-size:.82rem;font-weight:700"><i class="fas fa-bookmark me-1"></i> Bookmarks</span>
						<button type="button" class="btn btn-sm" id="bookmarkAddToggle" style="font-size:.64rem;padding:2px 8px;border-radius:50px;background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)" title="Bookmark this page">
							<i class="fas fa-plus me-1"></i><span id="bookmarkToggleText">Add</span>
						</button>
					</div>
					<!-- Add bookmark form (hidden by default) -->
					<div id="bookmarkAddForm" style="display:none;padding:10px 12px;background:var(--bs-gray-50,#f9fafb);border-bottom:1px solid var(--bs-gray-200)">
						<label style="font-size:.7rem;font-weight:600;color:var(--bs-heading-color);margin-bottom:4px;display:block">Label</label>
						<input type="text" id="bookmarkLabelInput" class="form-control form-control-sm mb-2" placeholder="Enter bookmark label" style="font-size:.8rem;border-radius:6px" maxlength="100">
						<div class="d-flex gap-2">
							<button type="button" id="bookmarkSaveBtn" class="btn btn-primary btn-sm flex-grow-1" style="font-size:.75rem;border-radius:6px;padding:4px 0">
								<i class="fas fa-bookmark me-1"></i>Save
							</button>
							<button type="button" id="bookmarkCancelBtn" class="btn btn-outline-secondary btn-sm" style="font-size:.75rem;border-radius:6px;padding:4px 10px">Cancel</button>
						</div>
					</div>
					<!-- Bookmark list -->
					<div id="bookmarkList" style="max-height:320px;overflow-y:auto">
						<div class="text-center text-muted py-4" style="font-size:.8rem">
							<i class="far fa-bookmark d-block mb-2" style="font-size:1.5rem;opacity:.3"></i>
							Loading...
						</div>
					</div>
				</div>
			</li>

			<!-- Reminders dropdown -->
			<li class="nav-item dropdown me-1">
				<a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill position-relative"
				   href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="reminderNavBtn">
					<i class="fas fa-bell nav-icon-btn"></i>
					<span class="badge bg-warning rounded-pill badge-notifications" id="reminderBadge" style="display:none;position:absolute;top:2px;right:2px;font-size:.6rem;padding:2px 5px">0</span>
				</a>
				<div class="dropdown-menu dropdown-menu-end p-0" style="width:340px;border-radius:12px;box-shadow:0 8px 30px rgba(0,0,0,.12);border:1px solid var(--bs-gray-200);overflow:hidden">
					<div style="padding:10px 14px;background:var(--bs-primary);color:#fff;display:flex;justify-content:space-between;align-items:center">
						<span style="font-size:.82rem;font-weight:700"><i class="fas fa-bell me-1"></i>Today's Reminders</span>
						<div class="d-flex gap-2 align-items-center">
							<button type="button" class="btn btn-sm" id="rmQuickAddToggle" style="font-size:.64rem;padding:2px 8px;border-radius:50px;background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3)" title="Quick add reminder"><i class="fas fa-plus me-1"></i>Add</button>
							<a href="<?= base_url('reminders') ?>" style="font-size:.64rem;color:rgba(255,255,255,.7);text-decoration:none">All <i class="fas fa-arrow-right ms-1"></i></a>
						</div>
					</div>
					<!-- Quick add form (hidden by default) -->
					<div id="rmQuickAddForm" style="display:none;padding:10px 12px;background:var(--bs-gray-50,#f9fafb);border-bottom:1px solid var(--bs-gray-200)">
						<div class="d-flex align-items-center justify-content-center gap-2 mb-2" style="padding:4px 8px;background:var(--bs-card-bg,#fff);border-radius:6px;border:1px solid var(--bs-gray-200)">
							<i class="far fa-clock" style="font-size:.72rem;color:var(--bs-primary)"></i>
							<span id="rmLiveClock" style="font-size:.78rem;font-weight:700;color:var(--bs-heading-color);font-variant-numeric:tabular-nums;letter-spacing:.5px"></span>
						</div>
						<div class="mb-2">
							<input type="text" class="form-control form-control-sm" id="rmQTitle" placeholder="Reminder title..." style="border-radius:6px;font-size:.82rem">
							<div class="text-danger" id="rmQTitleErr" style="font-size:.66rem;display:none"></div>
						</div>
						<div class="d-flex gap-2 mb-2">
							<div style="flex:1"><input type="text" class="form-control form-control-sm js-date" id="rmQDate" placeholder="Date" style="border-radius:6px;font-size:.78rem"></div>
							<div style="flex:1"><input type="text" class="form-control form-control-sm js-time" id="rmQTime" placeholder="Time" style="border-radius:6px;font-size:.78rem" autocomplete="off"></div>
						</div>
						<div class="d-flex gap-2 mb-2">
							<select class="form-select form-select-sm" id="rmQPriority" style="border-radius:6px;font-size:.78rem;flex:1">
								<option value="normal">Normal</option>
								<option value="low">Low</option>
								<option value="important">Important</option>
								<option value="urgent">Urgent</option>
							</select>
							<select class="form-select form-select-sm" id="rmQAlert" style="border-radius:6px;font-size:.78rem;flex:1">
								<option value="0">At time</option>
								<option value="5">5 min</option>
								<option value="15" selected>15 min</option>
								<option value="30">30 min</option>
							</select>
						</div>
						<div class="mb-2">
							<textarea class="form-control form-control-sm" id="rmQRemarks" rows="1" placeholder="Notes (optional)" style="border-radius:6px;font-size:.78rem"></textarea>
						</div>
						<div class="d-flex gap-2">
							<button type="button" class="btn btn-sm btn-primary flex-grow-1" id="rmQSubmit" style="border-radius:6px;font-size:.76rem"><i class="fas fa-bell me-1"></i>Set Reminder</button>
							<button type="button" class="btn btn-sm btn-outline-secondary" id="rmQCancel" style="border-radius:6px;font-size:.76rem">Cancel</button>
						</div>
					</div>
					<div id="reminderDropList" style="max-height:280px;overflow-y:auto;padding:8px">
						<div class="text-center text-muted py-3" style="font-size:.78rem">Loading...</div>
					</div>
				</div>
			</li>

			<!-- Notifications -->
			<li class="nav-item dropdown-notifications navbar-dropdown dropdown me-2">
			  <a class="nav-link dropdown-toggle hide-arrow btn btn-icon btn-text-secondary rounded-pill"
				 href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="fuNotiBtn">
				<span class="position-relative">
				  <i class="far fa-bell nav-icon-btn"></i>
				  <span id="fuNotiBadge" class="badge rounded-pill bg-danger badge-notifications border"
						style="display:none;position:absolute;top:-6px;right:-8px;font-size:.55rem;padding:2px 5px">0</span>
				</span>
			  </a>
			  <ul class="dropdown-menu dropdown-menu-end p-0" style="width:340px">
				<li class="dropdown-menu-header border-bottom">
				  <div class="dropdown-header d-flex align-items-center py-2">
					<h6 class="mb-0 me-auto" style="font-size:.85rem">Notifications</h6>
					<span class="badge bg-label-primary rounded-pill me-2" id="fuNotiNew" style="display:none;font-size:.65rem">0 New</span>
					<a href="javascript:void(0)" class="p-1" id="fuNotiMarkAll" title="Mark all read">
						<i class="far fa-envelope-open text-muted" style="font-size:.8rem"></i>
					</a>
				  </div>
				</li>
				<li>
				  <div id="fuNotiList" class="py-1" style="max-height:320px;overflow:auto">
					<div class="text-muted small px-3 py-2">Loading...</div>
				  </div>
				</li>
				<li class="border-top">
				  <div class="d-grid p-2">
					<a class="btn btn-primary btn-sm" href="<?= site_url('followup/queue') ?>" style="font-size:.78rem">View follow-up queue</a>
				  </div>
				</li>
			  </ul>
			</li>

			<!-- User -->
			<?php $navAvatarSrc = auth()->user()->profile_pic ?: base_url('public/assets/img/avatars/3.png'); ?>
			<li class="nav-item dropdown-user dropdown">
				<a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
					<div class="avatar avatar-online">
						<img src="<?= esc($navAvatarSrc) ?>" alt class="rounded-circle" style="object-fit:cover" />
					</div>
				</a>
				<ul class="dropdown-menu dropdown-menu-end mt-3 py-0" style="min-width:230px;border-radius:10px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1)">
					<li style="background:#f9fafb;padding:14px 16px;">
						<div class="d-flex align-items-center gap-2">
							<img src="<?= esc($navAvatarSrc) ?>" alt class="rounded-circle" width="40" height="40" style="object-fit:cover" />
							<div>
								<div style="font-size:.85rem;font-weight:600;color:#101828"><?= esc($currentUser->alias_name) ?></div>
								<div style="font-size:.7rem;color:#98a2b3"><?= esc(ucfirst(session()->get('userGroup') ?? '')) ?></div>
							</div>
						</div>
					</li>
					<li><div class="dropdown-divider my-0"></div></li>
					<li><a href="<?= base_url('user-profile') ?>" class="user-dd-item"><i class="far fa-user"></i> My Profile</a></li>
					<li><a href="<?= base_url('user-profile/change-password') ?>" class="user-dd-item"><i class="fas fa-key"></i> Change Password</a></li>
					<?php if (auth()->user()->can('master.access')): ?>
					<li><a href="<?= base_url('master') ?>" class="user-dd-item"><i class="fas fa-sliders-h"></i> Settings</a></li>
					<?php endif; ?>
					<li><div class="dropdown-divider my-0"></div></li>
					<li style="padding:8px 12px;">
						<a href="<?= base_url('auth/logout') ?>" class="btn btn-sm w-100 d-flex align-items-center justify-content-center gap-2" style="background:#fef3f2;color:#b42318;border:1px solid #fecdca;border-radius:6px;font-size:.78rem;font-weight:600;">
							<i class="fas fa-sign-out-alt"></i> Logout
						</a>
					</li>
				</ul>
			</li>
		</ul>
	</div>
</nav>
<!-- / Navbar -->
