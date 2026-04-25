<?php
$leadId = (int)($arInfo['lead_id'] ?? 0);

$isApproved   = (($arInfo['quotation_status'] ?? '') === 'approved') || (($arInfo['quotation_approved'] ?? '') === 'Yes');
$currentRole  = auth()->user()->getGroups()[0] ?? '';
$canApprove   = !$isApproved && in_array($currentRole, ['superadmin','manager','admin', 'salesrep'], true);
$canRevoke    = $isApproved && in_array($currentRole, ['superadmin','manager'], true);

$actions = [
  ['key'=>'approve_manually','href'=>'javascript:void(0)','title'=>'Approve Manually','icon'=>'fas fa-check-circle','id'=>'approve_manually_btn','color'=>'#059669','hide_if'=>!$canApprove, 'skip_acl'=>true],
  ['key'=>'revoke_approval','href'=>'javascript:void(0)','title'=>'Revoke Approval','icon'=>'fas fa-undo','id'=>'revoke_approval_btn','color'=>'#dc2626','hide_if'=>!$canRevoke, 'skip_acl'=>true],
  ['key'=>'quotation','href'=>site_url("quotation/$leadId"),'title'=>'Quotation','icon'=>'fas fa-file-invoice-dollar','color'=>'#8b5cf6'],
  ['key'=>'send_email','href'=>site_url("email/$leadId"),'title'=>'Send Mail','icon'=>'fas fa-envelope','id'=>'send_mail','color'=>'#3b82f6'],
  ['key'=>'send_sms','href'=>site_url("sms/$leadId"),'title'=>'Send SMS','icon'=>'fas fa-sms','id'=>'send_sms','color'=>'#10b981','target'=>'_blank'],
  ['key'=>'send_customer_repository','href'=>site_url("email/document-reposetory/$leadId"),'title'=>'Send Repo Mail','icon'=>'fas fa-share-alt','id'=>'send_repository_mail','color'=>'#0d9488'],
  ['key'=>'customer_invoice','href'=>site_url("invoice/$leadId"),'title'=>'Invoice','icon'=>'fas fa-file-invoice','color'=>'#f59e0b','target'=>'_blank'],
  ['key'=>'view_customer_repository','href'=>site_url("shareddocument/".encrypt_url($leadId)),'title'=>'Shared Docs','icon'=>'fas fa-folder-open','color'=>'#ec4899','target'=>'_blank'],
  ['key'=>'customer_complaint','href'=>site_url("complaint/create/$leadId"),'title'=>'Complaints','icon'=>'fas fa-exclamation-triangle','color'=>'#ef4444'],
  ['key'=>'attention_requested','href'=>site_url("attention/$leadId"),'title'=>'Attention','icon'=>'fas fa-bullhorn','color'=>'#f97316'],
  ['key'=>'quotation_history','href'=>'javascript:void(0)','title'=>'Quote History','icon'=>'fas fa-code-branch','id'=>'quotation_history_btn','color'=>'#6366f1'],
  ['key'=>'send_document_request','href'=>'javascript:void(0)','title'=>'Send Doc Request','icon'=>'fas fa-file-upload','id'=>'send_document_request','color'=>'#0891b2'],
  ['key'=>'upload_document_link','href'=>site_url("upload-document/".encrypt_url($leadId)),'title'=>'Upload Doc Page','icon'=>'fas fa-external-link-alt','color'=>'#06b6d4','target'=>'_blank'],
  ['key'=>'customer_portal','href'=>site_url("customer/portal/".encrypt_url($leadId)),'title'=>'Customer Portal','icon'=>'fas fa-globe','color'=>'#7c3aed','target'=>'_blank'],
  ['key'=>'create_pylon_job','href'=>'javascript:void(0)','title'=>'Create/Update Pylon Job','icon'=>'fas fa-solar-panel','id'=>'qa_create_pylon_job','color'=>'#0ea5e9','hide_if'=>(($appConfig->pylon_integrated ?? '') !== 'Yes')],
];
?>

