<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<?php
    $released  = $pdata['generated'] ?? [];
    $pending   = $pdata['new'] ?? [];
    $customerName = esc(trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')));
?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">

            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><i class="fa-solid fa-pen-to-square me-2"></i>Edit Assignment &mdash; <?= $customerName ?></h5>
                    <small class="text-muted">Manage product assignments for this customer</small>
                </div>
                <div class="inv-action-group">
                    <?php if (!empty($customer['lms_id'])): ?>
                    <a href="<?= site_url('leads/form/' . esc($lead_id)) ?>" target="_blank" class="inv-badge inv-badge-info">
                        <i class="fa-solid fa-external-link me-1"></i> LMS <?= esc($customer['lms_id'] ?? $lead_id) ?>
                    </a>
                    <?php endif; ?>
                    <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Allocated
                    </a>
                </div>
            </div>

            <!-- Customer Info Card -->
            <?php if (!empty($customer)): ?>
            <div class="inv-customer-card">
                <div class="row g-2">
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Ref No</div>
                        <div class="cust-name"><?= esc($customer['ref_no'] ?? '-') ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Customer</div>
                        <div class="cust-name"><?= $customerName ?: '-' ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Contact</div>
                        <div class="cust-detail"><i class="fa-solid fa-phone me-1"></i><?= esc($customer['phone_no'] ?? '-') ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="cust-ref">Status</div>
                        <div class="cust-detail"><?= esc($customer['status'] ?? '-') ?></div>
                    </div>
                    <div class="col-12">
                        <div class="cust-ref">Address</div>
                        <div class="cust-detail"><i class="fa-solid fa-location-dot me-1"></i><?= esc($customer['address'] ?? '-') ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Installation Details -->
            <?php if (!empty($customer['roof_type']) || !empty($customer['storeys']) || !empty($customer['surface'])): ?>
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa-solid fa-house-chimney me-1"></i> Installation Details
                </div>
                <div class="inv-form-card-body">
                    <div class="row g-3">
                        <div class="col-6 col-md-2">
                            <div class="inv-lbl">Roof Type</div>
                            <div class="fw-semibold"><?= esc($customer['roof_type'] ?? '-') ?></div>
                        </div>
                        <div class="col-6 col-md-2">
                            <div class="inv-lbl">Storeys</div>
                            <div class="fw-semibold"><?= esc($customer['storeys'] ?? '-') ?></div>
                        </div>
                        <div class="col-6 col-md-2">
                            <div class="inv-lbl">Surface</div>
                            <div class="fw-semibold"><?= esc($customer['surface'] ?? '-') ?></div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="inv-lbl">Install Site</div>
                            <div class="fw-semibold"><?= esc($customer['install_site'] ?? '-') ?></div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="inv-lbl">Switchboard</div>
                            <div class="fw-semibold"><?= esc($customer['switchboard'] ?? '-') ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Released Products (slip_generated = 1) — Readonly -->
            <?php if (!empty($released)): ?>
            <div class="inv-form-card" style="border-color: #bbf7d0;">
                <div class="inv-form-card-head" style="background: #16a34a;">
                    <i class="fa-solid fa-circle-check me-1"></i> Released Products (Packing Slip Generated)
                </div>
                <div class="inv-form-card-body p-0">
                    <div class="inv-table-responsive">
                        <table class="table table-sm table-bordered mb-0 inv-product-rows">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end">Quantity</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($released as $row): ?>
                                <tr style="background-color: cornsilk;">
                                    <td><?= esc($row['product_name'] ?? '-') ?></td>
                                    <td><?= esc($row['brand_name'] ?? '-') ?></td>
                                    <td><?= esc($row['size_name'] ?? '-') ?></td>
                                    <td><?= esc($row['model_name'] ?? '-') ?></td>
                                    <td class="text-end fw-semibold"><?= esc($row['assigned'] ?? 0) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Pending Assignments (editable) -->
            <div class="inv-form-card" style="border-color: #fde68a;">
                <div class="inv-form-card-head" style="background: #d97706;">
                    <i class="fa-solid fa-clock me-1"></i> Pending Assignment
                </div>
                <div class="inv-form-card-body p-0">
                    <?php if (!empty($pending)): ?>
                    <div class="inv-table-responsive">
                        <table class="table table-sm table-bordered mb-0 inv-product-rows">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Brand</th>
                                    <th>Size</th>
                                    <th>Model</th>
                                    <th class="text-end" style="width:90px">Qty</th>
                                    <th style="width:80px">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending as $row): ?>
                                <tr id="pendingRow_<?= esc($row['id']) ?>">
                                    <td><?= esc($row['product_name'] ?? '-') ?></td>
                                    <td><?= esc($row['brand_name'] ?? '-') ?></td>
                                    <td><?= esc($row['size_name'] ?? '-') ?></td>
                                    <td><?= esc($row['model_name'] ?? '-') ?></td>
                                    <td class="text-end">
                                        <input type="number" name="pending_qty[<?= esc($row['id']) ?>]"
                                               class="form-control form-control-sm inv-input text-center"
                                               min="1" value="<?= esc($row['assigned'] ?? 1) ?>" style="width:70px;display:inline-block;" />
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-single"
                                                data-id="<?= esc($row['id']) ?>" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-muted text-center py-3">No pending assignments.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add New Assignment Rows -->
            <div class="inv-form-card">
                <div class="inv-form-card-head">
                    <i class="fa-solid fa-circle-plus me-1"></i> Add New Assignment
                    <button type="button" id="btnAddRow" class="btn btn-sm btn-outline-light ms-auto">
                        <i class="fa-solid fa-plus me-1"></i> Add Row
                    </button>
                </div>
                <div class="inv-form-card-body p-0">
                    <form id="addAssignmentForm">
                        <input type="hidden" name="lead_id" value="<?= esc($lead_id) ?>" />
                        <div class="inv-table-responsive">
                            <table class="table table-sm table-bordered mb-0 inv-product-rows" id="addRowTable">
                                <thead>
                                    <tr>
                                        <th style="width:40px">#</th>
                                        <th>Product <span class="text-danger">*</span></th>
                                        <th>Brand <span class="text-danger">*</span></th>
                                        <th>Size <span class="text-danger">*</span></th>
                                        <th>Model <span class="text-danger">*</span></th>
                                        <th class="text-end" style="width:80px">Available</th>
                                        <th style="width:80px">Qty <span class="text-danger">*</span></th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="addRowBody">
                                    <!-- Dynamic rows added by JS -->
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3 text-end">
                            <button type="submit" id="btnSaveNew" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Assignments
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>

