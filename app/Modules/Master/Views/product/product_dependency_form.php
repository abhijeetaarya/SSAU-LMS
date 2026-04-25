<?php echo form_open('master/product/product_dependency_save', 'id="offcanvas_form"');?>
<?= csrf_field() ?>
<input type="hidden" name="pid" value="<?= (int)$pid ?>">
<input type="hidden" name="pmid" value="<?= (int)$pmid ?>">
<div class="mb-2" style="background-color: lightgoldenrodyellow;padding: 5px;">
	<div class="fw-semibold">Selected product detail:</div>
	<div class="text-muted small">
		<?= esc($arSelectedModel['brand'] ?? '-') ?> / <?= esc($arSelectedModel['size'] ?? '-') ?> / <?= esc($arSelectedModel['model'] ?? '-') ?>
	</div>
</div>

<div id="ruleRows"></div>

<div class="d-flex gap-2 mt-2">
	<button type="button" class="btn btn-sm btn-outline-primary" id="addRuleRow">
		+ Add rule
	</button>
</div>
<?php echo form_close();?>
<?php echo $phptojs;?>
<script>
(function(){

  // ✅ AppOffcanvas hook: ensure RIGHT list options are posted
  window.__appOffcanvasBeforeSubmit = function($form){
    $form.find('.selected_models option').prop('selected', true);
  };

  const TYPES   = types;
  const CATALOG = arModel;   // rows: {id,pid,pbid,psid,model}
  const BRANDS  = arBrands;    // optional: {id,name}
  const SIZES   = arSize;     // optional: {id,name}
  const GROUPED = grouped;

  // ✅ prevent duplicate handlers on reopen
  $(document).off('.depRules');

  // ---------- Build lookup maps ----------
  const brandName = {};
  (BRANDS || []).forEach(b => brandName[String(b.id)] = b.brand);

  const sizeName = {};
  (SIZES || []).forEach(s => sizeName[String(s.id)] = s.size);

  // pid -> pbid -> psid -> [models]
  // also pid->brands, pid+pbid->sizes
  const IDX = {
    brandsByPid: {},   // pid -> Set(pbid)
    sizesByPidBrand: {}, // pid|pbid -> Set(psid)
    modelsByPidBrandSize: {} // pid|pbid|psid -> [{id,model}]
  };

  (CATALOG || []).forEach(r => {
    const pid  = String(r.pid || '');
    const pbid = String(r.pbid || 0);
    const psid = String(r.psid || 0);
    const mid  = String(r.id);

    if (!pid) return;

    // brands
    IDX.brandsByPid[pid] = IDX.brandsByPid[pid] || new Set();
    IDX.brandsByPid[pid].add(pbid);

    // sizes
    const kPS = pid + '|' + pbid;
    IDX.sizesByPidBrand[kPS] = IDX.sizesByPidBrand[kPS] || new Set();
    IDX.sizesByPidBrand[kPS].add(psid);

    // models
    const kM = pid + '|' + pbid + '|' + psid;
    IDX.modelsByPidBrandSize[kM] = IDX.modelsByPidBrandSize[kM] || [];
    IDX.modelsByPidBrandSize[kM].push({id: mid, model: r.model});
  });

  // Sort model arrays
  Object.keys(IDX.modelsByPidBrandSize).forEach(k => {
    IDX.modelsByPidBrandSize[k].sort((a,b) => String(a.model).localeCompare(String(b.model)));
  });

  function typeOptions(excludePid){
    return (TYPES || [])
      .filter(t => String(t.id) !== String(excludePid))
      .map(t => `<option value="${t.id}">${t.name}</option>`)
      .join('');
  }

  function brandOptions(pid){
    const set = IDX.brandsByPid[String(pid)] || new Set();
    const arr = Array.from(set);

    arr.sort((a,b) => {
      const an = brandName[a] || ('Brand #' + a);
      const bn = brandName[b] || ('Brand #' + b);
      return an.localeCompare(bn);
    });

    return arr.map(bid => `<option value="${bid}">${brandName[bid] || ('Brand #' + bid)}</option>`).join('');
  }

  function sizeOptions(pid, pbid){
    const key = String(pid) + '|' + String(pbid);
    const set = IDX.sizesByPidBrand[key] || new Set();
    const arr = Array.from(set);

    arr.sort((a,b) => {
      const an = sizeName[a] || ('Size #' + a);
      const bn = sizeName[b] || ('Size #' + b);
      return an.localeCompare(bn);
    });

    // psid=0 may exist, but we still give All sizes option separately
    return arr
      .filter(v => String(v) !== '0')
      .map(sid => `<option value="${sid}">${sizeName[sid] || ('Size #' + sid)}</option>`)
      .join('');
  }

  function getModels(pid, pbid, psid){
    const keyExact = String(pid) + '|' + String(pbid) + '|' + String(psid || 0);
    const exact = IDX.modelsByPidBrandSize[keyExact] || [];

    // If "All sizes" selected (psid=0/empty), we merge all sizes for that pid+pbid
    if (!psid || String(psid) === '0') {
      const keyBase = String(pid) + '|' + String(pbid) + '|';
      let merged = [];
      Object.keys(IDX.modelsByPidBrandSize).forEach(k => {
        if (k.startsWith(keyBase)) merged = merged.concat(IDX.modelsByPidBrandSize[k]);
      });

      // dedupe by id
      const seen = new Set();
      const out = [];
      merged.forEach(m => {
        if (seen.has(m.id)) return;
        seen.add(m.id);
        out.push(m);
      });
      out.sort((a,b) => String(a.model).localeCompare(String(b.model)));
      return out;
    }

    return exact;
  }

  function addRow($form, parentPid){
    const idx = Date.now() + Math.floor(Math.random()*1000);

    const html = `
      <div class="card mb-2 rule-row" data-idx="${idx}">
        <div class="card-body p-2">

          <div class="row g-2 align-items-end">
            <div class="col-md-3">
              <label class="form-label mb-1">Dependent Product</label>
              <select class="form-select form-select-sm child_pid" name="rules[${idx}][child_pid]">
                <option value="">-- Select --</option>
                ${typeOptions(parentPid)}
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label mb-1">Brand</label>
              <select class="form-select form-select-sm child_pbid" name="rules[${idx}][child_pbid]" disabled>
                <option value="">-- Select brand --</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label mb-1">Size (Optional)</label>
              <select class="form-select form-select-sm child_psid" name="rules[${idx}][child_psid]" disabled>
                <option value="">All sizes</option>
              </select>
            </div>

            <div class="col-md-3 text-end">
              <button type="button" class="btn btn-sm btn-outline-danger removeRuleRow">Remove</button>
            </div>
          </div>

          <div class="row g-2 mt-2">
            <div class="col-md-5">
              <label class="form-label mb-1">Available Models</label>
              <select class="form-select form-select-sm available_models" multiple size="10"></select>
            </div>

            <div class="col-md-2 d-flex flex-column align-items-center justify-content-center gap-2">
              <button type="button" class="btn btn-sm btn-outline-primary move_right">&gt;</button>
              <button type="button" class="btn btn-sm btn-outline-primary move_all_right">&gt;&gt;</button>
              <button type="button" class="btn btn-sm btn-outline-secondary move_left">&lt;</button>
              <button type="button" class="btn btn-sm btn-outline-secondary move_all_left">&lt;&lt;</button>
            </div>

            <div class="col-md-5">
              <label class="form-label mb-1">Selected Models</label>
              <select class="form-select form-select-sm selected_models"
                      name="rules[${idx}][child_pmids][]" multiple size="10"></select>
              <div class="text-muted small mt-1">Only right-side models will be saved.</div>
            </div>
          </div>

        </div>
      </div>
    `;

    $form.find('#ruleRows').append(html);
    return $form.find(`.rule-row[data-idx="${idx}"]`);
  }

  function renderModels($row, selectedIds){
    const pid  = $row.find('.child_pid').val();
    const pbid = $row.find('.child_pbid').val();
    const psid = $row.find('.child_psid').val() || 0;

    const $left  = $row.find('.available_models');
    const $right = $row.find('.selected_models');

    $left.empty();
    $right.empty();

    if (!pid || !pbid) return;

    selectedIds = [...new Set((selectedIds || []).map(String))];

    const models = getModels(pid, pbid, psid);
    const seen = new Set();

    models.forEach(m => {
      if (seen.has(m.id)) return;
      seen.add(m.id);

      const opt = `<option value="${m.id}">${m.model}</option>`;
      if (selectedIds.includes(String(m.id))) $right.append(opt);
      else $left.append(opt);
    });
  }

  function moveSelected($from, $to){
    $from.find('option:selected').each(function(){
      $(this).prop('selected', false).appendTo($to);
    });
  }
  function moveAll($from, $to){
    $from.find('option').each(function(){
      $(this).prop('selected', false).appendTo($to);
    });
  }

  // ---------- Events ----------
  $(document).on('click.depRules', '#offcanvas_form #addRuleRow', function(){
    const $form = $(this).closest('#offcanvas_form');
    const parentPid = parseInt($form.find('input[name="pid"]').val() || 0, 10);
    addRow($form, parentPid);
  });

  $(document).on('click.depRules', '#offcanvas_form .removeRuleRow', function(){
    $(this).closest('.rule-row').remove();
  });

  // product -> enable brand + load options
  $(document).on('change.depRules', '#offcanvas_form .child_pid', function(e, preload){
    const $row = $(this).closest('.rule-row');
    const pid  = $(this).val();

    const $brand = $row.find('.child_pbid');
    const $size  = $row.find('.child_psid');

    $brand.prop('disabled', true).html('<option value="">-- Select brand --</option>');
    $size.prop('disabled', true).html('<option value="">All sizes</option>');
    $row.find('.available_models, .selected_models').empty();

    if(!pid) return;

    const brandsHtml = brandOptions(pid);
    $brand.append(brandsHtml).prop('disabled', false);

    if (preload && preload.child_pbid) {
      $brand.val(String(preload.child_pbid)).trigger('change.depRules', [preload]);
    }
  });

  // brand -> enable size + load options + load models
  $(document).on('change.depRules', '#offcanvas_form .child_pbid', function(e, preload){
    const $row = $(this).closest('.rule-row');
    const pid  = $row.find('.child_pid').val();
    const pbid = $(this).val();

    const $size = $row.find('.child_psid');
    $size.prop('disabled', true).html('<option value="">All sizes</option>');
    $row.find('.available_models, .selected_models').empty();

    if(!pid || !pbid) return;

    const sizesHtml = sizeOptions(pid, pbid);
    $size.append(sizesHtml).prop('disabled', false);

    if (preload && preload.child_psid !== undefined && preload.child_psid !== null) {
      $size.val(String(preload.child_psid || ''));
    }

    renderModels($row, preload?.child_pmids || []);
  });

  // size -> reload models preserving selection
  $(document).on('change.depRules', '#offcanvas_form .child_psid', function(){
    const $row = $(this).closest('.rule-row');
    const selectedIds = $row.find('.selected_models option').map(function(){ return String(this.value); }).get();
    renderModels($row, selectedIds);
  });

  // dual list buttons
  $(document).on('click.depRules', '#offcanvas_form .move_right', function(){
    const $row = $(this).closest('.rule-row');
    moveSelected($row.find('.available_models'), $row.find('.selected_models'));
  });
  $(document).on('click.depRules', '#offcanvas_form .move_left', function(){
    const $row = $(this).closest('.rule-row');
    moveSelected($row.find('.selected_models'), $row.find('.available_models'));
  });
  $(document).on('click.depRules', '#offcanvas_form .move_all_right', function(){
    const $row = $(this).closest('.rule-row');
    moveAll($row.find('.available_models'), $row.find('.selected_models'));
  });
  $(document).on('click.depRules', '#offcanvas_form .move_all_left', function(){
    const $row = $(this).closest('.rule-row');
    moveAll($row.find('.selected_models'), $row.find('.available_models'));
  });

  // ---------- Initial render ----------
  const $form = $('#offcanvas_form');
  const parentPid = parseInt($form.find('input[name="pid"]').val() || 0, 10);

  $form.find('#ruleRows').empty();

  if (Array.isArray(GROUPED) && GROUPED.length) {
    GROUPED.forEach(g => {
      const preload = {
        child_pid:  g.child_pid,
        child_pbid: g.child_pbid,
        child_psid: g.child_psid,
        child_pmids: g.child_pmids || []
      };

      const $row = addRow($form, parentPid);
      $row.find('.child_pid').val(String(preload.child_pid)).trigger('change.depRules', [preload]);
    });
  } else {
    addRow($form, parentPid);
  }

})();
</script>