<!-- Floating toggle button -->
<button class="sf-fab-toggle" id="sfFabToggle" type="button">
	<i class="fas fa-bolt"></i>
</button>

<!-- Actions panel -->
<div class="sf-fab-panel" id="sfFabPanel">
	<div class="sf-fab-head">
		<span class="sf-fab-title">Quick Actions</span>
		<button type="button" class="sf-fab-close" id="sfFabClose"><i class="fas fa-times"></i></button>
	</div>
	<?php foreach ($actions as $a): ?>
	<?php if (!empty($a['hide_if'])) continue; ?>
	<?php if (empty($a['skip_acl']) && !$policy->canDoAction($a['key'])) continue; ?>
	<?php $idAttr = !empty($a['id']) ? ' id="'.esc($a['id']).'"' : ''; ?>
	<?php $tgtAttr = !empty($a['target']) ? ' target="'.esc($a['target']).'"' : ''; ?>
	<a href="<?= esc($a['href']) ?>"<?= $idAttr ?><?= $tgtAttr ?> class="sf-fab-item">
		<span class="sf-fab-icon" style="background:<?= $a['color'] ?>15;color:<?= $a['color'] ?>"><i class="<?= esc($a['icon']) ?>"></i></span>
		<span class="sf-fab-label"><?= esc($a['title']) ?></span>
	</a>
	<?php endforeach; ?>
</div>


