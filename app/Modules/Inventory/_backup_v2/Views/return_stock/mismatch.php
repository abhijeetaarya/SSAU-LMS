<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Page Header -->
    <div class="inv-page-header">
        <div>
            <h5><?= esc($title) ?></h5>
            <small class="text-muted"><?= esc($sub_title ?? 'Stock Mismatch') ?></small>
        </div>
        <div>
            <a href="<?= site_url('inventory') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fa fa-arrow-left me-1"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Info Alert -->
    <div class="alert alert-warning d-flex align-items-start mb-3" role="alert">
        <i class="fa fa-exclamation-triangle me-2 mt-1"></i>
        <div>
            These customers have a mismatch between sold products and assigned/installed stock.
            Use the <strong>Return</strong> action to reconcile the differences.
        </div>
    </div>

    <!-- DataTable -->
    <div class="inv-form-card">
        <div class="inv-form-card-body p-0">
            <div class="table-responsive">
                <table id="mismatchTable" class="table table-sm table-striped mb-0 inv-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th style="width:80px">Action</th>
                            <th>Ref No</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Address</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
var mismatchListUrl = "<?= site_url('inventory/mismatch/list') ?>";
var returnStockUrl  = "<?= site_url('inventory/return') ?>";
</script>
<script src="<?= base_url('public/assets/js/inventory/core.js'); ?>"></script>
<script src="<?= base_url('public/assets/js/inventory/stock-release.js'); ?>"></script>

<?php echo $this->endSection();?>
