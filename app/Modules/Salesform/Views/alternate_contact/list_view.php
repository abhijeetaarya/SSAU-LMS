<?php if (!empty($arData)): ?>
<div class="row mb-3">
	<div class="col-12">
		<h5 class="sf-block-title mb-2">Alternate Contacts</h5>
	</div>
	<div class="col-12">
		<div class="table-responsive sf-responsive-table">
			<table class="table table-sm align-middle mb-0 table-compressed">
				<thead>
					<tr>
						<th></th>
						<th>Contact name</th>
						<th>Phone</th>
						<th>Mobile</th>
						<th>Email</th>
						<th>Type</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($arData as $data): ?>
				<tr>
					<td data-label="">
						<button type="button"
						class="btn btn-sm btn-outline-primary alternate_contact"
						data-action="Edit"
						data-id="<?= esc($data['id']) ?>">
						<i class="fa fa-pencil"></i>
						</button>
					</td>
					<td data-label="Name">
						<?= esc(trim(($data['title'] ?? '').' '.($data['first_name'] ?? '').' '.($data['last_name'] ?? ''))) ?>
					</td>
					<td data-label="Phone">
						<?= esc($data['phone_no'] ?? '-') ?>
					</td>
					<td data-label="Mobile">
						<?= esc($data['mobile_no'] ?? '-') ?>
					</td>
					<td data-label="Email" class="text-break">
						<?= esc($data['email'] ?? '-') ?>
					</td>
					<td data-label="Type">
						<?= esc(humanize($data['contact_type'] ?? '')) ?>
					</td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
