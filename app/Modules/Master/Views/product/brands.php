<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<style>
.product-group { margin-bottom: 24px; }
.product-group-title {
    font-size: .82rem; font-weight: 700; color: #1d4ed8;
    text-transform: uppercase; letter-spacing: .5px;
    padding: 6px 14px; background: #eff6ff; border-radius: 8px;
    display: inline-block; margin-bottom: 12px;
}
.brand-row {
    display: flex; align-items: center; gap: 12px;
    padding: 10px 14px;
    border: 1px solid #f2f4f7;
    border-radius: 8px;
    margin-bottom: 6px;
    background: #fff;
    transition: box-shadow .12s;
}
.brand-row:hover { box-shadow: 0 2px 8px rgba(0,0,0,.05); border-color: #e5e7eb; }
.brand-row .b-avatar {
    width: 36px; height: 36px; border-radius: 8px;
    background: #f2f4f7; color: #475467;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .75rem; flex-shrink: 0; overflow: hidden;
}
.brand-row .b-avatar img { width: 36px; height: 36px; object-fit: contain; }
.brand-row .b-name { font-weight: 600; font-size: .85rem; color: #101828; }
.brand-row .b-meta { display: flex; gap: 16px; flex-wrap: wrap; flex: 1; }
.brand-row .b-field { font-size: .78rem; color: #667085; display: flex; align-items: center; gap: 4px; }
.brand-row .b-field a { color: #1d4ed8; text-decoration: none; }
.brand-row .b-field a:hover { text-decoration: underline; }
.brand-row .b-field .empty { color: #d0d5dd; font-style: italic; }
.brand-row .b-edit {
    flex-shrink: 0; padding: 5px 12px; border-radius: 6px; font-size: .73rem; font-weight: 600;
    border: 1px solid #d0d5dd; background: #fff; color: #344054; cursor: pointer; transition: all .12s;
}
.brand-row .b-edit:hover { background: #f2f4f7; }
@media (max-width: 767px) {
    .brand-row { flex-wrap: wrap; }
    .brand-row .b-meta { flex-direction: column; gap: 4px; }
}
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0"><?= esc($title) ?></h5>
            <small class="text-muted"><?= count($brands) ?> brands across <?= count($products) ?> products</small>
        </div>
        <a href="<?= site_url('master/product') ?>" class="btn btn-sm btn-label-secondary" style="border-radius:6px">
            <i class="fas fa-arrow-left me-1"></i> Back to Products
        </a>
    </div>

    <!-- Search -->
    <div class="mb-3">
        <div class="input-group" style="max-width:320px">
            <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted" style="font-size:.78rem"></i></span>
            <input type="text" class="form-control border-start-0" id="brandSearch" placeholder="Search brand..." style="font-size:.85rem">
        </div>
    </div>

    <?php
    // Group brands by product
    $grouped = [];
    foreach ($brands as $b) {
        $pName = $b['product_name'] ?? 'Unknown';
        $grouped[$pName][] = $b;
    }
    ?>

    <?php foreach ($grouped as $productName => $pBrands): ?>
    <div class="product-group">
        <div class="product-group-title"><i class="fas fa-cube me-1"></i> <?= esc($productName) ?> <span style="font-weight:400;opacity:.7">(<?= count($pBrands) ?>)</span></div>

        <?php foreach ($pBrands as $b): ?>
        <div class="brand-row" data-name="<?= strtolower(esc($b['brand'])) ?>">
            <div class="b-avatar">
                <?php if (!empty($b['logo_url'])): ?>
                <img src="<?= esc($b['logo_url']) ?>" alt="">
                <?php else: ?>
                <?= strtoupper(substr($b['brand'] ?? '', 0, 2)) ?>
                <?php endif; ?>
            </div>
            <div class="b-name" style="min-width:140px"><?= esc($b['brand']) ?></div>
            <div class="b-meta">
                <div class="b-field">
                    <i class="fas fa-globe" style="color:#3b82f6;font-size:.7rem"></i>
                    <?php if (!empty($b['manufacturer_url'])): ?>
                    <a href="<?= esc($b['manufacturer_url']) ?>" target="_blank"><?= esc(parse_url($b['manufacturer_url'], PHP_URL_HOST) ?: $b['manufacturer_url']) ?></a>
                    <?php else: ?>
                    <span class="empty">No URL</span>
                    <?php endif; ?>
                </div>
                <div class="b-field">
                    <i class="fas fa-phone-alt" style="color:#10b981;font-size:.7rem"></i>
                    <?php if (!empty($b['manufacturer_contact_no'])): ?>
                    <a href="tel:<?= esc($b['manufacturer_contact_no']) ?>"><?= esc($b['manufacturer_contact_no']) ?></a>
                    <?php else: ?>
                    <span class="empty">No phone</span>
                    <?php endif; ?>
                </div>
            </div>
            <button class="b-edit edit-brand-btn"
                    data-id="<?= $b['id'] ?>"
                    data-brand="<?= esc($b['brand']) ?>"
                    data-url="<?= esc($b['manufacturer_url'] ?? '') ?>"
                    data-phone="<?= esc($b['manufacturer_contact_no'] ?? '') ?>">
                <i class="fas fa-pencil-alt me-1"></i> Edit
            </button>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editBrandModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered modal-sm">
<div class="modal-content" style="border-radius:12px;overflow:hidden">
    <div class="modal-header py-2" style="background:#f9fafb"><h6 class="modal-title fw-bold mb-0" id="editModalTitle">Edit Brand</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="hidden" id="editBrandId">
        <div class="mb-3">
            <label class="form-label" style="font-size:.78rem"><i class="fas fa-globe me-1 text-primary"></i> Manufacturer URL</label>
            <input type="url" class="form-control" id="editBrandUrl" placeholder="https://...">
        </div>
        <div class="mb-3">
            <label class="form-label" style="font-size:.78rem"><i class="fas fa-phone-alt me-1 text-success"></i> Contact Number</label>
            <input type="text" class="form-control" id="editBrandPhone" placeholder="1300 xxx xxx">
        </div>
    </div>
    <div class="modal-footer py-2" style="border-top:1px solid #e5e7eb">
        <button class="btn btn-primary btn-sm w-100" id="saveBrandBtn" style="border-radius:6px;padding:8px"><i class="fas fa-save me-1"></i> Save</button>
    </div>
</div></div></div>

<script>
$(function(){
    // Search
    $('#brandSearch').on('input', function(){
        const q = this.value.toLowerCase();
        $('.brand-row').each(function(){
            $(this).toggle($(this).data('name').indexOf(q) !== -1);
        });
        // Hide empty product groups
        $('.product-group').each(function(){
            const visible = $(this).find('.brand-row:visible').length;
            $(this).toggle(visible > 0);
        });
    });

    // Edit
    $(document).on('click', '.edit-brand-btn', function(){
        $('#editBrandId').val($(this).data('id'));
        $('#editModalTitle').text($(this).data('brand'));
        $('#editBrandUrl').val($(this).data('url'));
        $('#editBrandPhone').val($(this).data('phone'));
        new bootstrap.Modal('#editBrandModal').show();
    });

    // Save
    $('#saveBrandBtn').on('click', function(){
        const $btn = $(this).prop('disabled',true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
        appAjax({
            url: '<?= site_url("master/product/brand-save") ?>',
            data: {
                id: $('#editBrandId').val(),
                brand: $('#editModalTitle').text(),
                manufacturer_url: $('#editBrandUrl').val(),
                manufacturer_contact_no: $('#editBrandPhone').val()
            },
            onSuccess: function(res){
                $btn.prop('disabled',false).html('<i class="fas fa-save me-1"></i> Save');
                if(res.error === 'No'){ show_success_alert('Saved', res.message); setTimeout(()=>location.reload(), 600); }
                else showAjaxError('Error', res.message);
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
