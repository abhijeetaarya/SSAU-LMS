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
                    <small class="text-muted"><?= $action === 'Edit' ? 'Update existing invoice' : 'Create a new supplier invoice' ?></small>
                </div>
                <div>
                    <a href="<?= site_url('inventory/invoice') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <!-- Invoice Form -->
            <form id="invoiceForm" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="<?= esc($action) ?>" />
                <input type="hidden" name="id" id="invoiceId" value="<?= esc($invoice['id'] ?? '') ?>" />

                <!-- Card 1: Invoice Details -->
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
                                    <option value="<?= esc($s['id']) ?>" <?= (!empty($invoice) && $invoice['supplier_id'] == $s['id']) ? 'selected' : '' ?>><?= esc($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12 col-md-4 col-lg-3">
                                <label class="inv-lbl">Invoice No <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_no" id="invoice_no" class="form-control form-control-sm inv-input"
                                       value="<?= esc($invoice['invoice_no'] ?? '') ?>" placeholder="Invoice number" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-3">
                                <label class="inv-lbl">Invoice Date <span class="text-danger">*</span></label>
                                <input type="text" name="invoice_date" id="invoice_date" class="form-control form-control-sm inv-input js-date"
                                       value="<?= esc($invoice['invoice_date'] ?? '') ?>" placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-6 col-md-4 col-lg-3">
                                <label class="inv-lbl">Stock In Date <span class="text-danger">*</span></label>
                                <input type="text" name="stock_in_date" id="stock_in_date" class="form-control form-control-sm inv-input js-date"
                                       value="<?= esc($invoice['stock_in_date'] ?? '') ?>" placeholder="Select date" required />
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Product Lines -->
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

                <!-- Card 3: Totals Bar -->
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

                <!-- Card 4: File Upload -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-paperclip"></i> Attachments
                    </div>
                    <div class="inv-form-card-body">
                        <?php if (!empty($invoice['files'])): ?>
                        <div class="mb-3" id="existingFilesList">
                            <label class="inv-lbl">Existing Files</label>
                            <?php foreach ($invoice['files'] as $file): ?>
                            <div class="d-flex align-items-center gap-2 p-2 mb-1 rounded" style="background:#f3f4f6" data-file-id="<?= esc($file['id']) ?>">
                                <i class="fa fa-file text-muted"></i>
                                <a href="<?= esc($file['fileurl'] ?? '#') ?>" target="_blank" class="text-decoration-none flex-grow-1"><?= esc($file['filename']) ?></a>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-delete-file" data-id="<?= esc($file['id']) ?>" title="Remove file">
                                    <i class="fa fa-times"></i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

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

                <!-- Card 5: Remarks -->
                <div class="inv-form-card">
                    <div class="inv-form-card-head">
                        <i class="fa fa-comment-o"></i> Remarks
                    </div>
                    <div class="inv-form-card-body">
                        <textarea name="remarks" id="remarks" class="form-control form-control-sm inv-input" rows="3"
                                  placeholder="Optional remarks"><?= esc($invoice['remarks'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Submit / Cancel -->
                <div class="d-flex justify-content-end gap-2 mt-2">
                    <a href="<?= site_url('inventory/invoice') ?>" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" id="btnSubmit" class="btn btn-primary">
                        <i class="fa fa-save me-1"></i> <?= $action === 'Edit' ? 'Update Invoice' : 'Save Invoice' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.productsData  = <?= json_encode($products ?? []) ?>;
window.suppliersData = <?= json_encode($suppliers ?? []) ?>;
window.invoiceData   = <?= json_encode($invoice ?? null) ?>;
window.formAction    = "<?= esc($action) ?>";

window.invoiceUrls = {
    store:         "<?= site_url('inventory/invoice/store') ?>",
    update:        "<?= site_url('inventory/invoice/' . ($invoice['id'] ?? 0) . '/update') ?>",
    deleteProduct: "<?= site_url('inventory/invoice/product') ?>",
    deleteFile:    "<?= site_url('inventory/invoice/file') ?>",
    list:          "<?= site_url('inventory/invoice') ?>"
};
</script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/invoice-form.js'); ?>"></script>

<?php echo $this->endSection();?>