<script>
$(function(){
    var $tog=$('#sfFabToggle'),$panel=$('#sfFabPanel');
    $tog.on('click',function(){ $tog.toggleClass('open'); $panel.toggleClass('show'); });
    $('#sfFabClose').on('click',function(){ $tog.removeClass('open'); $panel.removeClass('show'); });
    $(document).on('click',function(e){ if(!$(e.target).closest('.sf-fab-toggle,.sf-fab-panel').length){ $tog.removeClass('open');$panel.removeClass('show'); }});

    $('#quotation_history_btn').on('click', function(e){
        e.preventDefault();
        $tog.removeClass('open');$panel.removeClass('show');
        AppOffcanvas.open({
            title: 'Quotation History',
            url: '<?= site_url("quotation/versions/{$leadId}") ?>',
            method: 'GET',
            size: '50%',
        });
    });

    $('#qa_create_pylon_job').on('click', function(e){
        e.preventDefault();
        $tog.removeClass('open');$panel.removeClass('show');

        // Fetch current pylon status then show modal
        appAjax({
            url: "<?= site_url('salesform-api/pylon_status') ?>",
            data: { lead_id: <?= $leadId ?> },
            onSuccess: function(res) {
                if (res.error !== 'No') return;
                openPylonModal(res);
            }
        });
    });

    var pylonDialog = null;

    function openPylonModal(state) {
        var content = '';
        var buttons = {};
        var status  = state.status || 'none';

        if (status === 'synced') {
            // ── STATE: SYNCED ────────────────────────
            content = '<div style="text-align:left;">'
                + '<div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:14px; margin-bottom:14px;">'
                + '  <div style="font-weight:600; color:#16a34a; margin-bottom:8px;"><i class="fas fa-check-circle me-1"></i> Project Synced</div>'
                + '  <table style="width:100%; font-size:.875rem;">'
                + '    <tr><td style="color:#666; padding:3px 8px 3px 0; width:110px;">Project ID</td><td><code style="background:#f3f4f6; padding:2px 6px; border-radius:4px;">' + escH(state.pylon_project_id) + '</code></td></tr>'
                + '    <tr><td style="color:#666; padding:3px 8px 3px 0;">Name</td><td>' + escH(state.project_name || '—') + '</td></tr>'
                + '    <tr><td style="color:#666; padding:3px 8px 3px 0;">Status</td><td>' + escH(state.project_status || '—') + '</td></tr>'
                + '    <tr><td style="color:#666; padding:3px 8px 3px 0;">Last Synced</td><td>' + escH(state.synced_at || '—') + '</td></tr>'
                + '  </table>'
                + '</div>';
            if (state.web_proposal_url) {
                content += '<div style="margin-bottom:10px;"><a href="' + escH(state.web_proposal_url) + '" target="_blank" class="btn btn-sm btn-outline-primary w-100"><i class="fas fa-external-link-alt me-1"></i> Open Proposal</a></div>';
            }
            content += '</div>';
            buttons = {
                resync: {
                    text: '<i class="fas fa-sync me-1"></i> Re-sync from Pylon',
                    btnClass: 'btn-blue',
                    action: function() { doSyncPylon(this); return false; }
                },
                close: { text: 'Close' }
            };

        } else if (status === 'linked') {
            // ── STATE: LINKED (push-only, not synced) ──
            content = '<div style="text-align:left;">'
                + '<div style="background:#fefce8; border:1px solid #fde68a; border-radius:8px; padding:14px; margin-bottom:14px;">'
                + '  <div style="font-weight:600; color:#ca8a04; margin-bottom:4px;"><i class="fas fa-link me-1"></i> Pylon Job Created</div>'
                + '  <div style="font-size:.85rem; color:#666;">A Pylon job was opened but no project data has been synced yet. Enter the Pylon Project ID to link and sync.</div>'
                + '</div>'
                + '<div style="margin-bottom:12px;">'
                + '  <label style="font-weight:600; font-size:.8rem; text-transform:uppercase; letter-spacing:.5px; color:#666; margin-bottom:4px; display:block;">Pylon Project ID</label>'
                + '  <input type="text" id="pylonMapProjectId" class="form-control" placeholder="e.g. kEpK8wKZ">'
                + '</div>'
                + '<div id="pylonUnlinkedWrap" style="margin-bottom:12px;">'
                + '  <label style="font-weight:600; font-size:.8rem; text-transform:uppercase; letter-spacing:.5px; color:#666; margin-bottom:4px; display:block;">Or Select Unlinked Project</label>'
                + '  <select id="pylonUnlinkedSelect" class="form-select"><option value="">Loading...</option></select>'
                + '</div>'
                + '</div>';
            buttons = {
                mapSync: {
                    text: '<i class="fas fa-link me-1"></i> Map & Sync',
                    btnClass: 'btn-blue',
                    action: function() {
                        var pid = ($('#pylonMapProjectId').val() || '').trim() || $('#pylonUnlinkedSelect').val();
                        if (!pid) { showAjaxError('Required', 'Please enter or select a Pylon Project ID.'); return false; }
                        doMapPylon(pid);
                        return false;
                    }
                },
                reopen: {
                    text: '<i class="fas fa-external-link-alt me-1"></i> Open Pylon',
                    btnClass: 'btn-default',
                    action: function() { doCreatePylon(); return false; }
                },
                cancel: { text: 'Cancel' }
            };

        } else {
            // ── STATE: NONE ──────────────────────────
            content = '<div style="text-align:left;">'
                + '<div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:14px; margin-bottom:14px;">'
                + '  <div style="font-weight:600; color:#2563eb; margin-bottom:4px;"><i class="fas fa-plus-circle me-1"></i> Create New Pylon Job</div>'
                + '  <div style="font-size:.85rem; color:#666; margin-bottom:10px;">Opens Pylon with pre-filled customer data.</div>'
                + '  <button type="button" class="btn btn-primary btn-sm w-100" id="pylonCreateBtn"><i class="fas fa-solar-panel me-1"></i> Create Pylon Job</button>'
                + '</div>'
                + '<div style="border-top:1px solid #e5e7eb; padding-top:14px;">'
                + '  <div style="font-weight:600; color:#7c3aed; margin-bottom:4px;"><i class="fas fa-link me-1"></i> Map Existing Pylon Project</div>'
                + '  <div style="font-size:.85rem; color:#666; margin-bottom:10px;">Already have a project in Pylon? Enter the Project ID to link it.</div>'
                + '  <div style="margin-bottom:10px;">'
                + '    <input type="text" id="pylonMapProjectId" class="form-control form-control-sm" placeholder="Pylon Project ID (e.g. kEpK8wKZ)">'
                + '  </div>'
                + '  <div id="pylonUnlinkedWrap" style="margin-bottom:10px;">'
                + '    <select id="pylonUnlinkedSelect" class="form-select form-select-sm"><option value="">— Select unlinked project —</option></select>'
                + '  </div>'
                + '  <button type="button" class="btn btn-outline-primary btn-sm w-100" id="pylonMapBtn"><i class="fas fa-link me-1"></i> Map & Sync</button>'
                + '</div>'
                + '</div>';
            buttons = { close: { text: 'Close' } };
        }

        pylonDialog = $.confirm({
            closeIcon: true,
            animation: 'scale',
            type: 'blue',
            title: '<i class="fas fa-solar-panel me-1"></i> Pylon Integration',
            content: content,
            buttons: buttons,
            onContentReady: function() {
                var $c = this.$content;
                // Load unlinked projects dropdown
                if ($c.find('#pylonUnlinkedSelect').length) {
                    loadUnlinkedProjects($c);
                }
                // Bind create button
                $c.find('#pylonCreateBtn').on('click', function() {
                    doCreatePylon();
                    if (pylonDialog) pylonDialog.close();
                });
                // Bind map button
                $c.find('#pylonMapBtn').on('click', function() {
                    var pid = ($c.find('#pylonMapProjectId').val() || '').trim() || $c.find('#pylonUnlinkedSelect').val();
                    if (!pid) { showAjaxError('Required', 'Please enter or select a Pylon Project ID.'); return; }
                    doMapPylon(pid);
                });
            }
        });
    }

    function loadUnlinkedProjects($container) {
        appAjax({
            url: "<?= site_url('salesform-api/pylon_unlinked_projects') ?>",
            data: {},
            showLoader: false,
            onSuccess: function(res) {
                if (res.error !== 'No') return;
                var $sel = $container.find('#pylonUnlinkedSelect');
                $sel.empty().append('<option value="">— Select unlinked project —</option>');
                (res.projects || []).forEach(function(p) {
                    var label = p.pylon_project_id + (p.project_name ? ' — ' + p.project_name : '') + (p.customer_name ? ' (' + p.customer_name + ')' : '');
                    $sel.append('<option value="' + escH(p.pylon_project_id) + '">' + escH(label) + '</option>');
                });
                if (!(res.projects || []).length) {
                    $container.find('#pylonUnlinkedWrap').hide();
                }
            }
        });
    }

    function doCreatePylon() {
        appAjax({
            url: "<?= site_url('salesform-api/push_pylon') ?>",
            data: { lead_id: <?= $leadId ?> },
            onSuccess: function(resp) {
                if (resp.error === 'No' && resp.pylon_url) {
                    window.open(resp.pylon_url, '_blank');
                }
            }
        });
    }

    function doMapPylon(projectId) {
        appAjax({
            url: "<?= site_url('salesform-api/map_pylon') ?>",
            data: { lead_id: <?= $leadId ?>, pylon_project_id: projectId },
            onSuccess: function(resp) {
                if (resp.error === 'No') {
                    if (pylonDialog) pylonDialog.close();
                    showAutoCloseAlert(resp.message || 'Pylon project mapped successfully.');
                }
            }
        });
    }

    function doSyncPylon(dialogRef) {
        appAjax({
            url: "<?= site_url('salesform-api/sync_pylon') ?>",
            data: { lead_id: <?= $leadId ?> },
            onSuccess: function(resp) {
                if (resp.error === 'No') {
                    if (pylonDialog) pylonDialog.close();
                    showAutoCloseAlert(resp.message || 'Pylon project synced successfully.');
                }
            }
        });
    }

    function showAutoCloseAlert(msg) {
        $.confirm({
            title: '<i class="fas fa-check-circle text-success me-1"></i> Success',
            content: msg,
            type: 'green',
            autoClose: 'ok|3000',
            buttons: { ok: { text: 'OK', btnClass: 'btn-success' } }
        });
    }

    function escH(s) { return $('<span>').text(s || '').html(); }
});
</script>
