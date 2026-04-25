<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0"><i class="fas fa-file-invoice-dollar text-danger me-2"></i>HP Invoices</h5>
        <div class="d-flex gap-2">
            <?php if (auth()->user()->can('heatpump.invoice.manage')): ?>
            <button class="btn btn-sm btn-primary" id="btnAddInvoice"><i class="fas fa-plus me-1"></i> Add Invoice</button>
            <?php endif; ?>
            <a href="<?= base_url('hp/invoice/export') ?>" class="btn btn-sm btn-outline-success" id="btnExport"><i class="fas fa-download me-1"></i> Export</a>
        </div>
    </div>

    <!-- Summary cards -->
    <div class="row g-2 mb-3" id="summaryCards"></div>

    <!-- Type tabs -->
    <ul class="nav nav-tabs mb-3" id="invoiceTabs">
        <li class="nav-item"><a class="nav-link active" href="#" data-type="">All</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-type="Plumber">Plumber</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-type="Electrician">Electrician</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-type="Product">Product</a></li>
        <li class="nav-item"><a class="nav-link" href="#" data-type="Other">Other</a></li>
    </ul>

    <!-- Filters -->
    <div class="d-flex gap-2 mb-3 flex-wrap">
        <select id="filterStatus" class="form-select form-select-sm" style="width:130px">
            <option value="">All Status</option>
            <option value="New">New</option>
            <option value="Partial paid">Partial Paid</option>
            <option value="Paid">Paid</option>
            <option value="Overdue">Overdue</option>
        </select>
        <select id="filterVerified" class="form-select form-select-sm" style="width:130px">
            <option value="">Verified</option>
            <option value="1">Verified</option>
            <option value="0">Not Verified</option>
        </select>
        <input type="date" id="filterDateFrom" class="form-control form-control-sm" style="width:140px" placeholder="From">
        <input type="date" id="filterDateTo" class="form-control form-control-sm" style="width:140px" placeholder="To">
    </div>

    <!-- DataTable -->
    <div class="card">
        <div class="card-body p-0">
            <table id="hpInvoiceTable" class="table table-sm table-hover w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th></th>
                        <th>Lead</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Invoice #</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Paid</th>
                        <th>Verified</th>
                        <th>Plumber</th>
                        <th>Electrician</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Invoice Form Offcanvas -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="invoiceFormOffcanvas" style="width:50%">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold" id="invoiceFormTitle">Add Invoice</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body" id="invoiceFormBody"></div>
</div>

