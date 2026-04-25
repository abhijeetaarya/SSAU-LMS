<?php //echo "<pre>";print_r($rebate_applied); ?>
<div class="row">
	<div class="col-md-12 col-lg-12">
		<?php echo form_open('salesform-api/pricing_form_post','id="offcanvas_form"'); ?>
		<?= csrf_field() ?>
		<input type="hidden" name="lead_id" value="<?php echo esc($lead_id); ?>"/>
		<input type="hidden" name="sid" value="<?php echo esc($sid); ?>"/>
		<div class="card mb-3">
			<div class="card-body">
				<div class="pricing-actions mb-3">
					<a class="btn btn-sm btn-primary text-uppercase" href="javascript:void(0)" id="add_extra_row">Add Extras</a>
					<?php if($rebate_applied == "Yes"){?>
					<a class="btn btn-sm btn-primary text-uppercase" href="javascript:void(0)" id="add_rebates_row">Add Rebates</a>
					<?php } ?>
					<a class="btn btn-sm btn-primary text-uppercase" href="javascript:void(0)" id="add_new_row">Add Discount</a>
				</div>
				<div class="row">
					<div class="col-sm-12 table-responsive">
						<table class="table table-sm table-bordered pricing-table">
							<tbody id="extras_rows" style="background-color: cornsilk;"></tbody>
							<tbody id="discount_rows" style="background-color: antiquewhite;"></tbody>
							<?php if($rebate_applied == "Yes"){?>
							<tbody id="rebates_rows" style="background-color: lightgoldenrodyellow;"></tbody>
							<?php } ?>
						</table>
					</div>
				</div>
				<div class="row">
					<div class="col-sm-12 table-responsive">
						<table class="summary-table" style="width:100%; padding:15px 5px; border-collapse: collapse;">
							<tbody>
								<tr style="background-color:#F2F2F2;">
									<td style="font-size:13px; color:#200300; border-right:1px solid #DEEAF6; padding:4px 5px;">
										<b>Subtotal incl. GST</b>
									</td>
									<td class="amount-cell" style="font-size:13px; color:#200300; width:3.5cm; padding:4px 15px;">
										$ <span id="total_inc_gst_cost"><?php echo $arSystemData['total_inc_gst_cost'];?></span>
										<input type="hidden" name="total_inc_gst_cost" value="<?php echo $arSystemData['total_inc_gst_cost'];?>"/>
									</td>
								</tr>
								<tr style="background-color:#F2F2F2;">
									<td style="font-size:13px; color:#200300; border-right:1px solid #DEEAF6; padding:4px 5px;">
										<b>Included GST</b>
									</td>
									<td class="amount-cell" style="font-size:13px; color:#200300; width:3.5cm; padding:4px 15px;">
										$ <span id="total_gst_cost"><?php echo $arSystemData['total_gst_cost'];?></span>
										<input type="hidden" name="total_gst_cost" value="<?php echo $arSystemData['total_gst_cost'];?>"/>
									</td>
								</tr>
								<?php if($arProductSummary['pv_size'] > 0 ){?>
								<tr style="background-color:#F2F2F2;">
									<td style="font-size:13px; color:#200300; border-right:1px solid #DEEAF6; padding:4px 5px;">
										<b>
											<input type="text" name="no_stc" value="<?php echo $arSystemData['no_stc'];?>" style="width: 50px;"/>
											PV STC x $ 
											<input type="text" name="stc_rate" value="<?php echo $arSystemData['stc_rate'];?>" style="width: 50px;" />
										</b>
									</td>
									<td class="amount-cell" style="font-size:13px; color:#200300; width:3.5cm; padding:4px 15px;">
										$ <span id="stc_price"><?php echo $arSystemData['stc_price'];?></span>
										<input type="hidden" name="stc_price" value="<?php echo $arSystemData['stc_price'];?>"/>
									</td>
								</tr>
								<?php } ?>
								<?php if($arProductSummary['battery_size'] > 0 ){?>
								<tr style="background-color:#F2F2F2;">
									<td style="font-size:13px; color:#200300; border-right:1px solid #DEEAF6; padding:4px 5px;">
										<b>
											<input type="text" name="no_battery_stc" value="<?php echo $arSystemData['no_battery_stc'];?>" style="width: 50px;"/>
											BTY STC x $ 
											<input type="text" name="battery_stc_rate" value="<?php echo $arSystemData['battery_stc_rate'];?>" style="width: 50px;" />
										</b>
									</td>
									<td class="amount-cell" style="font-size:13px; color:#200300; width:3.5cm; padding:4px 15px;">
										$ <span id="battery_stc_price"><?php echo $arSystemData['battery_stc_price'];?></span>
										<input type="hidden" name="battery_stc_price" value="<?php echo $arSystemData['battery_stc_price'];?>"/>
									</td>
								</tr>
								<?php } ?>
								<tr style="background-color:#E7E6E6;">
									<td style="font-size:13px; color:#200300; border-right:1px solid #DEEAF6; padding:4px 5px;">
										<b>Out of the pocket cost (inc. GST)</b>
									</td>
									<td class="amount-cell" style="font-size:13px; color:#200300; width:3.5cm; padding:4px 15px;">
										$ <span id="pocket_cost"><?php echo $arSystemData['pocket_cost'];?></span>
										<input type="hidden" name="pocket_cost" value="<?php echo $arSystemData['pocket_cost'];?>" readonly />
									</td>
								</tr>
								<tr style="background-color:#E7E6E6;">
									<td style="font-size:13px; color:#200300; border-right:1px solid #DEEAF6; padding:4px 5px;">
										<b>Charged to the customer</b>
									</td>
									<td class="amount-cell" style="font-size:13px; color:#200300; width:3.5cm; padding:4px 15px;">
										<div style="width:150px;margin:0 0 0 auto">
											<div class="input-group input-group-sm">
												<span class="input-group-text">$</span>
												<input type="text" name="charged_to_customer" value="<?php echo $arSystemData['charged_to_customer'];?>" class="form-control numberndecimal charged_to_customer"/>
											</div>
										</div>
									</td>
								</tr>
								<tr style="background-color:#E7E6E6;">
									<td colspan="2" style="padding:8px;">
										<textarea name="system_cost_comment" class="form-control" placeholder="Write your system cost comment here" rows="2"><?php echo $arSystemData['system_cost_comment'];?></textarea>
									</td>
								</tr>
								<tr style="background-color:#F2F2F2;">
									<td colspan="2" style="padding:8px;">
										<div class="d-flex justify-content-center">
											<div class="d-flex flex-wrap">
												<div class="p-2 flex-fill">
													<label class="form-label">Initial deposit required? *</label>
													<div class="d-flex">
														<div class="form-check mb-2 me-2">
															<input type="radio" name="initial_deposit_required" value="Yes" class="form-check-input">
															<label class="form-check-label">Yes</label>
														</div>
														<div class="form-check mb-2 me-2">
															<input type="radio" name="initial_deposit_required" value="No" class="form-check-input" checked>
															<label class="form-check-label">No</label>
														</div>
													</div>
													<span class="text-danger" id="error_initial_deposit_required"></span>
												</div>
												<div class="p-2 flex-fill" id="initial_amount_div" style="display:none;">
													<label class="form-label">Initial deposit amount</label>
													<div class="input-group input-group-sm">
														<span class="input-group-text">$</span>
														<input type="text" name="initial_deposit_amount" value="<?php echo $arSystemData['initial_deposit_amount'];?>" class="form-control numberndecimal" placeholder="Initial deposit amount">
													</div>
													<span class="text-danger" id="error_initial_deposit_amount"></span>
												</div>
												<div class="p-2 flex-fill">
													<label class="form-label">Finance applied ?</label>
													<div class="d-flex">
														<div class="form-check mb-2 me-2">
															<input type="radio" name="finance_applied" value="Yes" class="form-check-input">
															<label class="form-check-label">Yes</label>
														</div>
														<div class="form-check mb-2 me-2">
															<input type="radio" name="finance_applied" value="No" class="form-check-input" checked>
															<label class="form-check-label">No</label>
														</div>
													</div>
													<span class="text-danger" id="error_finance_applied"></span>
												</div>
											</div>
										</div>
									</td>
								</tr>
								<tr id="finance_section" style="display:none;">
									<td colspan="2" style="padding:8px;">
										<h4 class="header-title mt-2 me-3">FINANCE DETAIL</h4>
										<div class="finance-grid">
											<div>
												<label>Finance company</label>
												<select name="finance_company" class="form-control">
													<option value="">---Select One---</option>
													<?php foreach($arFinanceCompany as $company){?>
													<option value="<?php echo $company['id'];?>"><?php echo $company['name'];?></option>	
													<?php } ?>
												</select>
												<span class="text-danger" id="error_finance_company"></span>
											</div>
											<div>
												<label>Financed amount</label>
												<div class="input-group input-group-sm">
													<span class="input-group-text">$</span>
													<input type="text" name="financed_amount" value="<?php echo $arSystemData['financed_amount'];?>" class="form-control numberndecimal" placeholder="Financed amount">
												</div>
												<span class="text-danger" id="error_financed_amount"></span>
											</div>
											<div>
												<label>Finance fee</label>
												<div class="input-group input-group-sm">
													<span class="input-group-text">$</span>
													<input type="text" name="finance_fee" value="<?php echo $arSystemData['finance_fee'];?>" class="form-control numberndecimal" placeholder="Finance fee">
												</div>
												<span class="text-danger" id="error_finance_fee"></span>
											</div>
											<div>
												<label>Repayment amount</label>
												<div class="input-group input-group-sm">
													<span class="input-group-text">$</span>
													<input type="text" name="finance_installment_amount" value="<?php echo $arSystemData['finance_installment_amount'];?>" class="form-control numberndecimal" placeholder="Instalment amount">
												</div>
												<span class="text-danger" id="error_finance_installment_amount"></span>
											</div>
											<div>
												<label>Repayment period</label>
												<input type="text" name="finance_period" value="<?php echo $arSystemData['finance_period'];?>" class="form-control onlynumber" placeholder="Finance period">
												<span class="text-danger" id="error_finance_period"></span>
											</div>
											<div>
												<label class="control-label bold">Repayment term</label>
												<select name="finance_term" class="form-control finance_term">
													<option value="">Repayment Term</option>
													<option value="Weekly">Weekly</option>
													<option value="Fortnightly">Fortnightly</option>
													<option value="Monthly">Monthly</option>
												</select>
												<span class="text-danger" id="error_finance_term"></span>
											</div>
										</div>
									</td>
								</tr>
							</tbody>
						</table>
						<input type="hidden" name="existing_row_delete_ids" value=""/>
						<input type="hidden" name="extras_delete_ids" value=""/>
						<input type="hidden" name="rebate_delete_ids" value=""/>
					</div>
				</div>
			</div><!-- card-body -->
		</div><!-- card -->
		<?php echo form_close(); ?>
	</div>
