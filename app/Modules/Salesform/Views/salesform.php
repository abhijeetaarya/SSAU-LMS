<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>
<link rel="stylesheet" href="<?php echo base_url('public/assets/css/salesform.css?v=' . time());?>" />
<link rel="stylesheet" href="<?php echo base_url('public/assets/css/salesform-polish.css?v=' . time());?>" />
<script>
  const BASE_URL = "<?= rtrim(site_url(), '/') ?>";
  window.SF_LEAD_ID   = <?= (int)$lead_id ?>;
  window.SF_SECTIONS  = <?= json_encode($sections) ?>;
  window.SF_PERM      = <?= json_encode($sectionsPerm) ?>;
  window.SF_CUST_NAME = <?= json_encode(trim(($arInfo['first_name'] ?? '') . ' ' . ($arInfo['last_name'] ?? ''))) ?>;
  window.SF_LOCK_ENABLED = <?= (int)($appConfig->salesform_lock_enabled ?? 0) ?>;
</script>
<div class="container-xxl flex-grow-1 container-p-y sf-page">
	<?= $this->include('\Modules\Salesform\Views\partial\action_menu'); ?>
	<?= form_open('salesform/salesform_post', 'id="salesform"'); ?>
	<?= csrf_field(); ?>
	<input type="hidden" name="lead_id" value="<?= esc($lead_id) ?>">

	<!-- Lock banner (hidden by default, shown by JS when locked) -->
	<div class="sf-lock-banner" id="sfLockBanner" style="display:none">
		<div class="sf-lock-inner">
			<i class="fas fa-lock"></i>
			<span id="sfLockMsg">This lead is being edited by another user.</span>
			<button type="button" class="sf-lock-takeover-btn" id="sfLockTakeover"><i class="fas fa-sign-in-alt me-1"></i>Take Over</button>
		</div>
	</div>

	<?= $this->include('\Modules\Salesform\Views\partial\salesform_summary'); ?>

	<div class="sf-sections-wrap">
		<?php foreach ($sections as $key): ?>
		<div id="sec_<?= esc($key) ?>" class="sale-section mb-3" data-section="<?= esc($key) ?>">
			<div class="sf-skeleton">
				<div class="sf-sk-bar" style="width:40%"></div>
				<div class="sf-sk-bar" style="width:70%"></div>
				<div class="sf-sk-bar" style="width:55%"></div>
			</div>
		</div>
		<?php endforeach; ?>

		<!-- Tab mode: info bar -->
		<div class="sf-tab-bar">
			<span class="sf-tab-bar-info" id="sfTabInfo"></span>
		</div>
	</div>

	<!-- Bottom Action Bar -->
	<div class="sf-bottom-bar">
		<div class="sf-bottom-inner">
			<button type="submit" class="sf-bottom-btn sf-btn-save" id="save_form">
				<i class="fas fa-save"></i><span>Save</span>
			</button>
			<button type="submit" class="sf-bottom-btn sf-btn-validate" id="validate_submit_form">
				<i class="fas fa-check-double"></i><span>Validate & Submit</span>
			</button>
			<a href="#" class="sf-bottom-btn sf-btn-reset" onclick="location.reload(true);">
				<i class="fas fa-redo-alt"></i><span>Reset</span>
			</a>
			<a href="#" class="sf-bottom-btn sf-btn-close" onclick="goBack();">
				<i class="fas fa-times"></i><span>Close</span>
			</a>
		</div>
	</div>
	<?= form_close(); ?>

	<!-- Scroll arrows -->
	<button type="button" class="sf-scroll-arrow sf-scroll-down" id="sfScrollDown" title="Scroll to bottom"><i class="fas fa-chevron-down"></i></button>
	<button type="button" class="sf-scroll-arrow sf-scroll-up" id="sfScrollUp" title="Scroll to top"><i class="fas fa-chevron-up"></i></button>
</div>

<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="false" tabindex="-1"
     id="offcanvasScroll" style="width:75%">
	<div class="offcanvas-header sf-oc-header">
		<h5 id="offcanvasScrollLabel" class="offcanvas-title fw-bold" style="font-size:.92rem"></h5>
		<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
	</div>
	<div class="offcanvas-body my-auto mx-0 flex-grow-0">
		<div id="offcanvas_body"></div>
		<div class="sf-oc-footer">
			<button type="submit" class="btn btn-primary btn-sm px-4" id="offcanvas_submit" style="border-radius:8px">Submit</button>
			<button type="reset" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="offcanvas" style="border-radius:8px">Cancel</button>
        </div>
	</div>
</div>
<?= $this->include('\Modules\Salesform\Views\salesform_js'); ?>
<script>
// Load AppOffcanvas after Bootstrap is available
(function waitBoot(){
	if(typeof bootstrap !== 'undefined' && bootstrap.Offcanvas){
		if(typeof AppOffcanvas === 'undefined'){
			var s = document.createElement('script');
			s.src = '<?= base_url("public/assets/js/AppOffcanvas.js"); ?>';
			document.body.appendChild(s);
		}
	} else {
		setTimeout(waitBoot, 30);
	}
})();
</script>
<?php echo $this->endSection(); ?>
