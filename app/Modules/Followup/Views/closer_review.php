<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.cr-page{margin:0 auto;}
.cr-card{border:1px solid var(--bs-primary-border-subtle,#ddcdff);border-radius:10px;background:var(--bs-card-bg,#fff);box-shadow:0 2px 8px rgba(var(--bs-primary-rgb,140,87,255),.06);overflow:hidden;}
.cr-card-head{padding:10px 16px;background:var(--bs-primary);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:8px;}
.cr-card-head h6{margin:0;font-size:.84rem;font-weight:700;}
.cr-stat{display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:50px;font-size:.72rem;font-weight:700;background:rgba(255,255,255,.2);color:#fff;}
.cr-tbl{width:100%;}
.cr-tbl thead th{font-size:.68rem !important;font-weight:700 !important;text-transform:uppercase !important;letter-spacing:.3px;color:#fff !important;background:var(--bs-primary) !important;background-color:var(--bs-primary) !important;padding:.5rem .6rem !important;white-space:nowrap;border:none !important;}
.cr-tbl tbody td{padding:.5rem .6rem;border-bottom:1px solid var(--bs-gray-100,#f1f5f9);vertical-align:middle;font-size:.82rem;color:var(--bs-body-color);}
.cr-tbl tbody tr:hover{background:var(--bs-primary-bg-subtle,#ede4ff) !important;}
.cr-name{font-weight:700;font-size:.82rem;color:var(--bs-heading-color);}
.cr-sub{font-size:.68rem;color:var(--bs-secondary-color);}
.cr-reason{font-size:.76rem;padding:3px 8px;border-radius:6px;background:#fef2f2;color:#dc2626;font-weight:600;display:inline-block;}
.cr-date{font-size:.74rem;color:var(--bs-secondary-color);}
.cr-act{padding:4px 10px;border-radius:6px;font-size:.68rem;font-weight:600;border:none;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:3px;color:#fff;}
.cr-act:hover{transform:translateY(-1px);color:#fff;}
.cr-act-close{background:#ef4444;}
.cr-act-reassign{background:#3b82f6;}
.cr-act-reopen{background:#10b981;}
.cr-act-closereassign{background:#8b5cf6;}
.cr-badge{font-size:.66rem;padding:2px 8px;border-radius:50px;font-weight:700;}

/* DataTable overrides */
.cr-tbl-wrap .dataTables_filter input{border-radius:50px;font-size:.78rem;padding:4px 14px;border:1px solid var(--bs-primary-border-subtle);}
.cr-tbl-wrap .dataTables_filter input:focus{border-color:var(--bs-primary);box-shadow:0 0 0 3px rgba(var(--bs-primary-rgb),.08);outline:none;}
.cr-tbl-wrap .dataTables_length select{border-radius:6px;font-size:.78rem;}
.cr-tbl-wrap .dataTables_info{font-size:.72rem;color:var(--bs-secondary-color);}
.cr-tbl-wrap .dataTables_paginate .paginate_button{border-radius:6px !important;font-size:.74rem !important;}
.cr-tbl-wrap .dataTables_paginate .paginate_button.current{background:var(--bs-primary) !important;color:#fff !important;border-color:var(--bs-primary) !important;}
</style>

<?php
// Build reason lookup
$reasonMap = [];
foreach ($reasons ?? [] as $r) {
    $reasonMap[(int)$r['id']] = $r['reason'] ?? $r['name'] ?? '-';
}
$outputMap = [];
foreach ($outputs ?? [] as $o) {
    $outputMap[(int)$o['id']] = $o['output'] ?? $o['name'] ?? '-';
}
?>

<div class="container-xxl flex-grow-1 container-p-y">
<div class="cr-page">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0" style="font-size:1.05rem"><?= esc($title) ?></h5>
            <small class="text-muted">Leads closed by salesrep pending manager review</small>
        </div>
    </div>

    <div class="cr-card">
        <div class="cr-card-head">
            <h6><i class="fas fa-gavel me-2" style="opacity:.7"></i>Pending Review (<?= count($pending) ?>)</h6>
            <span class="cr-stat"><i class="fas fa-clock"></i> <?= count($pending) ?> awaiting</span>
        </div>
        <div class="cr-tbl-wrap" style="padding:12px">
            <table class="cr-tbl" id="closerTable">
                <thead><tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Sales Rep</th>
                    <th>Closed By</th>
                    <th>Close Date</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                    <th>F/U Count</th>
                    <th>Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($pending as $p):
                    $reasonText = $reasonMap[(int)($p['reason'] ?? 0)] ?? '-';
                    $outputText = $outputMap[(int)($p['output'] ?? 0)] ?? '-';
                ?>
                <tr>
                    <td><?= (int)$p['lead_id'] ?></td>
                    <td>
                        <div class="cr-name"><?= esc($p['customer_name'] ?? '-') ?></div>
                        <div class="cr-sub"><?= esc($p['phone_no'] ?? '') ?> <?= !empty($p['mobile_no']) ? '/ ' . esc($p['mobile_no']) : '' ?></div>
                        <div class="cr-sub"><?= esc(trim(($p['address'] ?? '') . ' ' . ($p['suburb'] ?? '') . ' ' . ($p['state'] ?? ''))) ?></div>
                    </td>
                    <td style="font-size:.8rem"><?= esc($p['sales_rep'] ?? '-') ?></td>
                    <td style="font-size:.8rem"><?= esc($p['closed_by_name'] ?? '-') ?></td>
                    <td class="cr-date"><?= !empty($p['closer_date']) ? date('d M Y', strtotime($p['closer_date'])) : '-' ?></td>
                    <td>
                        <div class="cr-reason"><?= esc($reasonText) ?></div>
                        <div class="cr-sub mt-1"><?= esc($outputText) ?></div>
                    </td>
                    <td style="font-size:.78rem;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" data-bs-toggle="tooltip" title="<?= esc($p['follow_remarks'] ?? '') ?>"><?= esc(mb_substr($p['follow_remarks'] ?? '', 0, 60)) ?></td>
                    <td class="text-center"><span class="cr-badge" style="background:var(--bs-primary-bg-subtle);color:var(--bs-primary)"><?= (int)($p['followup_count'] ?? 0) ?></span></td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <button type="button" class="cr-act cr-act-close closer-action" data-cn-id="<?= $p['id'] ?>" data-lead-id="<?= $p['lead_id'] ?>" data-action="Close" data-bs-toggle="tooltip" title="Accept close — lead stays closed"><i class="fas fa-check"></i> Close</button>
                            <button type="button" class="cr-act cr-act-closereassign closer-action" data-cn-id="<?= $p['id'] ?>" data-lead-id="<?= $p['lead_id'] ?>" data-action="Close_Reassign" data-bs-toggle="tooltip" title="Close current status and reassign to another rep"><i class="fas fa-exchange-alt"></i> Close+Assign</button>
                            <button type="button" class="cr-act cr-act-reopen closer-action" data-cn-id="<?= $p['id'] ?>" data-lead-id="<?= $p['lead_id'] ?>" data-action="Reopen" data-bs-toggle="tooltip" title="Reject close — send back to salesrep"><i class="fas fa-redo"></i> Reopen</button>
                            <button type="button" class="cr-act cr-act-reassign closer-action" data-cn-id="<?= $p['id'] ?>" data-lead-id="<?= $p['lead_id'] ?>" data-action="Reassign" data-bs-toggle="tooltip" title="Reassign to a different salesrep"><i class="fas fa-user-edit"></i> Reassign</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(function(){
    // DataTable
    $('#closerTable').DataTable({
        pageLength:25, order:[[4,'desc']],
        language:{search:'',searchPlaceholder:'Search...',lengthMenu:'Show _MENU_',info:'_START_-_END_ of _TOTAL_',
            paginate:{previous:'<i class="fas fa-chevron-left"></i>',next:'<i class="fas fa-chevron-right"></i>'}},
        columnDefs:[{targets:[8],orderable:false,searchable:false}],
        dom:'<"d-flex flex-wrap justify-content-between align-items-center mb-2"lf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-2"ip>'
    });

    // Init tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el){
        if(!bootstrap.Tooltip.getInstance(el)) new bootstrap.Tooltip(el,{trigger:'hover',delay:{show:300,hide:0}});
    });

    // Outputs and reasons for form
    var outputs = <?= json_encode($outputs ?? []) ?>;
    var reasons = <?= json_encode($reasons ?? []) ?>;
    var salesReps = <?= json_encode($salesReps ?? []) ?>;

    function buildOutputOptions(){
        var html = '<option value="">Select output</option>';
        outputs.forEach(function(o){ html += '<option value="'+o.id+'">'+escHtml(o.name || '')+'</option>'; });
        return html;
    }
    function buildReasonOptions(outputId){
        var html = '<option value="">Select reason</option>';
        reasons.forEach(function(r){
            if(!outputId || String(r.output) === String(outputId)) html += '<option value="'+r.id+'">'+escHtml(r.reason || '')+'</option>';
        });
        return html;
    }
    function buildRepOptions(){
        var html = '<option value="">Select sales rep</option>';
        salesReps.forEach(function(r){ html += '<option value="'+r.id+'">'+escHtml(r.alias_name)+'</option>'; });
        return html;
    }
    function escHtml(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

    // Action handler
    $(document).on('click', '.closer-action', function(e){
        e.preventDefault();
        var cnId   = $(this).data('cn-id');
        var leadId = $(this).data('lead-id');
        var action = $(this).data('action');
        var $row   = $(this).closest('tr');

        var needsOutput = (action === 'Close' || action === 'Close_Reassign');
        var needsRep    = (action === 'Close_Reassign' || action === 'Reassign');

        var formHtml = '';
        if(needsOutput){
            formHtml += '<div class="mb-2"><label class="form-label small fw-semibold">Output <span class="text-danger">*</span></label><select class="form-select form-select-sm cr-output">'+buildOutputOptions()+'</select></div>';
            formHtml += '<div class="mb-2"><label class="form-label small fw-semibold">Reason <span class="text-danger">*</span></label><select class="form-select form-select-sm cr-reason">'+buildReasonOptions('')+'</select></div>';
        }
        if(needsRep){
            formHtml += '<div class="mb-2"><label class="form-label small fw-semibold">Reassign to <span class="text-danger">*</span></label><select class="form-select form-select-sm cr-rep">'+buildRepOptions()+'</select></div>';
        }
        formHtml += '<div class="mb-2"><label class="form-label small fw-semibold">Remarks</label><textarea class="form-control form-control-sm cr-remarks" rows="2" placeholder="Optional remarks..."></textarea></div>';

        var titleMap = {Close:'Final Close',Close_Reassign:'Close & Reassign',Reopen:'Reopen Lead',Reassign:'Reassign Lead'};

        $.confirm({
            title: titleMap[action] || action,
            columnClass: 'col-md-5 col-md-offset-3',
            content: formHtml,
            buttons:{
                proceed:{
                    text:'<i class="fas fa-check me-1"></i>Proceed',
                    btnClass: action==='Close'?'btn-danger':(action==='Reopen'?'btn-success':'btn-primary'),
                    action:function(){
                        var jc = this;
                        var postData = {
                            cn_id: cnId, lead_id: leadId, action: action,
                            output: jc.$content.find('.cr-output').val() || '',
                            reason: jc.$content.find('.cr-reason').val() || '',
                            sales_rep_id: jc.$content.find('.cr-rep').val() || '',
                            remarks: jc.$content.find('.cr-remarks').val() || ''
                        };

                        if(needsOutput && (!postData.output || !postData.reason)){
                            alert('Output and Reason are required.'); return false;
                        }
                        if(needsRep && !postData.sales_rep_id){
                            alert('Sales rep is required.'); return false;
                        }

                        $.ajax({
                            url:'<?= site_url("closer-review/action") ?>',
                            type:'POST', data:postData, dataType:'json',
                            success:function(r){
                                if(r.csrf_token_value) csrfHash = r.csrf_token_value;
                                if(r.error === 'No'){
                                    if(typeof show_success_alert === 'function') show_success_alert('Done', r.message);
                                    $row.fadeOut(400, function(){ $(this).remove(); });
                                    // Update count
                                    var remaining = $('#closerTable tbody tr:visible').length - 1;
                                    $('.cr-stat').html('<i class="fas fa-clock"></i> '+remaining+' awaiting');
                                } else {
                                    alert(r.message || 'Error');
                                }
                            },
                            error:function(xhr){ alert('Request failed (HTTP '+xhr.status+')'); }
                        });
                    }
                },
                cancel:{text:'Cancel'}
            },
            onContentReady:function(){
                var jc = this;
                // Filter reasons when output changes
                jc.$content.find('.cr-output').on('change',function(){
                    jc.$content.find('.cr-reason').html(buildReasonOptions($(this).val()));
                });
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