</div>

<?php echo $phptojs; ?>

<script>
(function($){

  // ====== delete tracking ======
  const del = {
    discount: new Set(),
    extras: new Set(),
    rebates: new Set(),
    sync: function(){
      $('[name="existing_row_delete_ids"]').val([...this.discount].join(','));
      $('[name="extras_delete_ids"]').val([...this.extras].join(','));
      $('[name="rebate_delete_ids"]').val([...this.rebates].join(','));
    }
  };

  // ====== helpers ======
  function money(v){
    v = parseFloat(v);
    if (isNaN(v)) v = 0;
    return v;
  }

  function ensureAmountToggle($tr){
    const rowId = $tr.attr('id'); // e.g. E201 / D101
    const $yesNo = $tr.find('input.charged_to_cust:checked');
    const isYes = ($yesNo.val() === 'Yes');
    $tr.find('.cost_related_field_' + rowId).toggle(isYes);
    if(!isYes){
      // clear amount so server stores 0
      $tr.find('input.amount-field').val('');
    }
  }

  // ====== renderers ======
  function renderDiscountRow(idx, row, mode){
    // mode: 'add' | 'update'
    const idAttr = row && row.id ? row.id : '';
    const reason = row && row.reason ? row.reason : '';
    const charged = row && row.charged_to_customer ? row.charged_to_customer : '';
    const cost = row && row.cost_inc_gst ? row.cost_inc_gst : '';

    return `
      <tr id="D${idx}">
        <td style="width:140px">
          <span class="btn btn-sm btn-danger ${mode==='update'?'remove_existing_discount':'remove_new'}"
                data-id="${idAttr}" data-kind="discount">
            <i class="fas fa-trash"></i>
          </span>
          &nbsp;Discount
          <input type="hidden" name="discount_rows[]" value="${idx}"/>
          <input type="hidden" name="discount_action_${idx}" value="${mode}"/>
          ${mode==='update' ? `<input type="hidden" name="discount_id_${idx}" value="${idAttr}"/>` : ``}
        </td>

        <td>
          <textarea rows="1" name="discount_reason_${idx}" style="width:100%">${reason}</textarea>
          <br><div class="invalid-feedback" data-field="discount_reason_${idx}"></div>
        </td>

        <td style="width:200px">
          Charged to customer?<br>
          <label class="me-2">
            <input type="radio" name="charged_to_cust_D${idx}" value="Yes"
                   class="charged_to_cust" data-field="discount" ${charged==='Yes'?'checked':''}> Yes
          </label>
          <label>
            <input type="radio" name="charged_to_cust_D${idx}" value="No"
                   class="charged_to_cust" data-field="discount" ${charged==='No'?'checked':''}> No
          </label>
          <br><div class="invalid-feedback" data-field="charged_to_cust_D${idx}"></div>
        </td>

        <td style="width:180px">
          <span class="cost_related_field_D${idx}" style="${charged==='Yes'?'':'display:none;'}">
            $ <input type="text" name="discount_inc_gst_cost_D${idx}"
                     value="${cost}" class="form-control form-control-sm calculate_pricing amount-field"
                     data-field="discount" style="width:120px; display:inline-block;">
          </span>
          <br><div class="invalid-feedback" data-field="discount_inc_gst_cost_D${idx}"></div>
        </td>
      </tr>
    `;
  }

  function renderExtrasRow(idx, row, mode){
    const idAttr = row && row.id ? row.id : '';
    const reason = row && row.reason ? row.reason : '';
    const charged = row && row.charged_to_customer ? row.charged_to_customer : '';
    const cost = row && row.cost_inc_gst ? row.cost_inc_gst : '';

    return `
      <tr id="E${idx}">
        <td style="width:140px">
          <span class="btn btn-sm btn-danger ${mode==='update'?'remove_existing_extras':'remove_new'}"
                data-id="${idAttr}" data-kind="extras">
            <i class="fas fa-trash"></i>
          </span>
          &nbsp;Extras
          <input type="hidden" name="extras_rows[]" value="${idx}"/>
          <input type="hidden" name="extras_action_${idx}" value="${mode}"/>
          ${mode==='update' ? `<input type="hidden" name="extras_id_${idx}" value="${idAttr}"/>` : ``}
        </td>

        <td>
          <textarea rows="1" name="extras_reason_${idx}" style="width:100%">${reason}</textarea>
          <br><div class="invalid-feedback" data-field="extras_reason_${idx}"></div>
        </td>

        <td style="width:200px">
          Charged to customer?<br>
          <label class="me-2">
            <input type="radio" name="charged_to_cust_E${idx}" value="Yes"
                   class="charged_to_cust" data-field="extras" ${charged==='Yes'?'checked':''}> Yes
          </label>
          <label>
            <input type="radio" name="charged_to_cust_E${idx}" value="No"
                   class="charged_to_cust" data-field="extras" ${charged==='No'?'checked':''}> No
          </label>
          <br><div class="invalid-feedback" data-field="charged_to_cust_E${idx}"></div>
        </td>

        <td style="width:180px">
          <span class="cost_related_field_E${idx}" style="${charged==='Yes'?'':'display:none;'}">
            $ <input type="text" name="extras_inc_gst_cost_E${idx}"
                     value="${cost}" class="form-control form-control-sm calculate_pricing amount-field"
                     data-field="extras" style="width:120px; display:inline-block;">
          </span>
          <br><div class="invalid-feedback" data-field="extras_inc_gst_cost_E${idx}"></div>
        </td>
      </tr>
    `;
  }

  function renderRebateRow(idx, row, mode){
    const idAttr = row && row.id ? row.id : '';
    const rebateType = row && row.rebate_type ? String(row.rebate_type) : '';
    const amount = row && row.rebate_amount ? row.rebate_amount : '';

    let opt = `<option value="">---Select One---</option>`;
    if (Array.isArray(window.arRebates)) {
      window.arRebates.forEach(function(v){
        const sel = (rebateType && rebateType === String(v.id)) ? 'selected' : '';
        opt += `<option value="${v.id}" data-rebate_amount="${v.rebate_amount}" ${sel}>${v.rebate_type}</option>`;
      });
    }

    return `
      <tr id="R${idx}">
        <td style="width:140px">
          <span class="btn btn-sm btn-danger ${mode==='update'?'remove_existing_rebate':'remove_new'}"
                data-id="${idAttr}" data-kind="rebates">
            <i class="fas fa-trash"></i>
          </span>
          &nbsp;Rebate
          <input type="hidden" name="rebates_rows[]" value="${idx}"/>
          <input type="hidden" name="rebate_action_${idx}" value="${mode}"/>
          ${mode==='update' ? `<input type="hidden" name="rebate_id_${idx}" value="${idAttr}"/>` : ``}
        </td>

        <td colspan="2">
          <select name="rebate_type_${idx}" class="form-control form-control-sm rebate_type">${opt}</select>
          <br><div class="invalid-feedback" data-field="rebate_type_${idx}"></div>
        </td>

        <td style="width:180px">
          $ <input type="text" name="rebate_amount_R${idx}" value="${amount}"
                   class="form-control form-control-sm calculate_pricing rebates_inc_gst_cost amount-field"
                   data-field="rebates" style="width:120px; display:inline-block;">
          <br><div class="invalid-feedback" data-field="rebate_amount_R${idx}"></div>
        </td>
      </tr>
    `;
  }

  // ====== init existing rows (optional) ======
  let dIdx = 100, eIdx = 200, rIdx = 300;

  function bootExisting(){
    if (Array.isArray(window.existing_discount)) {
      window.existing_discount.forEach(function(row){
        dIdx++;
        $('#discount_rows').append(renderDiscountRow(dIdx, row, 'update'));
      });
    }
    if (Array.isArray(window.existing_extras)) {
      window.existing_extras.forEach(function(row){
        eIdx++;
        $('#extras_rows').append(renderExtrasRow(eIdx, row, 'update'));
      });
    }
    if (Array.isArray(window.existing_rebates)) {
      window.existing_rebates.forEach(function(row){
        rIdx++;
        $('#rebates_rows').append(renderRebateRow(rIdx, row, 'update'));
      });
    }
  }

  // ====== add buttons ======
  $(document)
	.off('click', '#add_new_row')
	.on('click', '#add_new_row', function(e){
    e.preventDefault();
    dIdx++;
    $('#discount_rows').append(renderDiscountRow(dIdx, null, 'add'));
  });

  $(document)
  .off('click', '#add_extra_row')
  .on('click', '#add_extra_row', function(e){
    e.preventDefault();
    eIdx++;
    $('#extras_rows').append(renderExtrasRow(eIdx, null, 'add'));
  });

  $(document)
  .off('click', '#add_rebates_row')
  .on('click', '#add_rebates_row', function(e){
    e.preventDefault();
    rIdx++;
    $('#rebates_rows').append(renderRebateRow(rIdx, null, 'add'));
  });

  // ====== remove handlers ======
  $(document)
	.off('click', '.remove_existing_discount')
	.on('click', '.remove_existing_discount', function(){
    const id = parseInt($(this).data('id') || 0, 10);
    if (id > 0) del.discount.add(id);
    del.sync();
    $(this).closest('tr').remove();
    calculate_pricing();
  });

  $(document)
	.off('click', '.remove_existing_extras')
	.on('click', '.remove_existing_extras', function(){
    const id = parseInt($(this).data('id') || 0, 10);
    if (id > 0) del.extras.add(id);
    del.sync();
    $(this).closest('tr').remove();
    calculate_pricing();
  });

  $(document)
	.off('click', '.remove_existing_rebate')
	.on('click', '.remove_existing_rebate', function(){
    const id = parseInt($(this).data('id') || 0, 10);
    if (id > 0) del.rebates.add(id);
    del.sync();
    $(this).closest('tr').remove();
    calculate_pricing();
  });

  // remove newly added rows (no delete id)
  $(document)
	.off('click', '.remove_new')
	.on('click', '.remove_new', function(){
    $(this).closest('tr').remove();
    calculate_pricing();
  });

  // ====== charged toggle ======
  $(document)
	.off('change', 'input.charged_to_cust')
	.on('change', 'input.charged_to_cust', function(){
    const $tr = $(this).closest('tr');
    ensureAmountToggle($tr);
    calculate_pricing();
  });

  // ====== initial deposit toggle ======
  $(document)
	.off('change', '[name="initial_deposit_required"]')
	.on('change', '[name="initial_deposit_required"]', function(){
    $('#initial_amount_div').toggle($(this).val() === 'Yes');
  });

  // ====== finance toggle ======
  $(document)
	.off('change', '[name="finance_applied"]')
	.on('change', '[name="finance_applied"]', function(){
    const yes = ($(this).val() === 'Yes');
    $('#finance_section').toggle(yes);
    if(!yes){
      $('[name="finance_company"]').val('');
      $('[name="financed_amount"]').val('');
      $('[name="finance_fee"]').val('');
      $('[name="finance_installment_amount"]').val('');
      $('[name="finance_period"]').val('');
      $('[name="finance_term"]').val('');
    }
  });

	// ====== pricing calc ======
	function calculate_pricing(){
		// charged_to_customer is the "base"
		let subtotal = money($('[name="charged_to_customer"]').val());

		// rebates always add
		$('.rebates_inc_gst_cost').each(function(){
			subtotal += money($(this).val());
		});

		// extras add only if charged Yes
		$('#extras_rows tr').each(function(){
			const id = $(this).attr('id'); // E201
			const yes = $(this).find(`input[name="charged_to_cust_${id}"]:checked`).val() === 'Yes';
			if(yes){
				subtotal += money($(this).find('input.amount-field').val());
			}
		});

		// discount subtract only if charged Yes
		$('#discount_rows tr').each(function(){
			const id = $(this).attr('id'); // D101
			const yes = $(this).find(`input[name="charged_to_cust_${id}"]:checked`).val() === 'Yes';
			if(yes){
				subtotal -= money($(this).find('input.amount-field').val());
			}
		});
		
		const stcPrice        = money($('[name="stc_price"]').val());
		const batteryStcPrice = money($('[name="battery_stc_price"]').val());
		
		subtotal += stcPrice;
		subtotal += batteryStcPrice;
		
		const gstPercent = money(window.gst_percent || 0);
		const gstAmt = (gstPercent > 0) ? (subtotal * gstPercent) / (100 + gstPercent) : 0;
		const pocket = subtotal - money(window.stc_price || 0) - money(window.battery_stc_price || 0);

		$('#total_inc_gst_cost').text(subtotal.toFixed(2));
		$('[name="total_inc_gst_cost"]').val(subtotal.toFixed(2));

		$('#total_gst_cost').text(gstAmt.toFixed(2));
		$('[name="total_gst_cost"]').val(gstAmt.toFixed(2));

		$('[name="total_ex_gst_cost"]').val((subtotal - gstAmt).toFixed(2));

		$('#pocket_cost').text(pocket.toFixed(2));
		$('[name="pocket_cost"]').val(pocket.toFixed(2));
		}

		$(document).on('keyup change', '.calculate_pricing, [name="charged_to_customer"]', function(){
		calculate_pricing();
	});
	
	function num(v){
		v = (v ?? '').toString().replace(/,/g,'').trim();
		const n = parseFloat(v);
		return isNaN(n) ? 0 : n;
	}

	function setMoney($el, value){
		const v = num(value);
		$el.text(v.toFixed(2));
	}

	function recalcStc(){
		const noStc  = num($('[name="no_stc"]').val());
		const rate   = num($('[name="stc_rate"]').val());
		const price  = noStc * rate;

		setMoney($('#stc_price'), price);
		$('[name="stc_price"]').val(price.toFixed(2));
		
		window.stc_price = price;

		if (typeof calculate_pricing === 'function') calculate_pricing();
	}

	function recalcBatteryStc(){
		const noBty = num($('[name="no_battery_stc"]').val());
		const rate  = num($('[name="battery_stc_rate"]').val());
		const price = noBty * rate;

		setMoney($('#battery_stc_price'), price);
		$('[name="battery_stc_price"]').val(price.toFixed(2));

		window.battery_stc_price = price;

		if (typeof calculate_pricing === 'function') calculate_pricing();
	}

	// PV STC
	$(document).on('keyup change', '[name="no_stc"], [name="stc_rate"]', function(){
		recalcStc();
	});

	// Battery STC
	$(document).on('keyup change', '[name="no_battery_stc"], [name="battery_stc_rate"]', function(){
		recalcBatteryStc();
	});
	
	// Rebate changes
	$(document).on('change', '.rebate_type', function(){
		
		const rowId			= $(this).closest('tr').attr('id');
		const rebateAmount 	= $('[name="rebate_type_'+rowId.substring(1)+'"] option:selected').attr('data-rebate_amount');
		$('[name="rebate_amount_'+rowId+'"]').val(rebateAmount??0);
		
		if (typeof calculate_pricing === 'function') calculate_pricing();
	});
  

	// ====== boot ======
	$(function(){
		bootExisting();
		calculate_pricing();
		recalcStc();
		recalcBatteryStc();
	});

})(jQuery);
</script>