<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Invoice Payments</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="paymentModalBody"></div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/js/datatable-helper.js'); ?>"></script>
<script>
$(function(){
    const BASE = '<?= site_url("hp/invoice") ?>';
    let activeType = '';
    let invoiceDT  = null;

    function initDT() {
        if (invoiceDT) invoiceDT.destroy();

        invoiceDT = AppDataTable.init('#hpInvoiceTable', {
            processing: true, serverSide: true, scrollX: true,
            ajax: {
                url: BASE + '/datatable', type: 'POST',
                data: function(d) {
                    d.invoice_type = activeType;
                    d.status       = $('#filterStatus').val();
                    d.is_verified  = $('#filterVerified').val();
                    d.date_from    = $('#filterDateFrom').val();
                    d.date_to      = $('#filterDateTo').val();
                }
            },
            columns: [
                { data: null, orderable: false, searchable: false, className: 'text-center', width: '30px',
                  render: (d,t,r,m) => m.row + m.settings._iDisplayStart + 1 },
                { data: 'actions', orderable: false, searchable: false, width: '40px',
                  render: function(data) {
                    if (!data || !data.length) return '';
                    let h = '<div class="dropdown"><button class="btn btn-xs btn-icon btn-text-secondary dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button><ul class="dropdown-menu">';
                    data.forEach(a => h += '<li><a class="dropdown-item small inv-action" href="javascript:void(0)" data-action="'+a.key+'"><i class="'+a.icon+' me-2"></i>'+a.label+'</a></li>');
                    return h + '</ul></div>';
                  }},
                { data: 'lead_id', name: 'i.lead_id' },
                { data: 'customer_name', name: 'customer_name' },
                { data: 'invoice_type', name: 'i.invoice_type' },
                { data: 'invoice_no', name: 'i.invoice_no' },
                { data: 'amount_inc_gst', name: 'i.amount_inc_gst' },
                { data: 'invoice_date', name: 'i.invoice_date' },
                { data: 'due_date', name: 'i.due_date' },
                { data: 'status', name: 'i.status' },
                { data: 'total_paid', name: 'total_paid', orderable: false },
                { data: 'is_verified', name: 'i.is_verified' },
                { data: 'plumber_name', name: 'plumber_name', defaultContent: '' },
                { data: 'electrician_name', name: 'electrician_name', defaultContent: '' },
            ],
            order: [[2, 'desc']],
        });
    }

    initDT();
    loadSummary();

    // Tabs
    $('#invoiceTabs .nav-link').on('click', function(e) {
        e.preventDefault();
        $('#invoiceTabs .nav-link').removeClass('active');
        $(this).addClass('active');
        activeType = $(this).data('type');
        invoiceDT.ajax.reload();
    });

    // Filters
    $('#filterStatus, #filterVerified, #filterDateFrom, #filterDateTo').on('change', function() {
        invoiceDT.ajax.reload();
    });

    // Summary
    function loadSummary() {
        $.post(BASE + '/summary', function(res) {
            if (res.error !== 'No' || !res.data) return;
            let html = '';
            let grandTotal = 0, grandPaid = 0;
            res.data.forEach(t => {
                grandTotal += parseFloat(t.total_amount || 0);
                grandPaid += parseFloat(t.total_paid_amount || 0);
            });
            html += '<div class="col-md-3"><div class="card bg-label-primary text-center p-2"><div style="font-size:.7rem;font-weight:600">Total Invoiced</div><div class="fw-bold">$'+grandTotal.toLocaleString(undefined,{minimumFractionDigits:2})+'</div></div></div>';
            html += '<div class="col-md-3"><div class="card bg-label-success text-center p-2"><div style="font-size:.7rem;font-weight:600">Total Paid</div><div class="fw-bold">$'+grandPaid.toLocaleString(undefined,{minimumFractionDigits:2})+'</div></div></div>';
            html += '<div class="col-md-3"><div class="card bg-label-warning text-center p-2"><div style="font-size:.7rem;font-weight:600">Balance</div><div class="fw-bold">$'+(grandTotal-grandPaid).toLocaleString(undefined,{minimumFractionDigits:2})+'</div></div></div>';
            html += '<div class="col-md-3"><div class="card bg-label-info text-center p-2"><div style="font-size:.7rem;font-weight:600">Types</div><div class="fw-bold">'+res.data.length+'</div></div></div>';
            $('#summaryCards').html(html);
        });
    }

    // Add invoice
    $('#btnAddInvoice').on('click', function() {
        $('#invoiceFormTitle').text('Add Invoice');
        $.post(BASE + '/form', {}, function(html) {
            $('#invoiceFormBody').html(html);
            new bootstrap.Offcanvas('#invoiceFormOffcanvas').show();
        });
    });

    // Row actions
    $(document).on('click', '.inv-action', function() {
        const action = $(this).data('action');
        const row    = $(this).closest('tr');
        const data   = invoiceDT.row(row).data();
        const id     = data._id || data.id;

        switch(action) {
            case 'edit':
                $('#invoiceFormTitle').text('Edit Invoice');
                $.post(BASE + '/form', { invoice_id: id }, function(html) {
                    $('#invoiceFormBody').html(html);
                    new bootstrap.Offcanvas('#invoiceFormOffcanvas').show();
                });
                break;
            case 'payment':
                $.post(BASE + '/payment-form', { invoice_id: id }, function(html) {
                    $('#paymentModalBody').html(html);
                    new bootstrap.Modal('#paymentModal').show();
                });
                break;
            case 'verify':
                $.post(BASE + '/verify', { invoice_id: id }, function(res) {
                    if (res.error === 'No') { toastr.success(res.message); invoiceDT.ajax.reload(null, false); }
                    else toastr.error(res.message);
                });
                break;
            case 'delete':
                if (!confirm('Delete this invoice?')) return;
                $.post(BASE + '/delete', { invoice_id: id }, function(res) {
                    if (res.error === 'No') { toastr.success(res.message); invoiceDT.ajax.reload(null, false); loadSummary(); }
                    else toastr.error(res.message);
                });
                break;
        }
    });

    // Save invoice form
    $(document).on('submit', '#hpInvoiceForm', function(e) {
        e.preventDefault();
        $.post(BASE + '/save', $(this).serialize(), function(res) {
            if (res.error === 'No') {
                toastr.success(res.message);
                bootstrap.Offcanvas.getInstance('#invoiceFormOffcanvas')?.hide();
                invoiceDT.ajax.reload(null, false);
                loadSummary();
            } else {
                toastr.error(Object.values(res.errors || {}).join('<br>') || res.message);
            }
        });
    });

    // Record payment
    $(document).on('submit', '#hpPaymentForm', function(e) {
        e.preventDefault();
        $.post(BASE + '/record-payment', $(this).serialize(), function(res) {
            if (res.error === 'No') {
                toastr.success(res.message);
                bootstrap.Modal.getInstance('#paymentModal')?.hide();
                invoiceDT.ajax.reload(null, false);
                loadSummary();
            } else toastr.error(res.message);
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