<?php echo $phptojs ?? ''; ?>

<script>
var products = <?= json_encode($products ?? []) ?>;
var leadId   = <?= (int) $lead_id ?>;
var action   = "<?= esc($action ?? 'edit') ?>";

var deleteAssignmentUrl = "<?= site_url('inventory/assignment') ?>";
var saveAssignmentUrl   = "<?= site_url('inventory/assign/customer/save') ?>";
var cascadingUrl        = "<?= site_url('inventory/product-cascading') ?>";
var availableQtyUrl     = "<?= site_url('inventory/available-quantity') ?>";
var allocatedUrl        = "<?= site_url('inventory/allocated') ?>";

$(document).ready(function () {
    var csrfName = $('meta[name="csrf-token-name"]').attr('content');
    var csrfHash = $('meta[name="csrf-token-value"]').attr('content');
    var rowIndex = 0;

    // ── Build product options ──
    function buildProductOptions() {
        var opts = '<option value="">-- Product --</option>';
        $.each(products, function (pid, p) {
            opts += '<option value="' + pid + '">' + (p.name || p) + '</option>';
        });
        return opts;
    }

    // ── Cascading bindings ──
    function bindCascading(idx) {
        var pfx = '#new_';
        $(pfx + 'product_' + idx).on('change', function () {
            var pid = $(this).val();
            var $b = $(pfx + 'brand_' + idx).prop('disabled', true).html('<option value="">-- Brand --</option>');
            $(pfx + 'size_' + idx).prop('disabled', true).html('<option value="">-- Size --</option>');
            $(pfx + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(pfx + 'avail_' + idx).text('-');
            if (!pid) return;
            var d = {}; d[csrfName] = csrfHash; d.product_id = pid; d.type = 'brand';
            $.post(cascadingUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $.each(r.data || [], function (i, v) { $b.append('<option value="' + v.id + '">' + v.name + '</option>'); });
                $b.prop('disabled', false);
            }, 'json');
        });

        $(pfx + 'brand_' + idx).on('change', function () {
            var bid = $(this).val();
            var $s = $(pfx + 'size_' + idx).prop('disabled', true).html('<option value="">-- Size --</option>');
            $(pfx + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(pfx + 'avail_' + idx).text('-');
            if (!bid) return;
            var d = {}; d[csrfName] = csrfHash; d.brand_id = bid; d.product_id = $(pfx + 'product_' + idx).val(); d.type = 'size';
            $.post(cascadingUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $.each(r.data || [], function (i, v) { $s.append('<option value="' + v.id + '">' + v.name + '</option>'); });
                $s.prop('disabled', false);
            }, 'json');
        });

        $(pfx + 'size_' + idx).on('change', function () {
            var sid = $(this).val();
            var $m = $(pfx + 'model_' + idx).prop('disabled', true).html('<option value="">-- Model --</option>');
            $(pfx + 'avail_' + idx).text('-');
            if (!sid) return;
            var d = {}; d[csrfName] = csrfHash; d.size_id = sid; d.brand_id = $(pfx + 'brand_' + idx).val(); d.product_id = $(pfx + 'product_' + idx).val(); d.type = 'model';
            $.post(cascadingUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $.each(r.data || [], function (i, v) { $m.append('<option value="' + v.id + '">' + v.name + '</option>'); });
                $m.prop('disabled', false);
            }, 'json');
        });

        $(pfx + 'model_' + idx).on('change', function () {
            var mid = $(this).val();
            if (!mid) { $(pfx + 'avail_' + idx).text('-'); return; }
            var d = {}; d[csrfName] = csrfHash;
            d.product_id = $(pfx + 'product_' + idx).val();
            d.brand_id   = $(pfx + 'brand_' + idx).val();
            d.size_id    = $(pfx + 'size_' + idx).val();
            d.model_id   = mid;
            $.post(availableQtyUrl, d, function (r) {
                if (r.csrf_hash) csrfHash = r.csrf_hash;
                $(pfx + 'avail_' + idx).text(r.available_qty ?? 0);
            }, 'json');
        });
    }

    // ── Add Row ──
    $('#btnAddRow').on('click', function () {
        rowIndex++;
        var idx = rowIndex;
        var row = '<tr id="newRow_' + idx + '">';
        row += '<td>' + idx + '</td>';
        row += '<td><select name="new_product_id[' + idx + ']" id="new_product_' + idx + '" class="form-select form-select-sm inv-input">' + buildProductOptions() + '</select></td>';
        row += '<td><select name="new_brand_id[' + idx + ']" id="new_brand_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Brand --</option></select></td>';
        row += '<td><select name="new_size_id[' + idx + ']" id="new_size_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Size --</option></select></td>';
        row += '<td><select name="new_model_id[' + idx + ']" id="new_model_' + idx + '" class="form-select form-select-sm inv-input" disabled><option value="">-- Model --</option></select></td>';
        row += '<td class="text-end fw-semibold" id="new_avail_' + idx + '">-</td>';
        row += '<td><input type="number" name="new_qty[' + idx + ']" class="form-control form-control-sm inv-input text-center" min="1" value="1" /></td>';
        row += '<td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-new" data-idx="' + idx + '"><i class="fa-solid fa-xmark"></i></button></td>';
        row += '</tr>';
        $('#addRowBody').append(row);
        bindCascading(idx);
    });

    $(document).on('click', '.btn-remove-new', function () {
        $('#newRow_' + $(this).data('idx')).remove();
    });

    // ── Delete Single Pending Assignment ──
    $(document).on('click', '.btn-delete-single', function () {
        var id = $(this).data('id');
        if (!confirm('Are you sure you want to delete this assignment?')) return;
        var data = {};
        data[csrfName] = csrfHash;
        $.ajax({
            url: deleteAssignmentUrl + '/' + id + '/delete',
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                if (res.status === 'success') {
                    $('#pendingRow_' + id).fadeOut(300, function () { $(this).remove(); });
                    toastr.success(res.message || 'Assignment deleted.');
                } else {
                    toastr.error(res.message || 'Failed to delete.');
                }
            },
            error: function () { toastr.error('An error occurred.'); }
        });
    });

    // ── Save New Assignments ──
    $('#addAssignmentForm').on('submit', function (e) {
        e.preventDefault();
        var formData = new FormData(this);
        formData.append(csrfName, csrfHash);

        // Include pending qty updates
        $('input[name^="pending_qty"]').each(function () {
            formData.append($(this).attr('name'), $(this).val());
        });

        $('#btnSaveNew').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
        $.ajax({
            url: saveAssignmentUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                if (res.status === 'success') {
                    toastr.success(res.message || 'Assignments saved.');
                    setTimeout(function () { window.location.href = allocatedUrl; }, 1000);
                } else {
                    toastr.error(res.message || 'Save failed.');
                    $('#btnSaveNew').prop('disabled', false).html('<i class="fa-solid fa-floppy-disk me-1"></i> Save Assignments');
                }
            },
            error: function () {
                toastr.error('An error occurred.');
                $('#btnSaveNew').prop('disabled', false).html('<i class="fa-solid fa-floppy-disk me-1"></i> Save Assignments');
            }
        });
    });
});
</script>

<script src="<?= base_url('public/assets/js/inventory/assign-form.js'); ?>"></script>

<?php echo $this->endSection();?>
