<?php echo form_open('salesform-api/after_sale_pricing_form_post','id="pd_after_sale_frm"'); ?>
<?= csrf_field() ?>
<input type="hidden" name="lead_id" value="<?= esc($lead_id) ?>"/>
<input type="hidden" name="sid" value="<?= esc($sid) ?>"/>
<input type="hidden" name="existing_row_delete_ids" value=""/>
<input type="hidden" name="extras_delete_ids" value=""/>
<input type="hidden" name="rebate_delete_ids" value=""/>

<!-- Add buttons (centered) -->
<div class="pd-as-btns">
	<button type="button" class="pd-as-add" id="add_extra_row"><i class="fas fa-plus-circle"></i> Extra</button>
	<button type="button" class="pd-as-add pd-as-add-disc" id="add_new_row"><i class="fas fa-tag"></i> Discount</button>
	<?php if($rebate_applied == "Yes"){?>
	<button type="button" class="pd-as-add pd-as-add-reb" id="add_rebates_row"><i class="fas fa-leaf"></i> Rebate</button>
	<?php } ?>
</div>

<!-- Item rows -->
<div id="pd_as_items">
	<div id="extras_rows"></div>
	<div id="discount_rows"></div>
	<?php if($rebate_applied == "Yes"){?>
	<div id="rebates_rows"></div>
	<?php } ?>
</div>
<div class="pd-as-empty" id="pd_as_empty" style="display:none">
	<i class="fas fa-sliders-h"></i>
	<span>Click a button above to add extras, discounts or rebates</span>
</div>

<?= form_close() ?>
<?= $phptojs ?>

