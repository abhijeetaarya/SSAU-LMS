<?php
/**
 * Inline single-product add form — matches demo UX.
 * Shows ONE empty row in a 6-column grid with Save/Cancel/Close.
 * Product lookup data injected as JS globals for cascading dropdowns.
 * NO <form> element — saves via plain $.ajax data object (same as edit/delete).
 */
?>
<?= $phptojs ?>
<div class="pfi-top">
	<span><i class="fas fa-plus-circle me-1" style="color:var(--bs-primary,#696cff)"></i> Add Product</span>
	<button type="button" class="btn btn-sm btn-outline-secondary pfi-close-btn" style="font-size:.58rem;padding:1px 6px;border-radius:3px"><i class="fas fa-times"></i></button>
</div>
<div class="pfi-g" id="pfi_fields_<?= $sid ?>">
	<div>
		<label>Product</label>
		<select class="pfi-pid"><option value="">--Select--</option>
		<?php foreach($arProduct ?? [] as $p){ ?>
		<option value="<?= $p['id'] ?>"><?= esc($p['name']) ?></option>
		<?php } ?>
		</select>
		<span class="text-danger pfi-err" data-field="pid"></span>
	</div>
	<div>
		<label>Brand</label>
		<select class="pfi-pbid"><option value="">--Select--</option></select>
		<span class="text-danger pfi-err" data-field="pbid"></span>
	</div>
	<div>
		<label>Size</label>
		<select class="pfi-psid"><option value="">--Select--</option></select>
		<span class="text-danger pfi-err" data-field="psid"></span>
	</div>
	<div>
		<label>Model</label>
		<select class="pfi-pmid"><option value="">--Select--</option></select>
		<span class="text-danger pfi-err" data-field="pmid"></span>
	</div>
	<div>
		<label>Qty</label>
		<input type="text" class="pfi-qty onlynumber" placeholder="0">
		<span class="text-danger pfi-err" data-field="product_no"></span>
	</div>
	<div>
		<label>System Size</label>
		<input type="text" class="pfi-syssize" readonly placeholder="Auto" style="background:#f3f4f6;color:#6b7280">
	</div>
</div>
<div class="pfi-actions">
	<button type="button" class="btn btn-outline-secondary pfi-close-btn">Cancel</button>
	<button type="button" class="btn btn-primary pfi-save-btn" id="pfi_save_<?= $sid ?>"><i class="fas fa-check me-1"></i>Save</button>
</div>
<script>
(function(){
	var SID = <?= (int)$sid ?>;
	var LEAD = <?= (int)$lead_id ?>;
	var $c = $('#sys_'+SID+'_product_form');
	var saving = false;

	function setOpts($s,list,vk,lk,sel){
		var h='<option value="">--Select--</option>';
		if(list)for(var i=0;i<list.length;i++){var s=(sel!=null&&String(sel)===String(list[i][vk]))?' selected':'';h+='<option value="'+list[i][vk]+'"'+s+'>'+list[i][lk]+'</option>';}
		$s.html(h);
	}
	function recalc(){
		var pid=$c.find('.pfi-pid').val(),
			txt=$c.find('.pfi-psid option:selected').text(),
			sz=(txt&&txt!=='--Select--')?parseFloat(txt):0,
			qty=parseFloat($c.find('.pfi-qty').val()||0);
		if(!pid||!sz||!qty){$c.find('.pfi-syssize').val('');return;}
		$c.find('.pfi-syssize').val(((String(pid)==='1')?(sz*qty)/1000:(sz*qty)).toFixed(2));
	}

	$c.off('.pfi');
	$c.on('change.pfi','.pfi-pid',function(){
		var v=$(this).val();
		setOpts($c.find('.pfi-pbid'),(v&&window.arBrands&&window.arBrands[v])?window.arBrands[v]:[],'id','brand',null);
		setOpts($c.find('.pfi-psid'),[],'id','size',null);
		setOpts($c.find('.pfi-pmid'),[],'id','model',null);
		$c.find('.pfi-syssize').val('');
	});
	$c.on('change.pfi','.pfi-pbid',function(){
		var v=$(this).val();
		setOpts($c.find('.pfi-psid'),(v&&window.arSize&&window.arSize[v])?window.arSize[v]:[],'id','size',null);
		setOpts($c.find('.pfi-pmid'),[],'id','model',null);
		$c.find('.pfi-syssize').val('');
	});
	$c.on('change.pfi','.pfi-psid',function(){
		var v=$(this).val();
		setOpts($c.find('.pfi-pmid'),(v&&window.arModel&&window.arModel[v])?window.arModel[v]:[],'id','model',null);
		recalc();
	});
	$c.on('change.pfi','.pfi-pmid',function(){ recalc(); });
	$c.on('keyup.pfi change.pfi','.pfi-qty',function(){ recalc(); });
	$c.on('click.pfi','.pfi-close-btn',function(){ $c.off('.pfi').removeClass('show').hide().empty(); });

	$c.on('click.pfi','.pfi-save-btn',function(){
		if(saving) return;
		saving = true;
		var $btn=$(this);
		$c.find('.pfi-err').text('');

		var data = {
			lead_id: LEAD, sid: SID,
			'prow[]': 1,
			pid_1: $c.find('.pfi-pid').val(),
			pbid_1: $c.find('.pfi-pbid').val(),
			psid_1: $c.find('.pfi-psid').val(),
			pmid_1: $c.find('.pfi-pmid').val(),
			product_no_1: $c.find('.pfi-qty').val(),
			system_size_1: $c.find('.pfi-syssize').val(),
			delete_item: ''
		};

		$btn.prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
		$.ajax({
			type:'POST', url: BASE_URL+'/salesform-api/product_form_post',
			data: data, dataType:'json',
			success:function(res){
				if(res&&res.error==='Yes'){
					saving=false;
					$btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save');
					if(res.errors) $.each(res.errors,function(f,m){
						$c.find('.pfi-err[data-field="'+f.replace('_1','')+'"]').text(m);
					});
					return;
				}
				$c.off('.pfi').removeClass('show').hide().empty();
				if(typeof window._pfiOnSuccess==='function') window._pfiOnSuccess();
			},
			error:function(){ saving=false; $btn.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save'); }
		});
	});
})();
</script>
