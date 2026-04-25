<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
<div class="container-fluid py-3">
    <div class="d-flex align-items-center mb-3 gap-3">
        <h5 class="mb-0">
            <i class="bi bi-gear-wide-connected me-1"></i>
            <?= esc($meta['title']); ?>
        </h5>

        <?php if ($canAdd): ?>
		<button type="button" id="btnAdd" class="btn btn-xs btn-primary">
			<i class="bi bi-plus-circle me-1"></i> Add <?= esc($meta['title']); ?>
		</button>
        <?php endif; ?>
		<a href="<?php echo base_url('master');?>" class="btn btn-xs btn-danger">
			Back
		</a>
    </div>

    <div class="card shadow-sm rounded-3">
		<div class="card-body table-responsive">
			<table id="masterTable" class="table table-sm align-middle">
				<thead class="table-light">
					<tr>
						<?php foreach ($meta['list'] as $col): ?>
						<th><?= esc(ucwords(str_replace('_', ' ', $col))); ?></th>
						<?php endforeach; ?>
						<th style="width:120px;">Action</th>
					</tr>
				</thead>
			</table>
		</div>
	</div>
</div>

<div class="offcanvas offcanvas-end" data-bs-scroll="true" data-bs-backdrop="false" tabindex="-1"
     id="offcanvasScroll" style="width:75%">
	<div class="offcanvas-header" style="background-color: lightgray;">
		<h5 id="offcanvasScrollLabel" class="offcanvas-title">TITLE WILL COME HERE</h5>
		<button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
	</div>
	<div class="offcanvas-body my-auto mx-0 flex-grow-0">
		<div id="offcanvas_body"></div>
		<div class="card-body" style="text-align: center;">
			<button type="submit" class="btn btn-primary me-3 waves-effect waves-light" id="offcanvas_submit">Submit</button>
			<button type="reset" class="btn btn-outline-secondary waves-effect" data-bs-dismiss="offcanvas">Cancel</button>
        </div>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/AppOffcanvas.js'); ?>"></script>

