<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<style>
.sf-section { margin-bottom: 1rem; }
.sf-section-header { display:flex; align-items:center; padding:10px 16px; background:var(--bs-primary); color:#fff; border-radius:10px 10px 0 0; }
.sf-section-title { font-size:.88rem; font-weight:700; }
.sf-section-title i { margin-right:8px; font-size:.82rem; opacity:.8; }
.sf-section .card { border-radius:0 0 10px 10px; border-top:0; }
.sf-field-label { font-size:.72rem; font-weight:600; color:var(--bs-secondary-color); text-transform:uppercase; letter-spacing:.3px; margin-bottom:2px; }
.sf-field-value { font-size:.85rem; font-weight:500; color:var(--bs-heading-color); }
.sf-skeleton { padding:20px; }
.sf-skeleton .placeholder { display:block; margin-bottom:8px; }
.sf-summary-bar { background:var(--bs-card-bg); border:1px solid var(--bs-border-color); border-radius:10px; padding:12px 16px; margin-bottom:1rem; }
.sf-nav-tabs { display:flex; gap:4px; flex-wrap:wrap; margin-bottom:1rem; }
.sf-nav-tab { font-size:.75rem; font-weight:600; padding:5px 12px; border-radius:6px; background:var(--bs-gray-100); color:var(--bs-secondary-color); cursor:pointer; text-decoration:none; border:1px solid transparent; transition:all .15s; }
.sf-nav-tab:hover { background:var(--bs-primary-bg-subtle); color:var(--bs-primary); }
.sf-nav-tab.active { background:var(--bs-primary); color:#fff; }
.sf-readonly .form-control, .sf-readonly .form-select { pointer-events:none; background:var(--bs-gray-100); }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <!-- Lead summary bar -->
    <div class="sf-summary-bar d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0">
                <i class="fas fa-fire text-danger me-2"></i>
                <?= esc($lead['first_name'] . ' ' . $lead['last_name']) ?>
                <span class="text-muted ms-2" style="font-size:.78rem">#<?= (int)$lead['id'] ?></span>
            </h5>
            <div class="text-muted" style="font-size:.75rem">
                <?= esc($lead['suburb'] ?? '') ?> <?= esc($lead['state'] ?? '') ?>
                &bull; <?= esc($lead['phone_no'] ?? '') ?>
                <?php if (!empty($lead['case_status_name'])): ?>
                &bull; <span class="badge bg-label-primary"><?= esc($lead['case_status_name']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div>
            <a href="<?= base_url('hp/leads') ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Back to Leads
            </a>
        </div>
    </div>

    <!-- Section quick-nav tabs -->
    <div class="sf-nav-tabs">
        <?php foreach ($sections as $key => $sec): ?>
        <a href="#sec_<?= $key ?>" class="sf-nav-tab" data-section="<?= $key ?>">
            <i class="<?= esc($sec['icon']) ?> me-1"></i><?= esc($sec['label']) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Sections (loaded via AJAX) -->
    <?php foreach ($sections as $key => $sec): ?>
    <div class="sf-section <?= $sec['canEdit'] ? '' : 'sf-readonly' ?>" id="sec_<?= $key ?>" data-section="<?= $key ?>" data-can-edit="<?= $sec['canEdit'] ? '1' : '0' ?>">
        <div class="sf-section-header">
            <div class="sf-section-title"><i class="<?= esc($sec['icon']) ?>"></i><?= esc($sec['label']) ?></div>
            <?php if (!$sec['canEdit']): ?>
            <span class="badge bg-light text-dark ms-auto" style="font-size:.65rem"><i class="fas fa-lock me-1"></i>Read-only</span>
            <?php endif; ?>
        </div>
        <div class="card border shadow-sm">
            <div class="card-body sf-section-body" id="body_<?= $key ?>">
                <div class="sf-skeleton">
                    <div class="placeholder-glow">
                        <span class="placeholder col-7 placeholder-sm"></span>
                        <span class="placeholder col-4 placeholder-sm"></span>
                        <span class="placeholder col-5 placeholder-sm"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

</div>

<script>
$(function(){
    const LEAD_ID  = <?= (int) $leadId ?>;
    const BASE_URL = '<?= site_url("hp/salesform") ?>';
    const API_URL  = '<?= site_url("hp/salesform-api") ?>';

    // Load all sections via AJAX
    $('.sf-section').each(function(){
        const $sec = $(this);
        const key  = $sec.data('section');

        $.get(BASE_URL + '/section/' + LEAD_ID + '/' + key, function(res){
            if (res.error === 'No') {
                $('#body_' + key).html(res.html);
            } else {
                $('#body_' + key).html('<div class="text-muted small p-3">' + (res.message || 'Failed to load') + '</div>');
            }
        }).fail(function(){
            $('#body_' + key).html('<div class="text-danger small p-3">Failed to load section</div>');
        });
    });

    // Section nav scroll
    $('.sf-nav-tab').on('click', function(e){
        e.preventDefault();
        const target = $(this).attr('href');
        if ($(target).length) {
            $('html, body').animate({ scrollTop: $(target).offset().top - 80 }, 300);
        }
        $('.sf-nav-tab').removeClass('active');
        $(this).addClass('active');
    });

    // Inline field update (for editable sections)
    $(document).on('change', '.sf-inline-field', function(){
        const $el    = $(this);
        const field  = $el.data('field');
        const value  = $el.val();

        $.post(BASE_URL + '/update-field', {
            lead_id: LEAD_ID,
            field: field,
            value: value,
            <?= csrf_token() ?>: '<?= csrf_hash() ?>'
        }, function(res){
            if (res.error === 'No') {
                $el.addClass('border-success');
                setTimeout(() => $el.removeClass('border-success'), 1500);
            } else {
                toastr.error(res.message || 'Update failed');
            }
        });
    });

    // Section form save
    $(document).on('submit', '.sf-section-form', function(e){
        e.preventDefault();
        const $form = $(this);
        const $btn  = $form.find('[type=submit]');
        $btn.prop('disabled', true);

        $.post(BASE_URL + '/save', $form.serialize() + '&lead_id=' + LEAD_ID, function(res){
            $btn.prop('disabled', false);
            if (res.error === 'No') {
                toastr.success(res.message);
            } else {
                toastr.error(res.message || 'Save failed');
            }
        }).fail(function(){ $btn.prop('disabled', false); });
    });

    // Product cascade
    $(document).on('change', '[name=pid]', function(){
        const pid = $(this).val();
        if (!pid) return;
        $.getJSON(API_URL + '/product-brands/' + pid, function(data){
            let opts = '<option value="">Select Brand</option>';
            data.forEach(b => opts += '<option value="'+b.brand_id+'">'+b.brand+'</option>');
            $('[name=pbid]').html(opts);
            $('[name=psid]').html('<option value="">Select Size</option>');
            $('[name=pmid]').html('<option value="">Select Model</option>');
        });
    });

    $(document).on('change', '[name=pbid]', function(){
        const pid = $('[name=pid]').val(), pbid = $(this).val();
        if (!pid || !pbid) return;
        $.getJSON(API_URL + '/product-sizes/' + pid + '/' + pbid, function(data){
            let opts = '<option value="">Select Size</option>';
            data.forEach(s => opts += '<option value="'+s.size_id+'">'+s.size+'</option>');
            $('[name=psid]').html(opts);
            $('[name=pmid]').html('<option value="">Select Model</option>');
        });
    });

    $(document).on('change', '[name=psid]', function(){
        const pid = $('[name=pid]').val(), pbid = $('[name=pbid]').val(), psid = $(this).val();
        if (!pid || !pbid || !psid) return;
        $.getJSON(API_URL + '/product-models/' + pid + '/' + pbid + '/' + psid, function(data){
            let opts = '<option value="">Select Model</option>';
            data.forEach(m => opts += '<option value="'+m.model_id+'">'+m.model+'</option>');
            $('[name=pmid]').html(opts);
        });
    });

    $(document).on('change', '[name=pmid]', function(){
        const pid = $('[name=pid]').val(), pbid = $('[name=pbid]').val();
        const psid = $('[name=psid]').val(), pmid = $(this).val();
        if (!pid || !pbid || !psid || !pmid) return;
        $.getJSON(API_URL + '/product-detail/' + pid + '/' + pbid + '/' + psid + '/' + pmid, function(data){
            if (data && data.id) {
                // Auto-fill pricing fields based on product detail
                $('#productDetailInfo').html(
                    '<div class="small text-muted mt-2">' +
                    '<strong>'+data.product+'</strong> - '+data.brand+' '+data.size+' '+data.model +
                    (data.warranty_url ? ' | <a href="'+data.warranty_url+'" target="_blank">Warranty</a>' : '') +
                    (data.datasheet_url ? ' | <a href="'+data.datasheet_url+'" target="_blank">Datasheet</a>' : '') +
                    '</div>'
                );
            }
        });
    });

    // Remark save
    $(document).on('submit', '#remarkForm', function(e){
        e.preventDefault();
        const $form = $(this);
        $.post(API_URL + '/remark-save', $form.serialize() + '&lead_id=' + LEAD_ID, function(res){
            if (res.error === 'No') {
                toastr.success(res.message);
                $form.find('textarea').val('');
                // Reload comments section
                $.get(BASE_URL + '/section/' + LEAD_ID + '/comments', function(r){
                    if (r.error === 'No') $('#body_comments').html(r.html);
                });
            } else {
                toastr.error(res.message);
            }
        });
    });

    // Task complete toggle
    $(document).on('change', '.task-complete-check', function(){
        const id = $(this).data('id');
        const isCompleted = $(this).is(':checked') ? 1 : 0;
        $.post(API_URL + '/task-complete', { id: id, is_completed: isCompleted }, function(res){
            if (res.error !== 'No') toastr.error(res.message);
        });
    });
});
</script>

<?php echo $this->endSection(); ?>
