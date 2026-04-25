<?php
$bsSystem = $arInfo['bs_api_system'] ?? '';
$bsJobId  = $arInfo['bs_job_id'] ?? '';
$bsSentAt = $arInfo['bs_api_sent_at'] ?? '';
$bsSentBy = $bsApiSentByName ?? '';
?>
<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div id="supplier_installer_detail" class="mb-3">
<div class="card border shadow-sm">
    <div class="sf-section-header d-flex align-items-center justify-content-between">
        <div class="sf-section-title">Supplier & Installer Details</div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="copyJobDetailBtn" data-bs-toggle="tooltip" title="Copy job detail to clipboard"><i class="fas fa-copy me-1"></i>Copy Job</button>
    </div>
    <div class="card-body sf-fields">

        <!-- Installer Assignment -->
        <div class="sf-sub-title">Installer Assignment
            <button type="button" class="btn btn-sm btn-info ms-3" id="notifyInstallerBtn" style="font-size:.68rem;border-radius:6px;padding:2px 10px" data-bs-toggle="tooltip" title="Notify installer"><i class="fas fa-bell me-1"></i>Notify</button>
            <button type="button" class="btn btn-sm btn-primary ms-1" id="saveInstallerBtn" style="font-size:.68rem;border-radius:6px;padding:2px 10px"><i class="fas fa-save me-1"></i>Save</button>
        </div>
        <div class="sf-row-4">
            <div class="sf-field"><label>Installer</label><select id="inst_installer_id" name="installer_id" class="form-select form-select-sm"><option value="">-- Select --</option><?php foreach(($installers ?? []) as $ins): ?><option value="<?= $ins['id'] ?>" data-saa="<?= esc($ins['accreditation_no'] ?? '') ?>" data-license="<?= esc($ins['license_no'] ?? '') ?>" <?= (!empty($arInfo['installer_id']) && $arInfo['installer_id'] == $ins['id']) ? 'selected' : '' ?>><?= esc($ins['alias_name']) ?></option><?php endforeach; ?></select></div>
            <div class="sf-field"><label>SAA ID</label><input type="text" id="inst_saa_id" class="form-control form-control-sm" value="<?= esc($arInfo['accreditation_no'] ?? '') ?>" readonly></div>
            <div class="sf-field"><label>License</label><input type="text" id="inst_license" class="form-control form-control-sm" value="" readonly></div>
            <div class="sf-field"><label>Electrician</label><select id="inst_electrician_id" name="electrician_id" class="form-select form-select-sm"><option value="">-- Select --</option><?php foreach(($electricians ?? []) as $emp): ?><option value="<?= $emp['id'] ?>" <?= (!empty($arInfo['electrician_id']) && $arInfo['electrician_id'] == $emp['id']) ? 'selected' : '' ?>><?= esc($emp['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="sf-row-4">
            <div class="sf-field"><label>Scheduled Date</label><input type="text" id="inst_scheduled_date" name="scheduled_install_date" class="form-control form-control-sm js-date" value="<?= esc($arInfo['scheduled_install_date'] ?? '') ?>" autocomplete="off"></div>
            <div class="sf-field"><label>Scheduled Time</label><input type="text" id="inst_scheduled_time" name="scheduled_install_time" class="form-control form-control-sm js-time" value="<?= esc($arInfo['scheduled_install_time'] ?? '') ?>" autocomplete="off"></div>
            <div class="sf-field"><label>Stock Delivered</label><input type="text" id="inst_stock_delivered" name="stock_delivered_date" class="form-control form-control-sm js-date" value="<?= esc($arInfo['stock_delivered_date'] ?? '') ?>" autocomplete="off"></div>
        </div>
        <div class="sf-row-4">
            <div class="sf-field"><label>Installer Visibility</label><select id="inst_visible" name="visible_to_installer" class="form-select form-select-sm"><option value="0" <?= (($arInfo['visible_to_installer'] ?? 0) == 0) ? 'selected' : '' ?>>Hidden</option><option value="1" <?= (($arInfo['visible_to_installer'] ?? 0) == 1) ? 'selected' : '' ?>>Visible</option></select></div>
        </div>

        <!-- Installation & Battery Configuration (grouped box) -->
        <div class="sf-group-box">
            <div class="sf-row-4">
                <div class="sf-field"><label>Green Deal RefNo.</label><input type="text" id="inst_green_deal_ref" name="green_deal_ref" class="form-control form-control-sm" value="<?= esc($arInfo['green_deal_ref'] ?? '') ?>"></div>
                <div class="sf-field"><label>Installation Type</label><select id="inst_installation_type2" name="installation_type" class="form-select form-select-sm"><option value="">-- Select --</option><?php foreach(['New system','Replacement system','Extension system','Additional system'] as $t): ?><option value="<?= $t ?>" <?= (($arInfo['installation_type'] ?? '') === $t) ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
                <div class="sf-field"><label>Type of Connection</label><select id="inst_connection_type" name="connection_type" class="form-select form-select-sm"><option value="">-- Select --</option><option value="On grid" <?= (($arInfo['connection_type'] ?? '') === 'On grid' || ($arInfo['connection_type'] ?? '') === 'On-grid') ? 'selected' : '' ?>>On grid</option><option value="Off grid" <?= (($arInfo['connection_type'] ?? '') === 'Off grid' || ($arInfo['connection_type'] ?? '') === 'Off-grid') ? 'selected' : '' ?>>Off grid</option></select></div>
                <div class="sf-field"><label>Additional Capacity Details</label><input type="text" id="inst_add_capacity" name="additional_capacity" class="form-control form-control-sm" value="<?= esc($arInfo['additional_capacity'] ?? '') ?>"></div>
            </div>
            <div class="sf-row-4" style="margin-top:12px">
                <div class="sf-field"><label>Battery Inverter Integration Type</label><select id="inst_bat_integration" name="battery_integration_type" class="form-select form-select-sm"><option value="">-- Select --</option><?php foreach(['AC coupled battery','Battery with new hybrid inverter','Battery with existing hybrid inverter'] as $o): ?><option value="<?= $o ?>" <?= (($arInfo['battery_integration_type'] ?? '') === $o) ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
                <div class="sf-field"><label>Battery Installation Type</label><select id="inst_bat_install_type" name="battery_install_type" class="form-select form-select-sm"><option value="">-- Select --</option><?php foreach(['New system','Replacement system','Extension system','Additional system'] as $o): ?><option value="<?= $o ?>" <?= (($arInfo['battery_install_type'] ?? '') === $o) ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
                <div class="sf-field"><label>Battery Installation Location</label><select id="inst_bat_location" name="battery_install_location" class="form-select form-select-sm"><option value="">-- Select --</option><option value="Indoor" <?= (($arInfo['battery_install_location'] ?? '') === 'Indoor') ? 'selected' : '' ?>>Indoor</option><option value="Outdoor" <?= (($arInfo['battery_install_location'] ?? '') === 'Outdoor') ? 'selected' : '' ?>>Outdoor</option></select></div>
            </div>

            <!-- Integration (dynamic from DB) — excludes Pylon (handled in system specification) -->
            <?php $accounts = array_filter($integrationAccounts ?? [], fn($a) => ($a['provider'] ?? '') !== 'pylon'); ?>
            <?php if (!empty($accounts)): ?>
            <div class="sf-sub-title" style="margin-top:14px;margin-bottom:8px"><i class="fas fa-server me-1"></i> Integration</div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (empty($bsSystem)): ?>
                <!-- No system selected — show all active accounts -->
                <?php foreach ($accounts as $acc): ?>
                <button type="button" class="btn btn-sm btn-<?= esc($acc['btn_color'] ?? 'primary') ?> bs-push-btn" data-system="<?= esc($acc['account_key']) ?>" style="border-radius:8px;font-size:.74rem;padding:5px 16px;font-weight:600"><i class="fas <?= esc($acc['btn_icon'] ?? 'fa-solar-panel') ?> me-1"></i>Create/Update Job in <?= esc($acc['account_name']) ?></button>
                <?php endforeach; ?>
                <?php else: ?>
                <!-- System selected — show only that one -->
                <?php
                $activeAcc = null;
                foreach ($accounts as $acc) {
                    if ($acc['account_key'] === $bsSystem) { $activeAcc = $acc; break; }
                }
                $bsLabel    = $activeAcc['account_name'] ?? ucfirst($bsSystem);
                $bsBtnClass = 'btn-' . ($activeAcc['btn_color'] ?? 'primary');
                $bsIcon     = $activeAcc['btn_icon'] ?? 'fa-solar-panel';
                $accConfig  = json_decode($activeAcc['config_json'] ?? '{}', true) ?: [];
                $jobBaseUrl = $accConfig['job_url'] ?? '';
                ?>
                <button type="button" class="btn btn-xs btn-outline-danger bs-remove-btn" style="font-size:.68rem;padding:4px 8px;border-radius:6px" title="Remove integration"><i class="fas fa-trash"></i></button>
                <button type="button" class="btn btn-sm <?= $bsBtnClass ?> bs-push-btn" data-system="<?= esc($bsSystem) ?>" style="border-radius:8px;font-size:.74rem;padding:5px 16px;font-weight:600"><i class="fas <?= $bsIcon ?> me-1"></i>Update Job in <?= esc($bsLabel) ?></button>
                <?php if ($bsJobId && $jobBaseUrl): ?>
                <a href="<?= esc($jobBaseUrl . $bsJobId) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;font-size:.72rem;padding:4px 12px" title="Open job in <?= esc($bsLabel) ?>"><i class="fas fa-external-link-alt me-1"></i>Open Job #<?= esc($bsJobId) ?></a>
                <?php endif; ?>
                <div style="font-size:.76rem;color:var(--bs-success-text-emphasis,#065f46);font-style:italic;margin-top:2px;width:100%">
                    <i class="fas fa-check-circle me-1"></i>Job sent to <?= esc($bsLabel) ?> by <?= esc($bsSentBy) ?><?php if($bsSentAt):?> on <?= date('d-M-Y', strtotime($bsSentAt)) ?><?php endif;?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <hr class="my-3" style="border-color:var(--bs-border-color);opacity:.2">

        <!-- ─── Inverter Serial Numbers ─── -->
        <div class="ss-pricing" style="margin:0;padding:10px 0 8px;border-top:none;background:transparent">
            <div class="ss-pp-head" style="margin-bottom:4px;padding-bottom:4px">
                <span class="ss-pp-head-title" style="font-size:.7rem"><i class="fas fa-barcode"></i> Inverter Serial Numbers</span>
                <div class="ss-pp-actions">
                    <button type="button" class="ss-pp-btn ss-pp-btn-edit" id="toggleSerialForm"><i class="fas fa-plus"></i> Add</button>
                </div>
            </div>
            <!-- Multi-row inline form -->
            <div class="ss-pfi" id="serialFormWrap">
                <div id="snRows"></div>
                <button type="button" class="sid-add-row-btn" id="addSnRow"><i class="fas fa-plus-circle"></i> Add another serial</button>
                <div class="pfi-actions">
                    <button type="button" class="btn btn-label-secondary" id="cancelSerialBtn">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveSerialBtn"><i class="fas fa-check me-1"></i>Save All</button>
                </div>
            </div>
            <!-- Existing list -->
            <div id="serialListWrap">
                <?php if(!empty($serialNumbers)):?>
                <?php foreach($serialNumbers as $sn): ?>
                <div class="ss-pr" data-id="<?= $sn['id'] ?>">
                    <div class="ss-pi" style="background:#e0f2fe;color:#0369a1"><i class="fas fa-microchip"></i></div>
                    <div class="ss-pt">
                        <span class="pn"><?= esc($sn['serial_no']) ?></span>
                        <span class="sep">|</span>
                        <span class="pm">
                            <?php if(!empty($sn['date_installed'])):?><b><?= date('d M Y', strtotime($sn['date_installed'])) ?></b> &middot; <?php endif;?>
                            <?= esc($sn['added_by_name'] ?? '') ?>
                            <?php if(!empty($sn['created_at'])):?>&middot; <?= date('d M Y', strtotime($sn['created_at'])) ?><?php endif;?>
                        </span>
                    </div>
                    <div class="ss-pa">
                        <button class="btn btn-outline-danger btn-sm delete-serial-btn" data-id="<?= $sn['id'] ?>" title="Delete"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else:?>
                <div class="ss-pp-empty"><i class="fas fa-barcode"></i><span>No serial numbers added yet</span></div>
                <?php endif;?>
            </div>
        </div>

        <hr class="my-2" style="border-color:var(--bs-border-color);opacity:.15">

        <!-- ─── Supplier Details ─── -->
        <div class="ss-pricing" style="margin:0;padding:10px 0 8px;border-top:none;background:transparent">
            <div class="ss-pp-head" style="margin-bottom:4px;padding-bottom:4px">
                <span class="ss-pp-head-title" style="font-size:.7rem"><i class="fas fa-box-open"></i> Supplier Details</span>
                <div class="ss-pp-actions">
                    <button type="button" class="ss-pp-btn ss-pp-btn-edit" id="toggleSupplierForm"><i class="fas fa-plus"></i> Add</button>
                </div>
            </div>
            <!-- Multi-row inline form -->
            <div class="ss-pfi" id="supplierFormWrap">
                <div id="suppRows"></div>
                <button type="button" class="sid-add-row-btn" id="addSuppRow"><i class="fas fa-plus-circle"></i> Add another supplier</button>
                <div class="pfi-actions">
                    <button type="button" class="btn btn-label-secondary" id="cancelSupplierBtn">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveSupplierBtn"><i class="fas fa-check me-1"></i>Save All</button>
                </div>
            </div>
            <!-- Existing list -->
            <div id="supplierListWrap">
                <?php if(!empty($supplierRows)):?>
                <?php foreach($supplierRows as $sr): ?>
                <div class="ss-pr" data-id="<?= $sr['id'] ?>">
                    <div class="ss-pi" style="background:#fef3c7;color:#b45309"><i class="fas fa-truck"></i></div>
                    <div class="ss-pt">
                        <span class="pn"><?= esc($sr['supplier_name'] ?? '-') ?></span>
                        <span class="sep">|</span>
                        <span class="pm">
                            <?php if(!empty($sr['invoice_no'])):?><b><?= esc($sr['invoice_no']) ?></b> &middot; <?php endif;?>
                            <?php if(!empty($sr['order_date'])):?><?= date('d M Y', strtotime($sr['order_date'])) ?> &middot; <?php endif;?>
                            <?= esc($sr['added_by_name'] ?? '') ?>
                        </span>
                    </div>
                    <div class="ss-pa">
                        <button class="btn btn-outline-danger btn-sm delete-supplier-btn" data-id="<?= $sr['id'] ?>" title="Delete"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else:?>
                <div class="ss-pp-empty"><i class="fas fa-box-open"></i><span>No supplier details added yet</span></div>
                <?php endif;?>
            </div>
        </div>

        <!-- Supplier options for JS -->
        <script type="text/template" id="suppOptsTpl">
            <option value="">-- Select --</option>
            <?php foreach(($suppliers ?? []) as $s): ?>
            <option value="<?= $s['id'] ?>"><?= esc($s['name']) ?></option>
            <?php endforeach; ?>
        </script>

    </div>
</div>
</div>
</div>

<style>
/* Multi-row add form */
.sid-row{display:flex;gap:8px;align-items:flex-end;padding:6px 8px;border:1px solid var(--bs-border-color,#e5e7eb);border-radius:6px;margin-bottom:5px;background:var(--bs-body-bg,#fff)}
.sid-row .pd-pf-fld{flex:1;min-width:0}
.sid-row .pd-pf-fld label{font-size:.58rem;font-weight:700;color:var(--bs-secondary-color,#6b7280);display:block;margin-bottom:2px;line-height:1}
.sid-row .pd-pf-fld input,.sid-row .pd-pf-fld select{font-size:.72rem;padding:4px 8px;border:1.5px solid var(--bs-border-color,#d4d8e1);border-radius:5px;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#1f2937);width:100%;box-sizing:border-box}
.sid-row .pd-pf-fld input:focus,.sid-row .pd-pf-fld select:focus{border-color:var(--bs-primary,#696cff);outline:none;box-shadow:0 0 0 2px rgba(105,108,255,.1)}
.sid-row-del{width:24px;height:24px;display:flex;align-items:center;justify-content:center;border-radius:5px;border:1px solid transparent;color:#ef4444;opacity:.35;cursor:pointer;transition:all .12s;font-size:.62rem;background:none;flex-shrink:0;padding:0;margin-bottom:2px}
.sid-row-del:hover{opacity:1;background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.15)}
.sid-add-row-btn{display:flex;align-items:center;justify-content:center;gap:5px;width:100%;padding:6px;border:1.5px dashed var(--bs-border-color,#d4d8e1);border-radius:6px;background:transparent;color:var(--bs-secondary-color,#6b7280);font-size:.68rem;font-weight:600;cursor:pointer;transition:all .15s;margin-bottom:8px}
.sid-add-row-btn:hover{border-color:var(--bs-primary,#696cff);color:var(--bs-primary,#696cff);background:rgba(var(--bs-primary-rgb,105,108,255),.04)}
[data-bs-theme=dark] .sid-row{background:var(--bs-body-bg);border-color:var(--bs-border-color,#4a4666)}
</style>

<script>
(function(){
    var LEAD_ID=<?= (int)($arInfo['lead_id'] ?? $arInfo['id'] ?? 0) ?>;
    var SEC='supplier_installer_detail';
    var $s=$('#supplier_installer_detail');
    function reload(){if(window.SALES){SALES.cache[SEC]=null;SALES.loaded.delete(SEC);window.loadSection(SEC);}}

    var snIdx=0, suppIdx=0;
    var suppOpts=$('#suppOptsTpl').html();

    /* ── Serial row builder ── */
    function addSnRow(){
        snIdx++;
        var html='<div class="sid-row" data-idx="'+snIdx+'">'
            +'<div class="pd-pf-fld"><label>Serial Number <span style="color:#ef4444">*</span></label><input type="text" name="sn_serial_'+snIdx+'" placeholder="Enter serial number"></div>'
            +'<div class="pd-pf-fld"><label>Date Installed</label><input type="text" name="sn_date_'+snIdx+'" class="js-date-init" placeholder="Select date" autocomplete="off"></div>'
            +'<button type="button" class="sid-row-del sid-remove-row" title="Remove"><i class="fas fa-times"></i></button>'
            +'</div>';
        $('#snRows').append(html);
        var $last=$('#snRows .sid-row:last');
        $last.find('.js-date-init').each(function(){if(typeof flatpickr!=='undefined')flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});
    }

    /* ── Supplier row builder ── */
    function addSuppRow(){
        suppIdx++;
        var html='<div class="sid-row" data-idx="'+suppIdx+'">'
            +'<div class="pd-pf-fld"><label>Supplier <span style="color:#ef4444">*</span></label><select name="supp_id_'+suppIdx+'">'+suppOpts+'</select></div>'
            +'<div class="pd-pf-fld"><label>Invoice No.</label><input type="text" name="supp_inv_'+suppIdx+'" placeholder="Invoice No."></div>'
            +'<div class="pd-pf-fld"><label>Order Date</label><input type="text" name="supp_date_'+suppIdx+'" class="js-date-init" placeholder="Select date" autocomplete="off"></div>'
            +'<button type="button" class="sid-row-del sid-remove-row" title="Remove"><i class="fas fa-times"></i></button>'
            +'</div>';
        $('#suppRows').append(html);
        var $last=$('#suppRows .sid-row:last');
        $last.find('.js-date-init').each(function(){if(typeof flatpickr!=='undefined')flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});
    }

    /* Remove dynamic row */
    $s.on('click','.sid-remove-row',function(){$(this).closest('.sid-row').remove();});

    $s.find('#copyJobDetailBtn').on('click',function(){var $b=$(this);appAjax({url:BASE_URL+'/salesform-api/get_job_detail',data:{lead_id:LEAD_ID},showLoader:false,onSuccess:function(r){if(r.error==='No'&&r.text){navigator.clipboard.writeText(r.text).then(function(){var o=$b.html();$b.html('<i class="fas fa-check me-1 text-success"></i>Copied!');setTimeout(function(){$b.html(o);},1500);});}}});});

    $s.find('#inst_installer_id').on('change',function(){var $o=$(this).find(':selected');$s.find('#inst_saa_id').val($o.data('saa')||'');$s.find('#inst_license').val($o.data('license')||'');var id=$(this).val(),$e=$s.find('#inst_electrician_id');$e.html('<option value="">Loading...</option>');if(!id){$e.html('<option value="">-- Select --</option>');return;}appAjax({url:BASE_URL+'/salesform-api/get_installer_employees',data:{installer_id:id},showLoader:false,onSuccess:function(r){var h='<option value="">-- Select --</option>';(r.employees||[]).forEach(function(e){h+='<option value="'+e.id+'">'+escHtml(e.name)+'</option>';});$e.html(h);}});});
    (function(){var $o=$s.find('#inst_installer_id option:selected');if($o.val())$s.find('#inst_license').val($o.data('license')||'');})();

    $s.find('#notifyInstallerBtn').on('click',function(){if(!$s.find('#inst_installer_id').val()){$.alert({title:'No Installer',content:'Please assign an installer first.',type:'orange'});return;}$.confirm({title:'<i class="fas fa-bell me-2" style="color:#06b6d4"></i>Notify Installer',columnClass:'col-md-4 col-md-offset-4',content:'<p style="font-size:.84rem;color:#667085;margin-bottom:12px">Send job detail and scheduler link to the installer.</p><div class="d-flex flex-column gap-2"><label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1.5px solid var(--bs-gray-200,#e5e7eb)"><input type="radio" name="inst_notify_via" value="Email" class="form-check-input" checked><span style="font-size:.84rem"><i class="fas fa-envelope me-1" style="color:#3b82f6"></i>Email</span></label><label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1.5px solid var(--bs-gray-200,#e5e7eb)"><input type="radio" name="inst_notify_via" value="SMS" class="form-check-input"><span style="font-size:.84rem"><i class="fas fa-sms me-1" style="color:#10b981"></i>SMS</span></label><label class="d-flex align-items-center gap-2 p-2 rounded" style="cursor:pointer;border:1.5px solid var(--bs-gray-200,#e5e7eb)"><input type="radio" name="inst_notify_via" value="Both" class="form-check-input"><span style="font-size:.84rem"><i class="fas fa-paper-plane me-1" style="color:#8b5cf6"></i>Both</span></label></div>',buttons:{send:{text:'<i class="fas fa-bell me-1"></i>Notify',btnClass:'btn-info',action:function(){var via=this.$content.find('[name="inst_notify_via"]:checked').val();if(!via)return false;var $b=this.$btnc.find('.btn-info').prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Sending...');var jc=this;appAjax({url:BASE_URL+'/salesform-api/notify_installer',data:{lead_id:LEAD_ID,send_over:via},onSuccess:function(r){$b.prop('disabled',false).html('<i class="fas fa-bell me-1"></i>Notify');if(r.error==='No'){jc.close();if(typeof show_success_alert==='function')show_success_alert('Notified',r.message);}else{$.alert({title:'Error',content:r.message,type:'red'});}},onError:function(){$b.prop('disabled',false).html('<i class="fas fa-bell me-1"></i>Notify');}});return false;}},cancel:{text:'Cancel'}}});});

    $s.find('#saveInstallerBtn').on('click',function(){var $b=$(this).prop('disabled',true);appAjax({url:BASE_URL+'/salesform-api/save_installer_detail',data:{lead_id:LEAD_ID,installer_id:$s.find('#inst_installer_id').val(),electrician_id:$s.find('#inst_electrician_id').val(),scheduled_install_date:$s.find('#inst_scheduled_date').val(),scheduled_install_time:$s.find('#inst_scheduled_time').val(),stock_delivered_date:$s.find('#inst_stock_delivered').val(),installation_type:$s.find('#inst_installation_type').val(),connection_type:$s.find('#inst_connection_type').val(),green_deal_ref:$s.find('#inst_green_deal_ref').val(),visible_to_installer:$s.find('#inst_visible').val(),battery_integration_type:$s.find('#inst_bat_integration').val(),battery_install_type:$s.find('#inst_bat_install_type').val(),battery_install_location:$s.find('#inst_bat_location').val(),additional_capacity:$s.find('#inst_add_capacity').val()},onSuccess:function(r){$b.prop('disabled',false);if(r.error==='No'){if(typeof show_success_alert==='function')show_success_alert('Saved',r.message);}else{if(typeof show_error_alert==='function')show_error_alert('Error',r.message);}},onError:function(){$b.prop('disabled',false);}});});

    $s.on('click','.bs-push-btn',function(){var sys=$(this).data('system'),lbl=sys==='gosolar'?'GoSolar BS':(sys==='startsolar'?'Start Solar BS':'Green Deal');$.confirm({title:'Push to '+lbl,content:'Send this job to '+lbl+'?',type:'blue',buttons:{confirm:{text:'<i class="fas fa-rocket me-1"></i>Push',btnClass:'btn-primary',action:function(){appAjax({url:BASE_URL+'/salesform-api/push_bs_api',data:{lead_id:LEAD_ID,system:sys},onSuccess:function(r){if(r.error==='No'){if(typeof show_success_alert==='function')show_success_alert('Pushed',r.message);reload();}else{$.alert({title:'Error',content:r.message,type:'red'});}}});}},cancel:function(){}}});});
    $s.on('click','.bs-remove-btn',function(){$.confirm({title:'Remove Mapping',content:'Remove backend system mapping?',type:'red',buttons:{remove:{text:'Remove',btnClass:'btn-danger',action:function(){appAjax({url:BASE_URL+'/salesform-api/remove_bs_api',data:{lead_id:LEAD_ID},onSuccess:function(r){if(r.error==='No')reload();}});}},cancel:function(){}}});});

    /* ── Serial form toggle ── */
    $s.find('#toggleSerialForm').on('click',function(){
        var $c=$s.find('#serialFormWrap');
        if($c.hasClass('show')){$c.removeClass('show').hide();$('#snRows').empty();snIdx=0;}
        else{$s.find('#supplierFormWrap').removeClass('show').hide();$('#suppRows').empty();suppIdx=0;$('#snRows').empty();snIdx=0;addSnRow();$c.addClass('show').show();}
    });
    $s.find('#addSnRow').on('click',function(){addSnRow();});
    $s.find('#cancelSerialBtn').on('click',function(){$s.find('#serialFormWrap').removeClass('show').hide();$('#snRows').empty();snIdx=0;});

    /* ── Serial bulk save ── */
    $s.find('#saveSerialBtn').on('click',function(){
        var rows=[];
        $('#snRows .sid-row').each(function(){
            var sn=$(this).find('input[name^="sn_serial_"]').val().trim();
            var dt=$(this).find('input[name^="sn_date_"]').val().trim();
            if(sn) rows.push({serial_no:sn,date_installed:dt});
        });
        if(!rows.length){$.alert({title:'Required',content:'Enter at least one serial number.',type:'orange'});return;}
        var $b=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        appAjax({url:BASE_URL+'/salesform-api/save_serial_numbers_bulk',data:{lead_id:LEAD_ID,rows:rows},
            onSuccess:function(r){$b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save All');if(r.error==='No'){$('#snRows').empty();snIdx=0;$s.find('#serialFormWrap').removeClass('show').hide();reload();}else{$.alert({title:'Error',content:r.message,type:'red'});}},
            onError:function(){$b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save All');}
        });
    });

    /* ── Serial delete ── */
    $s.on('click','.delete-serial-btn',function(){var id=$(this).data('id');$.confirm({title:'Delete Serial',content:'Remove this serial number?',type:'red',buttons:{confirm:{text:'Delete',btnClass:'btn-danger',action:function(){appAjax({url:BASE_URL+'/salesform-api/delete_serial_number',data:{id:id,lead_id:LEAD_ID},onSuccess:function(r){if(r.error==='No')reload();}});}},cancel:function(){}}});});

    /* ── Supplier form toggle ── */
    $s.find('#toggleSupplierForm').on('click',function(){
        var $c=$s.find('#supplierFormWrap');
        if($c.hasClass('show')){$c.removeClass('show').hide();$('#suppRows').empty();suppIdx=0;}
        else{$s.find('#serialFormWrap').removeClass('show').hide();$('#snRows').empty();snIdx=0;$('#suppRows').empty();suppIdx=0;addSuppRow();$c.addClass('show').show();}
    });
    $s.find('#addSuppRow').on('click',function(){addSuppRow();});
    $s.find('#cancelSupplierBtn').on('click',function(){$s.find('#supplierFormWrap').removeClass('show').hide();$('#suppRows').empty();suppIdx=0;});

    /* ── Supplier bulk save ── */
    $s.find('#saveSupplierBtn').on('click',function(){
        var rows=[];
        $('#suppRows .sid-row').each(function(){
            var sid=$(this).find('select[name^="supp_id_"]').val();
            var inv=$(this).find('input[name^="supp_inv_"]').val().trim();
            var dt=$(this).find('input[name^="supp_date_"]').val().trim();
            if(sid) rows.push({supplier_id:sid,invoice_no:inv,order_date:dt});
        });
        if(!rows.length){$.alert({title:'Required',content:'Add at least one supplier.',type:'orange'});return;}
        var $b=$(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');
        appAjax({url:BASE_URL+'/salesform-api/save_suppliers_bulk',data:{lead_id:LEAD_ID,rows:rows},
            onSuccess:function(r){$b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save All');if(r.error==='No'){$('#suppRows').empty();suppIdx=0;$s.find('#supplierFormWrap').removeClass('show').hide();reload();}else{$.alert({title:'Error',content:r.message,type:'red'});}},
            onError:function(){$b.prop('disabled',false).html('<i class="fas fa-check me-1"></i>Save All');}
        });
    });

    /* ── Supplier delete ── */
    $s.on('click','.delete-supplier-btn',function(){var id=$(this).data('id');$.confirm({title:'Delete Supplier',content:'Remove this supplier?',type:'red',buttons:{confirm:{text:'Delete',btnClass:'btn-danger',action:function(){appAjax({url:BASE_URL+'/salesform-api/delete_supplier',data:{id:id,lead_id:LEAD_ID},onSuccess:function(r){if(r.error==='No')reload();}});}},cancel:function(){}}});});

    $s.find('.js-date').each(function(){flatpickr(this,{dateFormat:'Y-m-d',allowInput:true});});
    $s.find('.js-time').each(function(){if($.fn.timepicker)$(this).timepicker({timeFormat:'h:i A',interval:15,dynamic:false,dropdown:true,scrollbar:true});});

    if($s.closest('.sf-section').data('can-edit')!='1'){$s.find('input,select,textarea').prop('disabled',true);$s.find('#saveInstallerBtn,#notifyInstallerBtn,#toggleSupplierForm,#toggleSerialForm,#copyJobDetailBtn,.delete-supplier-btn,.delete-serial-btn,.bs-push-btn,.bs-remove-btn,.ss-pa').hide();}
})();
</script>