<script>
    const MASTER_KEY = '<?= esc($key); ?>';
    const BASE_URL   = '<?= site_url("master-setting"); ?>';
    const DT_URL     = BASE_URL + '/<?= esc($key); ?>/datatable';
    const FORM_URL   = BASE_URL + '/<?= esc($key); ?>/form';
    const SAVE_URL   = BASE_URL + '/<?= esc($key); ?>/save';
    const DELETE_URL = BASE_URL + '/<?= esc($key); ?>/delete';

    let masterTable;

    $(document).ready(function () {

		masterTable = AppDataTable.init('#masterTable', {
			scrollX: true,
			autoWidth: false,
			responsive: false,
			ajax: {
				url: DT_URL,
			}
		});

        $('#btnAdd').on('click', function () {
            openForm(null);
        });

        $('#masterTable').on('click', '.edit-btn', function () {
            openForm($(this).data('id'));
        });

        $('#masterTable').on('click', '.delete-btn', function () {
            confirmDelete($(this).data('id'));
        });
    });

	function applyShowIfRules($root) {
		$root = $root || $(document);
		$root.find('[data-show-if-field]').each(function () {
			const $wrap = $(this);
			const field = $wrap.data('show-if-field');
			const value = String($wrap.data('show-if-value'));
			const $trigger = $root.find('[name="' + field + '"]');
			if (!$trigger.length) return;
			const show = (String($trigger.val() || '') === value);
			$wrap.toggleClass('d-none', !show);
			$wrap.find('input, select, textarea').prop('disabled', !show);
		});
	}

	function bindShowIfListeners($root) {
		$root = $root || $(document);
		const triggers = {};
		$root.find('[data-show-if-field]').each(function () {
			triggers[$(this).data('show-if-field')] = true;
		});
		Object.keys(triggers).forEach(function (fieldName) {
			$root.off('change.masterShowIf', '[name="' + fieldName + '"]')
				 .on('change.masterShowIf', '[name="' + fieldName + '"]', function () {
					 applyShowIfRules($root);
				 });
		});
	}

	function bindPlaceholderFromToken($root) {
		$root = $root || $(document);
		const $token = $root.find('[name="token"]');
		const $ph    = $root.find('[name="placeholder"]');
		if (!$token.length || !$ph.length) return;
		function sync() {
			const t = ($token.val() || '').trim();
			$ph.val(t ? '{' + t + '}' : '');
		}
		$token.off('input.masterToken').on('input.masterToken', sync);
		sync();
	}

    function openForm(id) {
		var title = id ? 'Edit <?= esc($meta['title']); ?>' : 'Add <?= esc($meta['title']); ?>';
		var url   = FORM_URL + '?format=html' + (id ? '&id=' + id : '');

		AppOffcanvas.open({
			title: title,
			url: url,
			size: '70%',
			submitText: 'Save',
			onLoaded: function() {
				var $root = $('#offcanvas_body');
				applyShowIfRules($root);
				bindShowIfListeners($root);
				bindPlaceholderFromToken($root);
				initDynamicFieldBehaviors();
			},
			onSuccess: function(resp) {
				if (resp.status === 'success') {
					show_success_alert(resp.message || 'Saved successfully.');
					masterTable.ajax.reload(null, false);
				}
			}
		});
    }

    function confirmDelete(id) {
		$.confirm({
			title: 'Delete Record',
			content: 'Are you sure you want to delete this record?',
			type: 'red',
			buttons: {
				confirm: {
					text: 'Delete',
					btnClass: 'btn-danger',
					action: function() {
						$.post(DELETE_URL, { id: id }, function (res) {
							if (res.status === 'success') {
								masterTable.ajax.reload(null, false);
								show_success_alert(res.message || 'Deleted.');
							} else {
								show_error_alert(res.message || 'Unable to delete.');
							}
						}).fail(function (xhr) {
							if (xhr.status === 403) show_error_alert('You are not allowed to perform this action.');
							else show_error_alert('Error deleting record.');
						});
					}
				},
				cancel: function() {}
			}
		});
    }

    function initDynamicFieldBehaviors() {
        const $exportData = $('[name="export_data"]');
        const $exportDays = $('[name="export_days_limit"]');

        if ($exportData.length && $exportDays.length) {
            const $group = $exportDays.closest('.mb-3');

            function toggleExportLimit() {
                if ($exportData.val() === '1') {
                    $group.show();
                    $exportDays.attr('required', true);
                } else {
                    $group.show();
                    $exportDays.removeAttr('required');
                }
            }

            $exportData.off('change.master').on('change.master', toggleExportLimit);
            toggleExportLimit();
        }
    }

    // ═══ Document Category Sample Image ═══
    <?php if (($key ?? '') === 'document-category'): ?>

    $(document).on('change', '.js-upload-sample', function(){
        var $input = $(this), id = $input.data('id');
        if(!this.files || !this.files[0]) return;

        var file = this.files[0];
        if(file.size > 2 * 1024 * 1024){
            show_error_alert('File too large. Maximum 2MB.');
            $input.val('');
            return;
        }

        var fd = new FormData();
        fd.append('sample_image', file);

        $.ajax({
            url: '<?= site_url("master/document-category/") ?>' + id + '/sample-image',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(r){
                if(r.error === 'No'){
                    show_success_alert(r.message);
                    masterTable.ajax.reload(null, false);
                } else {
                    show_error_alert(r.message);
                }
            },
            error: function(){
                show_error_alert('Upload failed.');
            }
        });
        $input.val('');
    });

    $(document).on('click', '.js-remove-sample', function(){
        var id = $(this).data('id');
        $.confirm({
            title: 'Remove Sample Image',
            content: 'Remove the sample image for this document category?',
            type: 'red',
            buttons: {
                remove: { text: 'Remove', btnClass: 'btn-danger', action: function(){
                    $.post('<?= site_url("master/document-category/") ?>' + id + '/remove-sample-image', {}, function(r){
                        if(r.error === 'No'){
                            show_success_alert(r.message);
                            masterTable.ajax.reload(null, false);
                        } else {
                            show_error_alert(r.message);
                        }
                    }, 'json');
                }},
                cancel: function(){}
            }
        });
    });

    <?php endif; ?>

    // ═══ Installer URL Management Actions ═══
    <?php if (($key ?? '') === 'installer'): ?>

    // Generate URL
    $(document).on('click', '.js-gen-url', function() {
        var id = $(this).data('id');
        $.confirm({
            title: 'Generate URL',
            content: 'Generate a new job scheduler URL for this installer?',
            type: 'blue',
            buttons: {
                confirm: { text: 'Generate', btnClass: 'btn-primary', action: function() {
                    $.post('<?= site_url("master/installer/generate-url") ?>', { id: id }, function(res) {
                        if (res.error === 'No') {
                            show_success_alert(res.message);
                            if (masterTable) masterTable.ajax.reload(null, false);
                        } else show_error_alert(res.message);
                    }, 'json');
                }},
                cancel: function() {}
            }
        });
    });

    // Share URL
    $(document).on('click', '.js-share-url', function() {
        var id = $(this).data('id');
        $.get('<?= site_url("master/installer/detail") ?>', { id: id }, function(res) {
            if (res.error !== 'No') { show_error_alert(res.message); return; }
            var d = res.data;
            var hasEmail = !!d.email;
            var hasPhone = !!d.contact_number;

            var content = '<div class="mb-3">';
            content += '<label class="form-label small fw-semibold">Installer</label>';
            content += '<div class="fw-semibold">' + escHtml(d.alias_name) + '</div>';
            content += '<div class="text-muted small">' + escHtml(d.full_url) + '</div>';
            content += '</div>';
            content += '<label class="form-label small fw-semibold">Share via</label>';
            content += '<div class="d-flex flex-column gap-2">';
            if (hasEmail) content += '<label class="form-check"><input type="radio" name="shareMode" value="email" class="form-check-input" checked><span class="form-check-label">Email (' + escHtml(d.email) + ')</span></label>';
            if (hasPhone) content += '<label class="form-check"><input type="radio" name="shareMode" value="sms" class="form-check-input"' + (!hasEmail ? ' checked' : '') + '><span class="form-check-label">SMS (' + escHtml(d.contact_number) + ')</span></label>';
            if (hasEmail && hasPhone) content += '<label class="form-check"><input type="radio" name="shareMode" value="both" class="form-check-input"><span class="form-check-label">Both Email & SMS</span></label>';
            if (!hasEmail && !hasPhone) content += '<div class="text-danger small">No email or phone on file.</div>';
            content += '</div>';

            $.confirm({
                title: '<i class="fa-solid fa-share-nodes me-2"></i>Share Job Scheduler URL',
                content: content,
                type: 'blue',
                columnClass: 'col-md-5',
                buttons: {
                    send: { text: '<i class="fa-solid fa-paper-plane me-1"></i>Send', btnClass: 'btn-primary', action: function() {
                        var mode = this.$content.find('input[name="shareMode"]:checked').val();
                        if (!mode) { show_error_alert('Select a sharing method.'); return false; }
                        $.post('<?= site_url("master/installer/share-url") ?>', { id: id, mode: mode }, function(res) {
                            if (res.error === 'No') show_success_alert(res.message);
                            else show_error_alert(res.message);
                        }, 'json');
                    }},
                    cancel: function() {}
                }
            });
        }, 'json');
    });

    // Revoke URL
    $(document).on('click', '.js-revoke-url', function() {
        var id = $(this).data('id');
        $.confirm({
            title: 'Revoke URL',
            content: 'This will immediately disable the installer\'s job scheduler link. They will lose access until a new URL is generated.',
            type: 'red',
            buttons: {
                revoke: { text: 'Revoke', btnClass: 'btn-danger', action: function() {
                    $.post('<?= site_url("master/installer/revoke-url") ?>', { id: id }, function(res) {
                        if (res.error === 'No') {
                            show_success_alert(res.message);
                            if (masterTable) masterTable.ajax.reload(null, false);
                        } else show_error_alert(res.message);
                    }, 'json');
                }},
                cancel: function() {}
            }
        });
    });

    <?php endif; ?>
</script>
<?php echo $this->endSection();?>
