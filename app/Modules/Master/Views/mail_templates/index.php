<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') ?>" />
<link rel="stylesheet" href="<?= base_url('public/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css') ?>" />

<style>
:root{
    --mt-border:#e5e7eb;
    --mt-bg-subtle:#f8fafc;
    --mt-text-muted:#667085;
    --mt-radius:10px;
    --mt-shadow:0 2px 12px rgba(0,0,0,.04);
}

/* ── Page header ── */
.mt-page-header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;margin-bottom:1.25rem;padding-bottom:.75rem;border-bottom:1px solid var(--mt-border);}
.mt-page-header h5{margin:0;font-weight:700;font-size:1.1rem;letter-spacing:-.01em;}
.mt-page-header small{font-size:.74rem;color:var(--mt-text-muted);}

/* ── Tabs ── */
.mt-tabs{margin-bottom:1rem;}
.mt-tabs .nav-pills{border:1px solid color-mix(in sRGB, var(--bs-base-color) 22%, var(--bs-paper-bg));padding:.6rem;border-radius:var(--mt-radius);}

/* ── Table card ── */
.mt-table-card{border:1px solid var(--mt-border);border-radius:var(--mt-radius);box-shadow:var(--mt-shadow);overflow:hidden;background:#fff;}

/* ── Table ── */
#tplTable{width:100%!important;}
#tplTable thead th{font-size:.7rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;padding:.55rem .7rem;background:#fafbfc;border-bottom:1px solid var(--mt-border);white-space:nowrap;}
#tplTable tbody td{font-size:.8rem;padding:.5rem .7rem;vertical-align:middle;border-bottom:1px solid #f4f5f7;}
#tplTable tbody tr:hover{background:#f8faff;}
#tplTable tbody tr:last-child td{border-bottom:none;}

/* ── Context menu ── */
.mt-ctx-btn{width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--mt-border);border-radius:6px;background:#fff;color:#667085;font-size:.8rem;cursor:pointer;transition:all .15s;padding:0;line-height:1;}
.mt-ctx-btn:hover,.mt-ctx-btn[aria-expanded="true"]{background:var(--mt-bg-subtle);border-color:#bbb;color:#344054;}
.mt-ctx-menu{min-width:160px;padding:.3rem 0;font-size:.78rem;border:1px solid var(--mt-border);border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,.1);}
.mt-ctx-menu .dropdown-item{padding:.4rem .85rem;font-size:.78rem;display:flex;align-items:center;}
.mt-ctx-menu .dropdown-item:hover{background:var(--mt-bg-subtle);}
.mt-ctx-menu .dropdown-item i{width:16px;text-align:center;font-size:.72rem;margin-right:6px;}
.mt-ctx-menu .dropdown-item.text-danger:hover{background:#fef3f2;}
.mt-ctx-menu .dropdown-divider{margin:.25rem 0;}

/* ── Code chip ── */
.mt-code{font-size:.68rem;font-weight:600;padding:2px 7px;border-radius:4px;background:#f1f5f9;color:#475569;font-family:'SFMono-Regular',Consolas,monospace;letter-spacing:.2px;white-space:nowrap;}

/* ── Status badges ── */
.mt-badge-active{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:50px;font-size:.68rem;font-weight:700;background:#ecfdf3;color:#027a48;}
.mt-badge-active::before{content:'';width:6px;height:6px;border-radius:50%;background:#12b76a;flex-shrink:0;}
.mt-badge-inactive{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:50px;font-size:.68rem;font-weight:700;background:#f2f4f7;color:#98a2b3;}
.mt-badge-inactive::before{content:'';width:6px;height:6px;border-radius:50%;background:#d0d5dd;flex-shrink:0;}

/* ── DataTable toolbar ── */
.mt-dt-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem;padding:.5rem 1rem;}
.mt-dt-toolbar-left{display:flex;align-items:center;gap:.5rem;}
.mt-dt-toolbar-right{display:flex;align-items:center;gap:.5rem;}
.mt-dt-toolbar .dataTables_info{font-size:.73rem;color:#94a3b8;padding:0!important;white-space:nowrap;}
.mt-dt-toolbar .dataTables_filter{margin:0!important;}
.mt-dt-toolbar .dataTables_filter label{font-size:.75rem;margin:0;display:flex;align-items:center;gap:.35rem;}
.mt-dt-toolbar .dataTables_filter input{font-size:.78rem;padding:.3rem .6rem;border-radius:6px;border:1px solid var(--mt-border);width:180px;height:30px;}
.mt-dt-toolbar .dataTables_filter input:focus{border-color:#696cff;box-shadow:0 0 0 3px rgba(105,108,255,.08);outline:none;}
.mt-dt-toolbar .dataTables_paginate{margin:0!important;padding:0!important;}
.mt-dt-toolbar .dataTables_paginate .paginate_button{padding:.15rem .45rem!important;font-size:.72rem!important;min-width:0!important;border-radius:5px!important;margin:0 1px!important;line-height:1.3!important;}
.mt-dt-toolbar .dataTables_length label{font-size:.73rem;margin:0;display:flex;align-items:center;gap:.35rem;color:var(--mt-text-muted);}
.mt-dt-toolbar .dataTables_length select{font-size:.73rem;padding:.2rem .4rem;border-radius:5px;border:1px solid var(--mt-border);height:28px;}

/* ── Subject cell ── */
.mt-subj{color:var(--mt-text-muted);font-size:.78rem;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}

/* ── Responsive ── */
@media(max-width:767px){
    .mt-page-header h5{font-size:.95rem;}
    .mt-dt-toolbar{padding:.4rem .6rem;}
    .mt-dt-toolbar .dataTables_filter input{width:120px;}
    #tplTable thead th,#tplTable tbody td{padding:.4rem .5rem;font-size:.76rem;}
    .mt-subj{max-width:150px;}
}
@media(max-width:480px){
    .mt-page-header{gap:.5rem;}
    .mt-page-header .btn{font-size:.72rem;padding:.3rem .7rem;}
    .mt-code{font-size:.6rem;}
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="mt-page-header">
        <div>
            <h5><?= esc($ctx['title']) ?></h5>
            <small>Manage email templates for your organisation</small>
        </div>
        <?php if (!empty($ctx['canManage'])): ?>
        <a href="<?= site_url('mail-templates/'.$tab.'/create') ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> New Template
        </a>
        <?php endif; ?>
    </div>

    <!-- Tabs -->
    <div class="mt-tabs">
        <ul class="nav nav-pills p-3" style="border:1px solid color-mix(in sRGB, var(--bs-base-color) 22%, var(--bs-paper-bg));">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'my' ? 'active' : '' ?>" href="<?= site_url('mail-templates/my') ?>">My Templates</a>
            </li>
            <?php if (auth()->user()->can('master.common_sms_template')) { ?>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'common' ? 'active' : '' ?>" href="<?= site_url('mail-templates/common') ?>">Common</a>
            </li>
            <?php } ?>
            <?php if (auth()->user()->can('master.system_sms_template')) { ?>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'system' ? 'active' : '' ?>" href="<?= site_url('mail-templates/system') ?>">System</a>
            </li>
            <?php } ?>
        </ul>
    </div>

    <!-- Table Card -->
    <div class="mt-table-card">
        <table id="tplTable" class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:40px">S.No</th>
                    <th style="width:40px"></th>
                    <th style="width:180px">Code</th>
                    <th>Name</th>
                    <th class="d-none d-md-table-cell">Subject</th>
                    <th style="width:85px">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($templates as $t):
                    $canManage = !empty($ctx['canManage']) && empty($t['deleted_at']);
                ?>
                <tr>
                    <td></td>
                    <td>
                        <div class="dropdown">
                            <button class="mt-ctx-btn" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-ellipsis-vertical"></i></button>
                            <ul class="dropdown-menu mt-ctx-menu">
                                <li><a class="dropdown-item" href="<?= site_url('mail-templates/preview/'.$t['id']) ?>"><i class="far fa-eye text-secondary"></i> Preview</a></li>
                                <?php if ($canManage): ?>
                                <li><a class="dropdown-item" href="<?= site_url('mail-templates/edit/'.$t['id']) ?>"><i class="fas fa-pencil-alt text-primary"></i> Edit</a></li>
                                <li>
                                    <form action="<?= site_url('mail-templates/duplicate/'.$t['id']) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button class="dropdown-item" type="submit"><i class="far fa-copy text-info"></i> Duplicate</button>
                                    </form>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="<?= site_url('mail-templates/delete/'.$t['id']) ?>" method="post" onsubmit="return confirm('Delete this template?');">
                                        <?= csrf_field() ?>
                                        <button class="dropdown-item text-danger" type="submit"><i class="far fa-trash-alt"></i> Delete</button>
                                    </form>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </td>
                    <td><span class="mt-code"><?= esc($t['code']) ?></span></td>
                    <td class="fw-semibold"><?= esc($t['name']) ?></td>
                    <td class="d-none d-md-table-cell"><div class="mt-subj" title="<?= esc($t['subject']) ?>"><?= esc($t['subject']) ?></div></td>
                    <td>
                        <?php if (!empty($t['is_active'])): ?>
                        <span class="mt-badge-active">Active</span>
                        <?php else: ?>
                        <span class="mt-badge-inactive">Inactive</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<script src="<?= base_url('public/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') ?>"></script>
<script src="<?= base_url('public/assets/js/datatable-helper.js') ?>"></script>
<script>
$(function(){
    AppClientTable.init('#tplTable', {
        pageLength: 10,
        order: [[3, 'asc']],
        dom:
            '<"mt-dt-toolbar"<"mt-dt-toolbar-left"l><"mt-dt-toolbar-right"f>>' +
            'rt' +
            '<"mt-dt-toolbar"<"mt-dt-toolbar-left"i><"mt-dt-toolbar-right"p>>',
        columns: [
            { data: null, orderable: false, searchable: false, className: 'text-center', width: '40px' },
            { orderable: false, searchable: false, width: '40px', className: 'text-center' },
            { orderable: true },
            { orderable: true },
            { orderable: true },
            { orderable: true }
        ],
        language: {
            search: '<i class="fas fa-search" style="color:#94a3b8;font-size:.7rem"></i>',
            searchPlaceholder: 'Search...',
            info: 'Showing _START_-_END_ of _TOTAL_',
            infoEmpty: 'No templates',
            lengthMenu: '_MENU_ per page',
            emptyTable: '<div style="padding:30px 0;text-align:center"><i class="far fa-envelope" style="font-size:2rem;color:#e2e8f0;display:block;margin-bottom:8px"></i><div style="font-size:.85rem;font-weight:600;color:#94a3b8">No templates found</div></div>'
        },
        responsive: { details: false }
    });
});
</script>

<?php echo $this->endSection(); ?>
