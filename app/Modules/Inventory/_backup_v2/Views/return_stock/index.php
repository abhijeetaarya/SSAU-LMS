<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="inv-form-card text-center py-5 px-3">
                <div style="width:72px;height:72px;border-radius:16px;background:linear-gradient(135deg,#f59e0b,#fbbf24);display:inline-flex;align-items:center;justify-content:center;margin-bottom:1.25rem;box-shadow:0 6px 20px rgba(245,158,11,.22);">
                    <i class="fa fa-undo" style="font-size:1.75rem;color:#fff;"></i>
                </div>
                <h4 class="mb-2"><?= esc($title) ?></h4>
                <p class="text-muted mb-4" style="max-width:400px;margin:0 auto;">
                    Select a customer from the Allocated Stock page to begin processing a stock return.
                </p>
                <a href="<?= site_url('inventory/allocated') ?>" class="btn btn-primary">
                    <i class="fa fa-share me-1"></i> Go to Allocated Stock
                </a>
            </div>
        </div>
    </div>
</div>

<?php echo $this->endSection();?>
