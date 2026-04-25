<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>

<style>
/* Category pills */
.cat-option {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 16px; border: 1px solid #e5e7eb; border-radius: 8px;
    background: #f8fafc; cursor: pointer; transition: all .15s;
    font-size: .82rem; font-weight: 500; color: #475467;
}
.cat-option:hover { border-color: #b2ddff; background: #eff8ff; }
.cat-option.active { border-color: #696cff; background: #f0f1ff; color: #696cff; box-shadow: 0 0 0 2px rgba(105,108,255,.12); }
.cat-option i { font-size: .9rem; }

/* Product cards */
.product-entry {
    border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px 16px 12px;
    background: #fff; position: relative; transition: border-color .15s, box-shadow .15s;
}
.product-entry:hover { border-color: #c7d2fe; box-shadow: 0 2px 8px rgba(0,0,0,.04); }
.product-entry .entry-num {
    position: absolute; top: -10px; left: 14px;
    background: #696cff; color: #fff; font-size: .68rem; font-weight: 700;
    padding: 2px 10px; border-radius: 10px; line-height: 1.4;
}
.product-entry .btn-remove-entry {
    position: absolute; top: 8px; right: 8px;
    width: 26px; height: 26px; border-radius: 50%; border: 1px solid #e5e7eb;
    background: #fff; display: flex; align-items: center; justify-content: center;
    cursor: pointer; font-size: .7rem; color: #667085; transition: all .15s; z-index: 2;
}
.product-entry .btn-remove-entry:hover { background: #fef3f2; border-color: #fecdca; color: #b42318; }
.product-entry.is-saved { border-color: #a6f4c5; background: #f0fdf4; }
.product-entry.is-error { border-color: #fecdca; background: #fef3f2; }

.product-entry .form-label { font-size: .75rem; font-weight: 600; color: #475467; margin-bottom: 3px; }
.product-entry .form-control, .product-entry .form-select { font-size: .82rem; }

/* New value input toggle */
.new-value-wrap { display: none; }
.new-value-wrap.show { display: block; }
</style>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('master/product') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-plus-circle text-primary me-1"></i> Add Products Manually
        </h5>
        <button class="btn btn-sm btn-primary waves-effect" id="bulkSave">
            <i class="fas fa-save me-1"></i> Save All
        </button>
    </div>

    <!-- Category & Brand (shared) -->
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="row g-3 align-items-end">
                <div class="col-12">
                    <label class="form-label fw-medium mb-2">Category</label>
                    <div class="d-flex gap-2 flex-wrap" id="catSelector">
                        <div class="cat-option active" data-value="modules"><i class="fas fa-solar-panel"></i> Panel</div>
                        <div class="cat-option" data-value="inverters"><i class="fas fa-bolt"></i> Inverter</div>
                        <div class="cat-option" data-value="batteries"><i class="fas fa-battery-full"></i> Battery</div>
                        <div class="cat-option" data-value="others"><i class="fas fa-puzzle-piece"></i> Other</div>
                    </div>
                    <input type="hidden" id="bulkType" value="modules">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-medium">Brand <span class="text-danger">*</span></label>
                    <select id="sharedBrand" class="form-select form-select-sm">
                        <option value="">Loading brands...</option>
                    </select>
                    <div class="new-value-wrap mt-2" id="newBrandWrap">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="newBrandInput" placeholder="Enter new brand name">
                            <button class="btn btn-outline-secondary" type="button" id="cancelNewBrand"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-medium">Unit</label>
                    <div class="d-flex align-items-center gap-2" style="height:32px;">
                        <span class="badge bg-label-primary px-3 py-2" style="font-size:.85rem;" id="bulkUnit">W</span>
                        <small class="text-muted" id="unitHint">Watts</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Entries -->
    <div id="entriesContainer"></div>

    <!-- Add Product -->
    <div class="text-center mt-3 mb-3">
        <button class="btn btn-outline-primary waves-effect" id="addEntry">
            <i class="fas fa-plus me-1"></i> Add Product
        </button>
    </div>

    <!-- Footer -->
    <div class="card">
        <div class="card-body py-2 d-flex align-items-center justify-content-between">
            <small class="text-muted">
                <i class="fas fa-info-circle me-1"></i>
                Select a category and brand, then add products below. Use "Add New" for values not in the list.
            </small>
            <div class="d-flex gap-2 align-items-center">
                <span class="text-muted" style="font-size:.8rem;" id="entryCount">1 product</span>
                <button class="btn btn-sm btn-primary waves-effect px-4" id="bulkSave2">
                    <i class="fas fa-save me-1"></i> Save All
                </button>
            </div>
        </div>
    </div>
</div>

<script>
window.CSRF = { name: "<?= csrf_token() ?>", hash: "<?= csrf_hash() ?>" };
</script>
<script>
(function(){

    var entryCounter = 0;
    var cachedSizes  = {};  // brand → [sizes]
    var cachedModels = {};  // brand|size → [models]
    var cachedSkus   = {};  // brand|size → [skus]

    var unitMap = {
        modules:   { unit: 'W',   hint: 'Watts' },
        inverters: { unit: 'kW',  hint: 'Kilowatts' },
        batteries: { unit: 'kWh', hint: 'Kilowatt-hours' },
        others:    { unit: '-',   hint: '' }
    };

    function escHtml(s){
        return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
    }

    // ══════════ CASCADE FETCH ══════════
    function fetchOptions(field, brand, size, done){
        $.ajax({
            url: "<?= site_url('master/product/cascade-options') ?>",
            method: 'POST', dataType: 'json',
            data: {
                [window.CSRF.name]: window.CSRF.hash,
                type: $('#bulkType').val(),
                field: field,
                brand: brand || '',
                size: size || ''
            }
        }).done(function(resp){
            if (resp && resp.csrf) window.CSRF.hash = resp.csrf;
            done((resp && Array.isArray(resp.data)) ? resp.data : []);
        }).fail(function(){ done([]); });
    }

    function populateSelect($sel, items, placeholder, showAddNew){
        $sel.empty();
        $sel.append('<option value="">' + escHtml(placeholder || '-- Select --') + '</option>');
        items.forEach(function(v){
            $sel.append('<option value="' + escHtml(v) + '">' + escHtml(v) + '</option>');
        });
        if (showAddNew !== false) {
            $sel.append('<option value="__new__">+ Add New</option>');
        }
    }

    // ══════════ BRAND LOADING ══════════
    function loadBrands(){
        var $sel = $('#sharedBrand');
        $sel.html('<option value="">Loading...</option>').prop('disabled', true);
        cachedSizes = {};
        cachedModels = {};

        fetchOptions('brand', '', '', function(items){
            populateSelect($sel, items, '-- Select Brand --');
            $sel.prop('disabled', false);
            // Reset entries' sizes/models
            $('.entry-size').each(function(){ populateSelect($(this), [], '-- Select size --'); });
            $('.entry-model').each(function(){ populateSelect($(this), [], '-- Select model --'); });
        });
    }

    // ══════════ SIZE LOADING (per brand) ══════════
    function loadSizesForBrand(brand, done){
        if (!brand || brand === '__new__') { done([]); return; }
        if (cachedSizes[brand]) { done(cachedSizes[brand]); return; }

        fetchOptions('size', brand, '', function(items){
            cachedSizes[brand] = items;
            done(items);
        });
    }

    // ══════════ MODEL LOADING (per brand+size) ══════════
    function loadModels(brand, size, done){
        if (!brand || brand === '__new__') { done([]); return; }
        var key = brand + '|' + (size || '');
        if (cachedModels[key]) { done(cachedModels[key]); return; }

        fetchOptions('model', brand, size, function(items){
            cachedModels[key] = items;
            done(items);
        });
    }

    // ══════════ SKU LOADING (per brand+size) ══════════
    function loadSkus(brand, size, done){
        if (!brand || brand === '__new__') { done([]); return; }
        var key = brand + '|' + (size || '');
        if (cachedSkus[key]) { done(cachedSkus[key]); return; }

        fetchOptions('skus', brand, size, function(items){
            cachedSkus[key] = items;
            done(items);
        });
    }

    // ══════════ CATEGORY SELECTOR ══════════
    $('#catSelector').on('click', '.cat-option', function(){
        $('#catSelector .cat-option').removeClass('active');
        $(this).addClass('active');
        var val = $(this).data('value');
        $('#bulkType').val(val);
        var u = unitMap[val] || unitMap.others;
        $('#bulkUnit').text(u.unit);
        $('#unitHint').text(u.hint);
        $('.size-unit').text(u.unit);
        loadBrands();
    });

    // ══════════ BRAND SELECT ══════════
    $('#sharedBrand').on('change', function(){
        var val = $(this).val();
        $('#newBrandWrap').removeClass('show');

        if (val === '__new__') {
            $('#newBrandWrap').addClass('show');
            $('#newBrandInput').val('').focus();
            return;
        }

        // Load sizes for all entries
        cachedModels = {};
        cachedSkus = {};
        loadSizesForBrand(val, function(sizes){
            $('.entry-size').each(function(){
                populateSelect($(this), sizes, '-- Select size --');
            });
            $('.entry-model').each(function(){
                populateSelect($(this), [], '-- Select model --');
            });
            $('.entry-skus').each(function(){
                populateSelect($(this), [], '-- Select SKU --');
            });
        });
    });

    $('#cancelNewBrand').on('click', function(){
        $('#newBrandWrap').removeClass('show');
        $('#sharedBrand').val('');
        $('#newBrandInput').val('');
    });

    // ══════════ GET CURRENT BRAND ══════════
    function getBrand(){
        var val = $('#sharedBrand').val();
        if (val === '__new__') return $('#newBrandInput').val().trim();
        return val || '';
    }

    // ══════════ ENTRY TEMPLATE ══════════
    function createEntry(){
        entryCounter++;
        var unit  = $('#bulkUnit').text();
        var id    = 'entry_' + Date.now() + '_' + entryCounter;

        var html = '<div class="product-entry mb-3" data-id="' + id + '">'
            + '<span class="entry-num">#' + entryCounter + '</span>'
            + '<button type="button" class="btn-remove-entry" title="Remove"><i class="fas fa-times"></i></button>'
            + '<div class="row g-3">'
            // Size
            + '  <div class="col-md-2">'
            + '    <label class="form-label">Size <small class="text-muted size-unit">(' + escHtml(unit) + ')</small></label>'
            + '    <select class="form-select form-select-sm entry-size"><option value="">-- Select --</option><option value="__new__">+ Add New</option></select>'
            + '    <div class="new-value-wrap mt-1" data-for="size">'
            + '      <div class="input-group input-group-sm">'
            + '        <input type="text" class="form-control new-size-input" placeholder="New size">'
            + '        <button class="btn btn-outline-secondary cancel-new" type="button"><i class="fas fa-times"></i></button>'
            + '      </div>'
            + '    </div>'
            + '  </div>'
            // Model
            + '  <div class="col-md-4">'
            + '    <label class="form-label">Model <span class="text-danger">*</span></label>'
            + '    <select class="form-select form-select-sm entry-model"><option value="">-- Select --</option><option value="__new__">+ Add New</option></select>'
            + '    <div class="new-value-wrap mt-1" data-for="model">'
            + '      <div class="input-group input-group-sm">'
            + '        <input type="text" class="form-control new-model-input" placeholder="New model name">'
            + '        <button class="btn btn-outline-secondary cancel-new" type="button"><i class="fas fa-times"></i></button>'
            + '      </div>'
            + '    </div>'
            + '  </div>'
            // SKUs
            + '  <div class="col-md-2">'
            + '    <label class="form-label">SKU(s)</label>'
            + '    <select class="form-select form-select-sm entry-skus"><option value="">-- Select --</option><option value="__new__">+ Add New</option></select>'
            + '    <div class="new-value-wrap mt-1" data-for="skus">'
            + '      <div class="input-group input-group-sm">'
            + '        <input type="text" class="form-control new-skus-input" placeholder="New SKU">'
            + '        <button class="btn btn-outline-secondary cancel-new" type="button"><i class="fas fa-times"></i></button>'
            + '      </div>'
            + '    </div>'
            + '  </div>'
            // Product Warranty
            + '  <div class="col-md-2">'
            + '    <label class="form-label">Product Warranty</label>'
            + '    <div class="input-group input-group-sm">'
            + '      <input type="number" class="form-control entry-pw" step="1" min="0" placeholder="0">'
            + '      <span class="input-group-text" style="font-size:.72rem;">yrs</span>'
            + '    </div>'
            + '  </div>'
            // Perf Warranty
            + '  <div class="col-md-2">'
            + '    <label class="form-label">Perf. Warranty</label>'
            + '    <div class="input-group input-group-sm">'
            + '      <input type="number" class="form-control entry-fw" step="1" min="0" placeholder="0">'
            + '      <span class="input-group-text" style="font-size:.72rem;">yrs</span>'
            + '    </div>'
            + '  </div>'
            + '</div>'
            + '</div>';

        return html;
    }

    function updateCount(){
        var c = $('#entriesContainer .product-entry').length;
        $('#entryCount').text(c + ' product' + (c !== 1 ? 's' : ''));
    }

    function reindexEntries(){
        var i = 0;
        $('#entriesContainer .product-entry').each(function(){
            i++;
            $(this).find('.entry-num').text('#' + i);
        });
        entryCounter = i;
        updateCount();
    }

    // Load sizes into a new entry's size dropdown
    function populateNewEntrySizes($entry){
        var brand = getBrand();
        if (!brand) return;
        loadSizesForBrand(brand, function(sizes){
            populateSelect($entry.find('.entry-size'), sizes, '-- Select size --');
        });
    }

    // ══════════ ADD / REMOVE ENTRY ══════════
    $('#addEntry').on('click', function(){
        var $new = $(createEntry());
        $('#entriesContainer').append($new);
        populateNewEntrySizes($new);
        updateCount();
        $new.find('.entry-size').focus();
    });

    $(document).on('click', '.btn-remove-entry', function(){
        $(this).closest('.product-entry').slideUp(200, function(){ $(this).remove(); reindexEntries(); });
    });

    // ══════════ SIZE CHANGE → LOAD MODELS ══════════
    $(document).on('change', '.entry-size', function(){
        var $entry = $(this).closest('.product-entry');
        var val = $(this).val();
        var $newWrap = $entry.find('[data-for="size"]');

        $newWrap.removeClass('show');

        if (val === '__new__') {
            $newWrap.addClass('show');
            $newWrap.find('input').val('').focus();
            populateSelect($entry.find('.entry-model'), [], '-- Select model --');
            populateSelect($entry.find('.entry-skus'), [], '-- Select SKU --');
            return;
        }

        var brand = getBrand();
        loadModels(brand, val, function(models){
            populateSelect($entry.find('.entry-model'), models, '-- Select model --');
        });
        loadSkus(brand, val, function(skus){
            populateSelect($entry.find('.entry-skus'), skus, '-- Select SKU --');
        });
    });

    // ══════════ MODEL "ADD NEW" ══════════
    $(document).on('change', '.entry-model', function(){
        var $entry = $(this).closest('.product-entry');
        var val = $(this).val();
        var $newWrap = $entry.find('[data-for="model"]');

        $newWrap.removeClass('show');

        if (val === '__new__') {
            $newWrap.addClass('show');
            $newWrap.find('input').val('').focus();
        }
    });

    // SKU "Add New"
    $(document).on('change', '.entry-skus', function(){
        var $entry = $(this).closest('.product-entry');
        var val = $(this).val();
        var $newWrap = $entry.find('[data-for="skus"]');

        $newWrap.removeClass('show');
        if (val === '__new__') {
            $newWrap.addClass('show');
            $newWrap.find('input').val('').focus();
        }
    });

    // Cancel new value
    $(document).on('click', '.cancel-new', function(){
        var $wrap = $(this).closest('.new-value-wrap');
        var forField = $wrap.data('for');
        $wrap.removeClass('show').find('input').val('');
        var selClass = forField === 'size' ? '.entry-size' : (forField === 'skus' ? '.entry-skus' : '.entry-model');
        var $sel = $wrap.closest('.product-entry').find(selClass);
        if ($sel.length) $sel.val('');
    });

    // ══════════ GET ENTRY VALUES ══════════
    function getEntrySize($entry){
        var val = $entry.find('.entry-size').val();
        if (val === '__new__') return $entry.find('.new-size-input').val().trim();
        return val || '';
    }

    function getEntryModel($entry){
        var val = $entry.find('.entry-model').val();
        if (val === '__new__') return $entry.find('.new-model-input').val().trim();
        return val || '';
    }

    function getEntrySkus($entry){
        var val = $entry.find('.entry-skus').val();
        if (val === '__new__') return $entry.find('.new-skus-input').val().trim();
        return val || '';
    }

    // ══════════ SAVE ALL ══════════
    function doSave(){
        var brand = getBrand();

        if (!brand) {
            $('#sharedBrand').addClass('is-invalid').focus();
            $.alert({ title: 'Missing Brand', content: 'Please select or enter a brand name.', type: 'red' });
            return;
        }
        $('#sharedBrand').removeClass('is-invalid');

        var $entries = $('#entriesContainer .product-entry');
        if (!$entries.length) {
            $.alert({ title: 'No Products', content: 'Add at least one product entry.', type: 'orange' });
            return;
        }

        var rows = [];
        var hasError = false;

        $entries.each(function(){
            var $e = $(this);
            var model = getEntryModel($e);

            $e.removeClass('is-error').find('.entry-model, .new-model-input').removeClass('is-invalid');

            if (!model) {
                $e.addClass('is-error');
                if ($e.find('.entry-model').val() === '__new__') {
                    $e.find('.new-model-input').addClass('is-invalid');
                } else {
                    $e.find('.entry-model').addClass('is-invalid');
                }
                hasError = true;
            }

            rows.push({
                brand: brand,
                size: getEntrySize($e),
                model: model,
                skus: getEntrySkus($e),
                product_warranty: $e.find('.entry-pw').val(),
                performance_warranty: $e.find('.entry-fw').val()
            });
        });

        if (hasError) {
            $.alert({ title: 'Validation', content: 'Model is required for all products.', type: 'red' });
            return;
        }

        appAjax({
            url: "<?= site_url('master/product/bulk_manual_save') ?>",
            data: { type: $('#bulkType').val(), rows: rows },
            onSuccess: function(resp){
                if (resp.error === 'No') {
                    $entries.addClass('is-saved');
                    show_success_alert('Saved', resp.message);
                    if (resp.row_errors && resp.row_errors.length) {
                        resp.row_errors.forEach(function(err){
                            var match = err.match(/Row (\d+)/);
                            if (match) {
                                var idx = parseInt(match[1]) - 1;
                                $($entries[idx]).removeClass('is-saved').addClass('is-error');
                            }
                        });
                    }
                    // Clear caches so new products show up
                    cachedSizes = {};
                    cachedModels = {};
                    cachedSkus = {};
                } else {
                    showAjaxError('Error', resp.message || 'Failed');
                }
            }
        });
    }

    $('#bulkSave, #bulkSave2').on('click', doSave);

    // Clear validation on interaction
    $(document).on('change', '#sharedBrand', function(){ $(this).removeClass('is-invalid'); });
    $(document).on('change input', '.entry-model, .new-model-input', function(){
        $(this).removeClass('is-invalid');
        $(this).closest('.product-entry').removeClass('is-error');
    });

    // ══════════ INIT ══════════
    loadBrands();
    $('#entriesContainer').append(createEntry());
    // Populate first entry's sizes after brands load
    setTimeout(function(){ populateNewEntrySizes($('#entriesContainer .product-entry:first')); }, 800);
    updateCount();

})();
</script>

<?php echo $this->endSection();?>