<style>
/* ─── Add buttons ─── */
.pd-as-btns{display:flex;gap:6px;justify-content:center;padding:10px 0 12px;flex-wrap:wrap}
.pd-as-add{font-size:.66rem;font-weight:700;padding:5px 14px;border-radius:6px;border:1.5px dashed transparent;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:5px;background:rgba(var(--bs-primary-rgb,105,108,255),.06);color:var(--bs-primary,#696cff);border-color:rgba(var(--bs-primary-rgb,105,108,255),.2);line-height:1.3}
.pd-as-add:hover{background:rgba(var(--bs-primary-rgb,105,108,255),.14);border-style:solid}
.pd-as-add i{font-size:.62rem}
.pd-as-add-disc{background:rgba(245,158,11,.06);color:#d97706;border-color:rgba(245,158,11,.2)}
.pd-as-add-disc:hover{background:rgba(245,158,11,.14);border-style:solid}
.pd-as-add-reb{background:rgba(16,185,129,.06);color:#059669;border-color:rgba(16,185,129,.2)}
.pd-as-add-reb:hover{background:rgba(16,185,129,.14);border-style:solid}
.pd-as-empty{text-align:center;padding:14px 0;color:var(--bs-secondary-color,#9ca3af);font-size:.72rem;display:flex;align-items:center;justify-content:center;gap:6px}
.pd-as-empty i{font-size:.82rem;opacity:.3}

/* ─── After sale item card ─── */
.pd-as-row{padding:0;border:1px solid var(--bs-border-color,#ececf3);border-radius:8px;margin-bottom:6px;background:var(--bs-body-bg,#fff);overflow:hidden;transition:border-color .12s}
.pd-as-row:hover{border-color:var(--bs-border-color,#d4d8e1)}

/* Top bar: type badge left, delete right */
.pd-as-top{display:flex;align-items:center;justify-content:space-between;padding:5px 10px;border-bottom:1px solid var(--bs-border-color,#f0f1f3)}
.pd-as-type{font-size:.56rem;font-weight:700;padding:2px 8px;border-radius:4px;text-transform:uppercase;letter-spacing:.3px;line-height:1.3}
.pd-as-type.extras{background:#e0f2fe;color:#0369a1}
.pd-as-type.discount{background:#fef3c7;color:#92400e}
.pd-as-type.rebate{background:#dcfce7;color:#15803d}
.pd-as-del{width:22px;height:22px;display:flex;align-items:center;justify-content:center;border-radius:5px;border:1px solid transparent;color:#ef4444;opacity:.4;cursor:pointer;transition:all .12s;font-size:.6rem;background:none}
.pd-as-del:hover{opacity:1;background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.15)}

/* Body: fields in a flex row */
.pd-as-body{display:flex;gap:8px;padding:8px 10px;align-items:flex-end;flex-wrap:wrap}
.pd-as-fld{display:flex;flex-direction:column;gap:2px;min-width:0}
.pd-as-fld.grow{flex:1}
.pd-as-fld label{font-size:.58rem;font-weight:700;color:var(--bs-secondary-color,#6b7280);line-height:1;white-space:nowrap}
.pd-as-fld input,.pd-as-fld select{font-size:.72rem;padding:4px 8px;border:1.5px solid var(--bs-border-color,#d4d8e1);border-radius:5px;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#1f2937);width:100%;transition:border-color .15s}
.pd-as-fld input:focus,.pd-as-fld select:focus{border-color:var(--bs-primary,#696cff);outline:none;box-shadow:0 0 0 2px rgba(105,108,255,.1)}
.pd-as-fld .ig{display:flex;align-items:center}
.pd-as-fld .ig span{font-size:.68rem;padding:4px 7px;background:var(--bs-tertiary-bg,#f3f4f6);border:1.5px solid var(--bs-border-color,#d4d8e1);border-right:none;border-radius:5px 0 0 5px;color:var(--bs-secondary-color,#6b7280);font-weight:600;flex-shrink:0;line-height:1}
.pd-as-fld .ig input{border-radius:0 5px 5px 0;min-width:70px}
.pd-as-charged{display:flex;gap:8px;align-items:center;padding-bottom:2px}
.pd-as-charged label{font-size:.68rem;font-weight:500;display:flex;align-items:center;gap:3px;cursor:pointer;white-space:nowrap;color:var(--bs-body-color,#374151);margin:0}
.pd-as-charged input[type="radio"]{margin:0}

/* ─── Dark mode ─── */
[data-bs-theme=dark] .pd-as-add{background:rgba(var(--bs-primary-rgb),.1);border-color:rgba(var(--bs-primary-rgb),.25)}
[data-bs-theme=dark] .pd-as-add-disc{background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.25)}
[data-bs-theme=dark] .pd-as-add-reb{background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.25)}
[data-bs-theme=dark] .pd-as-row{background:var(--bs-body-bg);border-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .pd-as-row:hover{border-color:var(--bs-border-color,#5a5680)}
[data-bs-theme=dark] .pd-as-top{border-bottom-color:var(--bs-border-color,#4a4666)}
[data-bs-theme=dark] .pd-as-type.extras{background:rgba(14,165,233,.12);color:#38bdf8}
[data-bs-theme=dark] .pd-as-type.discount{background:rgba(245,158,11,.12);color:#fbbf24}
[data-bs-theme=dark] .pd-as-type.rebate{background:rgba(16,185,129,.12);color:#34d399}

/* ─── Mobile ─── */
@media(max-width:480px){
  .pd-as-body{gap:6px}
  .pd-as-fld.grow{flex:1 1 100%}
}
</style>

<script>
(function($){

  const del = {
    discount: new Set(), extras: new Set(), rebates: new Set(),
    sync: function(){
      $('[name="existing_row_delete_ids"]').val([...this.discount].join(','));
      $('[name="extras_delete_ids"]').val([...this.extras].join(','));
      $('[name="rebate_delete_ids"]').val([...this.rebates].join(','));
    }
  };

  function ensureAmountToggle($row){
    const rowId = $row.attr('id');
    const isYes = $row.find('input.charged_to_cust:checked').val() === 'Yes';
    $row.find('.cost_related_field_' + rowId).toggle(isYes);
    if(!isYes) $row.find('input.amount-field').val('');
  }

  function checkEmpty(){
    $('#pd_as_empty').toggle($('#pd_as_items .pd-as-row').length === 0);
  }

  function pick(obj, keys, defVal){
    if(!obj) return defVal;
    for(var i=0;i<keys.length;i++){ var k=keys[i]; if(obj[k]!==undefined && obj[k]!==null && String(obj[k]).trim()!=='') return obj[k]; }
    return defVal;
  }
  function normYesNo(v){
    v=(v==null)?'':String(v).trim(); if(!v) return '';
    var vv=v.toLowerCase();
    if(vv==='y'||vv==='yes'||vv==='1'||vv==='true') return 'Yes';
    if(vv==='n'||vv==='no'||vv==='0'||vv==='false') return 'No';
    return v;
  }
  function normMoney(v){ return (v==null)?'':String(v).trim(); }

  function renderDiscountRow(idx, row, mode){
    const id=pick(row,['id','row_id','cost_id','detail_id','tbl_id'],''),
          reason=pick(row,['reason','notes','description','short_desc'],''),
          charged=normYesNo(pick(row,['charged_to_customer','charged_to_cust','charged'],'')),
          cost=normMoney(pick(row,['cost_inc_gst','inc_gst_cost','cost','amount','price'],''));
    return `<div class="pd-as-row" id="D${idx}" data-type="discount">
      <div class="pd-as-top">
        <span class="pd-as-type discount">Discount</span>
        <i class="fas fa-trash pd-as-del ${mode==='update'?'remove_existing_discount':'remove_new'}" data-id="${id}" data-kind="discount" title="Remove"></i>
      </div>
      <div class="pd-as-body">
        <input type="hidden" name="discount_rows[]" value="${idx}"/>
        <input type="hidden" name="discount_action_${idx}" value="${mode}"/>
        ${mode==='update'?`<input type="hidden" name="discount_id_${idx}" value="${id}"/>`:''}
        <div class="pd-as-fld grow">
          <label>Reason</label>
          <input type="text" name="discount_reason_${idx}" value="${reason}" placeholder="Enter reason">
          <div class="invalid-feedback d-block pfi-err" data-field="discount_reason_${idx}"></div>
        </div>
        <div class="pd-as-fld">
          <label>Charged to customer</label>
          <div class="pd-as-charged">
            <label><input type="radio" name="charged_to_cust_D${idx}" value="Yes" class="charged_to_cust" ${charged==='Yes'?'checked':''}> Yes</label>
            <label><input type="radio" name="charged_to_cust_D${idx}" value="No" class="charged_to_cust" ${charged==='No'?'checked':''}> No</label>
          </div>
          <div class="invalid-feedback d-block pfi-err" data-field="charged_to_cust_D${idx}"></div>
        </div>
        <div class="pd-as-fld cost_related_field_D${idx}" style="${charged==='Yes'?'':'display:none'}">
          <label>Amount</label>
          <div class="ig"><span>$</span><input type="text" name="discount_inc_gst_cost_D${idx}" value="${cost}" class="amount-field"></div>
          <div class="invalid-feedback d-block pfi-err" data-field="discount_inc_gst_cost_D${idx}"></div>
        </div>
      </div>
    </div>`;
  }

  function renderExtrasRow(idx, row, mode){
    const id=pick(row,['id','row_id','cost_id','detail_id','tbl_id'],''),
          reason=pick(row,['reason','notes','description','short_desc'],''),
          charged=normYesNo(pick(row,['charged_to_customer','charged_to_cust','charged'],'')),
          cost=normMoney(pick(row,['cost_inc_gst','inc_gst_cost','cost','amount','price'],''));
    return `<div class="pd-as-row" id="E${idx}" data-type="extras">
      <div class="pd-as-top">
        <span class="pd-as-type extras">Extra</span>
        <i class="fas fa-trash pd-as-del ${mode==='update'?'remove_existing_extras':'remove_new'}" data-id="${id}" data-kind="extras" title="Remove"></i>
      </div>
      <div class="pd-as-body">
        <input type="hidden" name="extras_rows[]" value="${idx}"/>
        <input type="hidden" name="extras_action_${idx}" value="${mode}"/>
        ${mode==='update'?`<input type="hidden" name="extras_id_${idx}" value="${id}"/>`:''}
        <div class="pd-as-fld grow">
          <label>Reason</label>
          <input type="text" name="extras_reason_${idx}" value="${reason}" placeholder="Enter reason">
          <div class="invalid-feedback d-block pfi-err" data-field="extras_reason_${idx}"></div>
        </div>
        <div class="pd-as-fld">
          <label>Charged to customer</label>
          <div class="pd-as-charged">
            <label><input type="radio" name="charged_to_cust_E${idx}" value="Yes" class="charged_to_cust" ${charged==='Yes'?'checked':''}> Yes</label>
            <label><input type="radio" name="charged_to_cust_E${idx}" value="No" class="charged_to_cust" ${charged==='No'?'checked':''}> No</label>
          </div>
          <div class="invalid-feedback d-block pfi-err" data-field="charged_to_cust_E${idx}"></div>
        </div>
        <div class="pd-as-fld cost_related_field_E${idx}" style="${charged==='Yes'?'':'display:none'}">
          <label>Amount</label>
          <div class="ig"><span>$</span><input type="text" name="extras_inc_gst_cost_E${idx}" value="${cost}" class="amount-field"></div>
          <div class="invalid-feedback d-block pfi-err" data-field="extras_inc_gst_cost_E${idx}"></div>
        </div>
      </div>
    </div>`;
  }

  function renderRebateRow(idx, row, mode){
    const id=row&&row.id?row.id:'', rebateType=row&&row.rebate_type?String(row.rebate_type):'', amount=row&&row.rebate_amount?row.rebate_amount:'';
    let opt='<option value="">-- Select rebate --</option>';
    if(Array.isArray(window.arRebates)) window.arRebates.forEach(function(v){
      opt+='<option value="'+v.id+'" data-rebate_amount="'+v.rebate_amount+'"'+(rebateType&&rebateType===String(v.id)?' selected':'')+'>'+v.rebate_type+'</option>';
    });
    return `<div class="pd-as-row" id="R${idx}" data-type="rebate">
      <div class="pd-as-top">
        <span class="pd-as-type rebate">Rebate</span>
        <i class="fas fa-trash pd-as-del ${mode==='update'?'remove_existing_rebate':'remove_new'}" data-id="${id}" data-kind="rebates" title="Remove"></i>
      </div>
      <div class="pd-as-body">
        <input type="hidden" name="rebates_rows[]" value="${idx}"/>
        <input type="hidden" name="rebate_action_${idx}" value="${mode}"/>
        ${mode==='update'?'<input type="hidden" name="rebate_id_'+idx+'" value="'+id+'"/>':''}
        <div class="pd-as-fld grow">
          <label>Rebate type</label>
          <select name="rebate_type_${idx}" class="rebate_type">${opt}</select>
          <div class="invalid-feedback d-block pfi-err" data-field="rebate_type_${idx}"></div>
        </div>
        <div class="pd-as-fld">
          <label>Amount</label>
          <div class="ig"><span>$</span><input type="text" name="rebate_amount_R${idx}" value="${amount}" class="amount-field"></div>
          <div class="invalid-feedback d-block pfi-err" data-field="rebate_amount_R${idx}"></div>
        </div>
      </div>
    </div>`;
  }

  let dIdx=100, eIdx=200, rIdx=300;
  function bootExisting(){
    if(Array.isArray(window.existing_discount)) window.existing_discount.forEach(function(r){ dIdx++; $('#discount_rows').append(renderDiscountRow(dIdx,r,'update')); });
    if(Array.isArray(window.existing_extras)) window.existing_extras.forEach(function(r){ eIdx++; $('#extras_rows').append(renderExtrasRow(eIdx,r,'update')); });
    if(Array.isArray(window.existing_rebates)) window.existing_rebates.forEach(function(r){ rIdx++; $('#rebates_rows').append(renderRebateRow(rIdx,r,'update')); });
    checkEmpty();
  }

  $(document).off('click','#add_new_row').on('click','#add_new_row',function(e){ e.preventDefault(); dIdx++; $('#discount_rows').append(renderDiscountRow(dIdx,null,'add')); checkEmpty(); });
  $(document).off('click','#add_extra_row').on('click','#add_extra_row',function(e){ e.preventDefault(); eIdx++; $('#extras_rows').append(renderExtrasRow(eIdx,null,'add')); checkEmpty(); });
  $(document).off('click','#add_rebates_row').on('click','#add_rebates_row',function(e){ e.preventDefault(); rIdx++; $('#rebates_rows').append(renderRebateRow(rIdx,null,'add')); checkEmpty(); });

  $(document).off('click','.remove_existing_discount').on('click','.remove_existing_discount',function(){ var id=parseInt($(this).data('id')||0,10); if(id>0) del.discount.add(id); del.sync(); $(this).closest('.pd-as-row').remove(); checkEmpty(); });
  $(document).off('click','.remove_existing_extras').on('click','.remove_existing_extras',function(){ var id=parseInt($(this).data('id')||0,10); if(id>0) del.extras.add(id); del.sync(); $(this).closest('.pd-as-row').remove(); checkEmpty(); });
  $(document).off('click','.remove_existing_rebate').on('click','.remove_existing_rebate',function(){ var id=parseInt($(this).data('id')||0,10); if(id>0) del.rebates.add(id); del.sync(); $(this).closest('.pd-as-row').remove(); checkEmpty(); });
  $(document).off('click','.remove_new').on('click','.remove_new',function(){ $(this).closest('.pd-as-row').remove(); checkEmpty(); });

  $(document).off('change','input.charged_to_cust').on('change','input.charged_to_cust',function(){ ensureAmountToggle($(this).closest('.pd-as-row')); });
  $(document).on('change','.rebate_type',function(){
    var rowId=$(this).closest('.pd-as-row').attr('id');
    var amt=$('[name="rebate_type_'+rowId.substring(1)+'"] option:selected').attr('data-rebate_amount');
    $('[name="rebate_amount_'+rowId+'"]').val(amt??0);
  });

  $(function(){ bootExisting(); });

})(jQuery);
</script>
