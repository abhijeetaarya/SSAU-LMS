<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/libs/flatpickr/flatpickr.css");?>" />

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row gy-4">
        <div class="col-12">
            <!-- Page Header -->
            <div class="inv-page-header">
                <div>
                    <h5><?= esc($title) ?></h5>
                    <small class="text-muted">Direct stock entry assigned to a specific customer</small>
                </div>
                <div>
                    <a href="<?= site_url('inventory/invoice') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <!-- Individual Invoice Form -->
            <form id="individualInvoiceForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="Add" />
                <input type="hidden" name="lead_id" id="lead_id" value="" />

                <!-- Card 1: Customer Search -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-user"></i> Customer
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="inv-lbl">Search Customer <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="text" id="customerSearch" class="form-control form-control-sm inv-input"
                                           placeholder="Type customer name, email or phone..." autocomplete="off" />
                                    <div class="inv-search-results" id="customerSearchResults" style="display:none; position:absolute; top:100%; left:0; right:0; z-index:100;"></div>
                                </div>
                                <div class="invalid-feedback" id="error_lead_id"></div>

                                <div class="inv-customer-card mt-2" id="selectedCustomerBox" style="display:none">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <div class="cust-name" id="selCustName"></div>
                                            <div class="cust-detail" id="selCustDetail"></div>
                                        </div>
                                        <button type="button" class="btn btn-xs btn-outline-danger" id="btnClearCustomer">
                                            <i class="fa fa-times"></i> Clear
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Invoice Details -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-file-text-o"></i> Invoice Details
                    </div>
                    <div class="inv-form-card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="inv-lbl">Supplier <span class="text-danger">*</span></label>
                                <select name="supplier_id" id="supplier_id" class="form-select form-select-sm inv-input" required>
                                    <option value="">--- Select Supplier ---</option>
                                    <?php foreach ($suppliers ?? [] as $s): ?>
                                    <option value="<?= esc($s['id']) ?>"><?= esc($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="inv-lbl">Invoice No <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_no" id="invoice_no" class="form-control form-control-sm inv-input"
                                       placeholder="Invoice number" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-3">
                                <label class="inv-lbl">Invoice Date <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_date" id="invoice_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-3">
                                <label class="inv-lbl">Stock In Date <span class="text-danger">*</span></label>
                                <input type="text" name="stock_in_date" id="stock_in_date" class="form-control form-control-sm inv-input js-date"
                                       placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Product Lines -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-cubes"></i> Products
                        <button type="button" id="btnAddRow" class="btn btn-sm btn-light ms-auto">
                            <i class="fa fa-plus me-1"></i> Add Row
                        </button>
                    </div>
                    <div class="inv-form-card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 inv-product-rows" id="productRowsTable">
                                <thead>
                                    <tr>
                                        <th style="width:30px">#</th>
                                        <th>Product</th>
                                        <th>Brand</th>
                                        <th>Size</th>
                                        <th>Model</th>
                                        <th style="width:80px">Qty</th>
                                        <th style="width:100px">Unit Price</th>
                                        <th style="width:80px">GST</th>
                                        <th style="width:110px">Line Total</th>
                                        <th style="width:40px"></th>
                                    </tr>
                                </thead>
                                <tbody id="productRowsBody">
                                    <!-- Dynamic rows inserted by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Totals Bar -->
                <div class="inv-form-card">
                    <div class="inv-form-card-body">
                        <div class="d-flex flex-wrap gap-3 align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span class="inv-lbl mb-0">Invoice Amount:</span>
                                <span class="fw-bold" id="dispInvoiceAmount">$0.00</span>
                                <input type="hidden" name="invoice_amount" id="invoice_amount" value="0" />
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="inv-lbl mb-0">GST (10%):</span>
                                <span class="fw-bold" id="dispGstAmount">$0.00</span>
                                <input type="hidden" name="gst_amount" id="gst_amount" value="0" />
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="inv-lbl mb-0 fw-bold">Total Amount:</span>
                                <span class="fw-bold text-primary fs-5" id="dispTotalAmount">$0.00</span>
                                <input type="hidden" name="total_amount" id="total_amount" value="0" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 5: File Upload -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-paperclip"></i> Attachments
                    </div>
                    <div class="inv-form-card-body">
                        <div class="inv-file-drop" id="fileDropZone">
                            <i class="fa fa-cloud-upload"></i>
                            <div class="drop-text">Drag & drop files here or click to browse</div>
                            <div class="drop-hint">PDF, JPG, PNG (max 10MB each)</div>
                            <input type="file" name="files[]" id="fileInput" multiple class="d-none"
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" />
                        </div>
                        <div id="filePreviewList" class="mt-2"></div>
                    </div>
                </div>

                <!-- Card 6: Remarks -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-comment-o"></i> Remarks
                    </div>
                    <div class="inv-form-card-body">
                        <textarea name="remarks" id="remarks" class="form-control form-control-sm inv-input" rows="3"
                                  placeholder="Optional remarks"></textarea>
                    </div>
                </div>

                <!-- Submit / Cancel -->
                <div class="d-flex justify-content-end gap-2 mt-2">
                    <a href="<?= site_url('inventory/invoice') ?>" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" id="btnSubmit" class="btn btn-primary">
                        <i class="fa fa-save me-1"></i> Save Individual Invoice
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.productsData = <?= json_encode($products ?? []) ?>;
window.invoiceData  = null;
window.formAction   = "Add";

window.invoiceUrls = {
    store:         "<?= site_url('inventory/invoice/store-individual') ?>",
    update:        "",
    deleteProduct: "<?= site_url('inventory/invoice/product') ?>",
    deleteFile:    "<?= site_url('inventory/invoice/file') ?>",
    list:          "<?= site_url('inventory/invoice') ?>"
};

var searchCustomerUrl = "<?= site_url('inventory/search-customers') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/invoice-form.js'); ?>"></script>

<script>
(function () {
    'use strict';

    var searchTimer = null;

    $(document).ready(function () {
        initCustomerSearch();
        initIndividualFormSubmit();
    });

    // ── Customer AJAX Search ────────────────────────
    function initCustomerSearch() {
        $('#customerSearch').on('keyup', function () {
            var q = $(this).val().trim();
            clearTimeout(searchTimer);

            if (q.length < 2) {
                $('#customerSearchResults').hide().html('');
                return;
            }

            searchTimer = setTimeout(function () {
                INV.post(searchCustomerUrl, { q: q }, {
                    success: function (res) {
                        var $results = $('#customerSearchResults').html('');

                        if (!res.customers || !res.customers.length) {
                            $results.html('<div class="inv-search-item text-muted">No customers found</div>').show();
                            return;
                        }

                        $.each(res.customers, function (i, c) {
                            var html = '<div class="inv-search-item" data-id="' + c.id + '" '
                                + 'data-name="' + escHtml(c.name) + '" '
                                + 'data-email="' + escHtml(c.email || '') + '" '
                                + 'data-phone="' + escHtml(c.phone || '') + '" '
                                + 'data-address="' + escHtml(c.address || '') + '">'
                                + '<div class="fw-bold">' + escHtml(c.name) + '</div>'
                                + '<div class="text-muted" style="font-size:.78rem">'
                                + escHtml(c.email || '') + ' | ' + escHtml(c.phone || '') + '</div>'
                                + '</div>';
                            $results.append(html);
                        });

                        $results.show();
                    }
                });
            }, 300);
        });

        // Select customer
        $(document).on('click', '#customerSearchResults .inv-search-item', function () {
            var id      = $(this).data('id');
            var name    = $(this).data('name');
            var email   = $(this).data('email');
            var phone   = $(this).data('phone');
            var address = $(this).data('address');

            $('#lead_id').val(id);
            $('#customerSearch').val('').hide();
            $('#customerSearchResults').hide().html('');

            $('#selCustName').text(name);
            var detail = [email, phone, address].filter(Boolean).join(' | ');
            $('#selCustDetail').text(detail);
            $('#selectedCustomerBox').slideDown(200);
            $('#error_lead_id').html('');
        });

        // Clear customer
        $('#btnClearCustomer').on('click', function () {
            $('#lead_id').val('');
            $('#selectedCustomerBox').slideUp(200);
            $('#customerSearch').show().val('').focus();
        });

        // Hide search results on outside click
        $(document).on('click', function (e) {
            if (!$(e.target).closest('#customerSearch, #customerSearchResults').length) {
                $('#customerSearchResults').hide();
            }
        });
    }

    // ── Override Form Submission for Individual ──────
    function initIndividualFormSubmit() {
        $('#individualInvoiceForm').on('submit', function (e) {
            e.preventDefault();
            INV.clearErrors();

            // Validate customer selected
            if (!$('#lead_id').val()) {
                $('#error_lead_id').text('Please select a customer.').show();
                INV.toast('Please select a customer.', 'warning');
                return;
            }

            // Validate at least one product row
            if ($('#productRowsBody .inv-product-row').length === 0) {
                INV.toast('Please add at least one product row.', 'warning');
                return;
            }

            // Validate required fields
            var valid = true;
            $('#individualInvoiceForm [required]').each(function () {
                if (!$(this).val()) {
                    $(this).addClass('is-invalid');
                    valid = false;
                }
            });

            if (!valid) {
                INV.toast('Please fill in all required fields.', 'warning');
                return;
            }

            var $btn = $('#btnSubmit');
            INV.btnLoading($btn, true);

            var formData = new FormData(this);

            INV.postForm(window.invoiceUrls.store, formData, {
                success: function (res) {
                    if (res.error === 'No') {
                        INV.toast(res.msg || 'Invoice saved successfully.', 'success');
                        setTimeout(function () {
                            window.location.href = window.invoiceUrls.list;
                        }, 1000);
                    } else {
                        if (res.errors) INV.showErrors(res.errors);
                        if (res.msg) INV.toast(res.msg, 'error');
                    }
                },
                complete: function () {
                    INV.btnLoading($btn, false);
                }
            });
        });
    }

})();
</script>

<?php echo $this->endSection();?>
