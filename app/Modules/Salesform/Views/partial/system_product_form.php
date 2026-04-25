<div class="row">
	<div class="col-md-12 col-lg-12">
		<?php echo form_open('salesform-api/product_form_post','id="offcanvas_form"');?>
		<input type="hidden" name="lead_id" value="<?php echo $lead_id;?>" />
		<input type="hidden" name="sid" value="<?php echo $sid;?>" />
		<input type="hidden" name="delete_item" value="" />
		<div class="mb-3" style="text-align:center">
            <span class="btn btn-sm btn-primary" id="add_new_product_row">Click to add more product</span>
        </div>
		<div id="dependency_alerts" class="mb-2"></div>
		<div id="existing_product_rows">
			
		</div>
		<div id="new_product_rows">
			
		</div>
		<?php echo form_open();?>
	</div>
</div>
<?php echo $phptojs;?>
<script>
/* ========= System Product Form JS (ES5 + Offcanvas-safe) ========= */

(function () {

  // Avoid polluting global scope; use a unique key for timer
  if (typeof window.__sfDepTimer === 'undefined') window.__sfDepTimer = null;

  var prow = 0;
  var delete_rows = [];

  function rowTpl(prow, product) {
    var selectedPid = (product && product.pid) ? product.pid : '';
    var productNo   = (product && product.product_no) ? product.product_no : '';
    var systemSize  = (product && product.system_size) ? product.system_size : '';
    var isExisting  = (product && product.id) ? true : false;

    var products = '<option value="">---Select One---</option>';
    $.each(window.arProduct || [], function(i, value){
      var sel = (String(selectedPid) === String(value.id)) ? 'selected="selected"' : '';
      products += '<option value="'+value.id+'" '+sel+'>'+value.name+'</option>';
    });

    var rightCol = '';
    if (isExisting) {
      rightCol =
        '<button type="button" class="btn btn-sm btn-danger delete-existing-row" data-prow="'+product.id+'">' +
          '<i class="fa fa-trash"></i>' +
        '</button>' +
        '<input type="hidden" name="erow[]" value="'+product.id+'"/>';
    } else {
      rightCol =
        '<button type="button" class="btn btn-sm btn-danger delete-row">' +
          '<i class="fa fa-trash"></i>' +
        '</button>' +
        '<input type="hidden" name="prow[]" value="'+prow+'"/>';
    }

    var html = '';
    html += '<div class="row product_row g-2 align-items-end" data-prow="'+prow+'">';
    html += '  <div class="col-12 col-lg-11">';
    html += '    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-6 g-2" data-prow="'+prow+'">';

    html += '      <div class="col">';
    html += '        <label class="form-label fw-semibold">Product</label>';
    html += '        <select name="pid_'+prow+'" class="form-control product">'+products+'</select>';
    html += '        <span class="text-danger" id="error_pid_'+prow+'"></span>';
    html += '      </div>';

    html += '      <div class="col">';
    html += '        <label class="form-label fw-semibold">Brand</label>';
    html += '        <select name="pbid_'+prow+'" class="form-control product_brand"></select>';
    html += '        <span class="text-danger" id="error_pbid_'+prow+'"></span>';
    html += '      </div>';

    html += '      <div class="col">';
    html += '        <label class="form-label fw-semibold">Size</label>';
    html += '        <select name="psid_'+prow+'" class="form-control product_size"></select>';
    html += '        <span class="text-danger" id="error_psid_'+prow+'"></span>';
    html += '      </div>';

    html += '      <div class="col">';
    html += '        <label class="form-label fw-semibold">Model</label>';
    html += '        <select name="pmid_'+prow+'" class="form-control product_model"></select>';
    html += '        <span class="text-danger" id="error_pmid_'+prow+'"></span>';
    html += '      </div>';

    html += '      <div class="col">';
    html += '        <label class="form-label fw-semibold">Number</label>';
    html += '        <input type="text" name="product_no_'+prow+'" value="'+productNo+'" class="form-control onlynumber product_no" placeholder="Number">';
    html += '        <span class="text-danger" id="error_product_no_'+prow+'"></span>';
    html += '      </div>';

    html += '      <div class="col">';
    html += '        <label class="form-label fw-semibold">System size</label>';
    html += '        <input type="text" name="system_size_'+prow+'" value="'+systemSize+'" readonly class="form-control system_size" placeholder="System size">';
    html += '        <span class="text-danger" id="error_system_size_'+prow+'"></span>';
    html += '      </div>';

    html += '    </div>';
    html += '  </div>';

    html += '  <div class="col-12 col-lg-1 text-lg-center">';
    html +=      rightCol;
    html += '  </div>';

    html += '  <div class="col-12"><hr class="my-2"></div>';
    html += '</div>';

    return html;
  }

  function getRowNo(el){
    return $(el).closest('.product_row').attr('data-prow');
  }

  function setOptions($select, list, valueKey, labelKey, selectedVal){
    var html = '<option value="">---Select One---</option>';

    if (list && list.length) {
      for (var i=0; i<list.length; i++){
        var item = list[i];
        var v = item[valueKey];
        var t = item[labelKey];
        var sel = (selectedVal != null && String(selectedVal) === String(v)) ? 'selected="selected"' : '';
        html += '<option value="'+v+'" '+sel+'>'+t+'</option>';
      }
    }
    $select.html(html);
  }

  function product_brand(rowNo, selectedProduct, selectedBrand){
    var list = [];
    if (selectedProduct && window.arBrands && window.arBrands[selectedProduct]) list = window.arBrands[selectedProduct];

    setOptions($('[name="pbid_'+rowNo+'"]'), list, 'id', 'brand', selectedBrand);

    setOptions($('[name="psid_'+rowNo+'"]'), [], 'id', 'size', null);
    setOptions($('[name="pmid_'+rowNo+'"]'), [], 'id', 'model', null);
  }

  function product_size(rowNo, selectedBrand, selectedSize){
    var list = [];
    if (selectedBrand && window.arSize && window.arSize[selectedBrand]) list = window.arSize[selectedBrand];

    setOptions($('[name="psid_'+rowNo+'"]'), list, 'id', 'size', selectedSize);
    setOptions($('[name="pmid_'+rowNo+'"]'), [], 'id', 'model', null);
  }

  function product_model(rowNo, selectedSize, selectedModel){
    var list = [];
    if (selectedSize && window.arModel && window.arModel[selectedSize]) list = window.arModel[selectedSize];
    setOptions($('[name="pmid_'+rowNo+'"]'), list, 'id', 'model', selectedModel);
  }

  function recalcSystemSize(rowNo){
    var pid = $('[name="pid_'+rowNo+'"]').val();
    var sizeText = $('[name="psid_'+rowNo+'"] option:selected').text();
    var size = (sizeText && sizeText !== '---Select One---') ? parseFloat(sizeText) : 0;
    var qty = parseFloat($('[name="product_no_'+rowNo+'"]').val() || 0);

    if (!pid || !size || !qty) {
      $('[name="system_size_'+rowNo+'"]').val('');
      return;
    }

    var sys = 0;
    if (String(pid) === '1') sys = (size * qty) / 1000;
    else sys = (size * qty);

    $('[name="system_size_'+rowNo+'"]').val(sys.toFixed(2));
  }

  function collectSelectedItems(){
    var items = [];
    $('.product_row').each(function(){
      var row = $(this).attr('data-prow');
      items.push({
        row: row,
        pid:  $('[name="pid_'+row+'"]').val()  || '',
        pbid: $('[name="pbid_'+row+'"]').val() || '',
        psid: $('[name="psid_'+row+'"]').val() || '',
        pmid: $('[name="pmid_'+row+'"]').val() || ''
      });
    });
    return items;
  }

  function clearDependencyUI(){
    $('#dependency_alerts').html('');
    $('.product_row').removeClass('dep-offender');
  }

  function renderDependencyViolations(list){
    clearDependencyUI();
    if(!list || !list.length) return;

    // highlight rows (ES5)
    for (var i=0; i<list.length; i++){
      var v = list[i];

      if (v.parent_row) {
        $('.product_row[data-prow="'+v.parent_row+'"]').addClass('dep-offender');
      }

      if (v.child_rows && v.child_rows.length) {
        for (var j=0; j<v.child_rows.length; j++){
          $('.product_row[data-prow="'+v.child_rows[j]+'"]').addClass('dep-offender');
        }
      }
    }

    var html = ''
      + '<div class="alert alert-warning py-2 mb-2">'
      + '  <div class="fw-semibold mb-1">Dependency check failed</div>'
      + '  <ul class="mb-0 ps-3">';

    for (var k=0; k<list.length; k++){
      html += '<li>' + list[k].message + '</li>';
    }

    html += ''
      + '  </ul>'
      + '</div>';

    $('#dependency_alerts').html(html);
  }

  function validateDependenciesDebounced(){
    if (window.__sfDepTimer) {
      clearTimeout(window.__sfDepTimer);
    }
    window.__sfDepTimer = setTimeout(function(){
      validateDependenciesNow();
    }, 250);
  }

  function validateDependenciesNow(){
    var leadId = $('input[name="lead_id"]').val();
    var sid    = $('input[name="sid"]').val();
    var items  = collectSelectedItems();

    // only check when at least one row has pid+pmid chosen (ES5)
    var hasAny = false;
    for (var i=0; i<items.length; i++){
      if (items[i].pid && items[i].pmid) { hasAny = true; break; }
    }

    if(!hasAny) {
      clearDependencyUI();
      return;
    }

    $.ajax({
      type: 'POST',
      url: "<?= base_url('salesform-api/check_product_dependencies') ?>",
      dataType: 'json',
      data: {
        lead_id: leadId,
        sid: sid,
        items: items,
        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
      },
      success: function(resp){
        // Your API currently uses: error === 'No' to mean success (kept as-is)
        if(resp && resp.error === 'No'){
          renderDependencyViolations(resp.violations || []);
        }
      }
    });
  }

  // ----- Init (runs every time offcanvas loads this partial) -----
  $(function(){

    // Reset globals for each render
    prow = 0;
    delete_rows = [];

    // Build rows
    if (typeof window.arData !== 'undefined' && window.arData && window.arData.length > 0) {

      for (var i=0; i<window.arData.length; i++){
        var product = window.arData[i];
        var rowNo = product.id;

        $('#existing_product_rows').append(rowTpl(rowNo, product));

        product_brand(rowNo, product.pid, product.pbid);
        product_size(rowNo, product.pbid, product.psid);
        product_model(rowNo, product.psid, product.pmid);
        recalcSystemSize(rowNo);

        if (parseInt(rowNo, 10) > prow) prow = parseInt(rowNo, 10);
      }

    } else {
      prow = 1;
      $('#new_product_rows').append(rowTpl(prow, null));
    }

    // Namespaced bindings so reopening offcanvas won’t stack handlers
    $(document)
      .off('click.sfprod', '#add_new_product_row')
      .on('click.sfprod', '#add_new_product_row', function(e){
        e.preventDefault();
        prow++;
        $('#new_product_rows').append(rowTpl(prow, null));
        validateDependenciesDebounced();
      });

    $(document)
      .off('click.sfprod', '.delete-row')
      .on('click.sfprod', '.delete-row', function(){
        if ($('.product_row').length > 1) {
          $(this).closest('.product_row').remove();
          validateDependenciesDebounced();
        }
      });

    $(document)
      .off('click.sfprod', '.delete-existing-row')
      .on('click.sfprod', '.delete-existing-row', function(){
        var id = $(this).attr('data-prow');
        delete_rows.push(id);
        $('[name="delete_item"]').val(delete_rows.join(','));
        $(this).closest('.product_row').remove();
        validateDependenciesDebounced();
      });

    $(document)
      .off('change.sfprod', '.product')
      .on('change.sfprod', '.product', function(){
        var rowNo = getRowNo(this);
        var pid = $('[name="pid_'+rowNo+'"]').val();
        product_brand(rowNo, pid, null);
        recalcSystemSize(rowNo);
        validateDependenciesDebounced();
      });

    $(document)
      .off('change.sfprod', '.product_brand')
      .on('change.sfprod', '.product_brand', function(){
        var rowNo = getRowNo(this);
        var pbid = $('[name="pbid_'+rowNo+'"]').val();
        product_size(rowNo, pbid, null);
        recalcSystemSize(rowNo);
        validateDependenciesDebounced();
      });

    $(document)
      .off('change.sfprod', '.product_size')
      .on('change.sfprod', '.product_size', function(){
        var rowNo = getRowNo(this);
        var psid = $('[name="psid_'+rowNo+'"]').val();
        product_model(rowNo, psid, null);
        recalcSystemSize(rowNo);
        validateDependenciesDebounced();
      });

    $(document)
      .off('keyup.sfprod change.sfprod', '.product_no')
      .on('keyup.sfprod change.sfprod', '.product_no', function(){
        var rowNo = getRowNo(this);
        recalcSystemSize(rowNo);
        validateDependenciesDebounced();
      });

    $(document)
      .off('change.sfprod', '.product_model')
      .on('change.sfprod', '.product_model', function(){
        var rowNo = getRowNo(this);
        recalcSystemSize(rowNo);
        validateDependenciesDebounced();
      });

    // Initial check
    validateDependenciesDebounced();

  });

})(); // end IIFE
</script>
