<div class="sf-section" data-can-edit="<?= !empty($canEdit) ? '1' : '0' ?>">
<div id="electricity_detail" class="mb-3">
<div class="card border shadow-none">
	<div class="sf-section-header">
		<div class="sf-section-title">Electricity Details</div>
	</div>
	<div class="card-body sf-fields">
		<div class="sf-row-5">
			<div class="sf-field">
				<label>NMI No.</label>
				<input type="text" name="nmi_no" value="<?= esc($arInfo['nmi_no'] ?? '') ?>" class="form-control form-control-sm" placeholder="e.g. 12345678901">
				<div class="invalid-feedback d-block" data-field="nmi_no"></div>
			</div>
			<div class="sf-field">
				<label>Meter No.</label>
				<input type="text" name="meter_no" value="<?= esc($arInfo['meter_no'] ?? '') ?>" class="form-control form-control-sm" placeholder="e.g. ABC123">
				<div class="invalid-feedback d-block" data-field="meter_no"></div>
			</div>
			<div class="sf-field">
				<label>Meter Phase</label>
				<div class="btn-group w-100" role="group" aria-label="Meter Phase">
					<?php foreach([1,2,3] as $ph): ?>
					<input type="radio" class="btn-check" name="meter_phase" id="meter_phase_<?= $ph ?>" value="<?= $ph ?>"
						<?= (($arInfo['meter_phase'] ?? '') == (string)$ph) ? 'checked' : '' ?>>
					<label class="btn btn-outline-secondary btn-sm" for="meter_phase_<?= $ph ?>"><?= $ph ?></label>
					<?php endforeach; ?>
				</div>
				<div class="invalid-feedback d-block" data-field="meter_phase"></div>
			</div>
			<div class="sf-field">
				<label>Electricity Retailer</label>
				<select name="ele_retailer" class="form-select form-select-sm js-select2" data-placeholder="Select retailer" data-allow-clear="1">
					<option></option>
					<?php foreach ($arEleRetailer as $opt): ?>
					<option value="<?= esc($opt['id']) ?>" <?= (($arInfo['ele_retailer'] ?? '') == $opt['id']) ? 'selected' : '' ?>><?= esc($opt['name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="ele_retailer"></div>
			</div>
			<div class="sf-field">
				<label>Electricity Distributor</label>
				<select name="ele_distributor" class="form-select form-select-sm js-select2" data-placeholder="Select distributor" data-allow-clear="1">
					<option></option>
					<?php foreach ($arEleDistributor as $opt): ?>
					<option value="<?= esc($opt['id']) ?>" <?= (($arInfo['ele_distributor'] ?? '') == $opt['id']) ? 'selected' : '' ?>><?= esc($opt['name']) ?></option>
					<?php endforeach; ?>
				</select>
				<div class="invalid-feedback d-block" data-field="ele_distributor"></div>
			</div>
		</div>
	</div>
</div>
</div>
</div>
