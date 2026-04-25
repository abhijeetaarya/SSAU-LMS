<?php echo $this->extend('template/index');?>
<?php echo $this->section('content');?>
<link rel="stylesheet" href="<?php echo base_url("public/assets/vendor/css/pages/page-profile.css");?>">
<div class="container-xxl flex-grow-1 container-p-y">
	<?php echo view('\Modules\Users\Views\\partial\profile_summary', $this->data)?>
	<div class="row fv-plugins-icon-container">
		<div class="col-md-12">
			<?php echo view('\Modules\Users\Views\\partial\user_profile_nev', $this->data)?>

			<!-- Generate Token Card -->
			<div class="card mb-4">
				<h5 class="card-header">Generate New API Token</h5>
				<div class="card-body pt-1">
					<p class="text-muted mb-3" style="font-size:.84rem;">
						API tokens allow external applications to access the system on your behalf.<br>
						Use the token in the <code>Authorization: Bearer &lt;token&gt;</code> header.
					</p>
					<div class="row g-3 align-items-end">
						<div class="col-md-4">
							<label class="form-label fw-semibold">Token Name</label>
							<input type="text" id="token_name" class="form-control" placeholder="e.g. Facebook Integration">
						</div>
						<div class="col-md-3">
							<button type="button" id="btn_generate" class="btn btn-primary">
								<i class="fas fa-key me-1"></i> Generate Token
							</button>
						</div>
					</div>
					<!-- Show raw token once -->
					<div id="new_token_box" class="mt-3 d-none">
						<div class="alert alert-success d-flex align-items-start gap-2" style="font-size:.84rem;">
							<i class="fas fa-exclamation-triangle mt-1"></i>
							<div>
								<strong>Copy this token now — it will not be shown again.</strong>
								<div class="input-group mt-2">
									<input type="text" id="raw_token" class="form-control form-control-sm font-monospace" readonly>
									<button class="btn btn-sm btn-outline-secondary" type="button" id="btn_copy">
										<i class="fas fa-copy"></i> Copy
									</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Existing Tokens Card -->
			<div class="card mb-6">
				<h5 class="card-header">Your API Tokens</h5>
				<div class="card-body pt-1">
					<div class="table-responsive">
						<table class="table table-sm table-striped mb-0" style="font-size:.82rem;">
							<thead class="table-dark">
								<tr>
									<th>Name</th>
									<th>Last Used</th>
									<th>Created</th>
									<th style="width:80px;">Action</th>
								</tr>
							</thead>
							<tbody id="token_list">
								<?php if (!empty($tokens)): ?>
									<?php foreach ($tokens as $token): ?>
									<tr id="token_row_<?= esc($token['id']) ?>">
										<td>
											<i class="fas fa-key text-muted me-1"></i>
											<?= esc($token['name'] ?? 'Unnamed') ?>
										</td>
										<td><?= $token['last_used_at'] ? date_display($token['last_used_at']) : '<span class="text-muted">Never</span>' ?></td>
										<td><?= date_display($token['created_at'] ?? '') ?></td>
										<td>
											<button class="btn btn-xs btn-danger btn_revoke" data-id="<?= esc($token['id']) ?>">
												<i class="fas fa-trash"></i> Revoke
											</button>
										</td>
									</tr>
									<?php endforeach; ?>
								<?php else: ?>
									<tr id="no_tokens_row"><td colspan="4" class="text-center text-muted">No tokens yet.</td></tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>

		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrfName  = '<?= csrf_token() ?>';
    var csrfHash  = '<?= csrf_hash() ?>';
    var baseUrl   = '<?= site_url() ?>';

    function updateCsrf(data) {
        if (data && data[csrfName]) csrfHash = data[csrfName];
    }

    // Generate token
    $('#btn_generate').on('click', function () {
        var name = $.trim($('#token_name').val());
        if (!name) {
            show_error_alert('Please enter a token name.');
            return;
        }

        var postData = { token_name: name };
        postData[csrfName] = csrfHash;
        var $btn = $(this);

        $.ajax({
            url: baseUrl + 'user-profile/api-tokens/generate',
            type: 'POST',
            data: postData,
            dataType: 'json',
            beforeSend: function () { $btn.prop('disabled', true).text('Generating...'); },
            success: function (res) {
                updateCsrf(res);
                if (res.status === 'success') {
                    // Show raw token
                    $('#raw_token').val(res.data.raw_token);
                    $('#new_token_box').removeClass('d-none');
                    $('#token_name').val('');

                    // Append row
                    $('#no_tokens_row').remove();
                    var row = '<tr id="token_row_' + res.data.id + '">'
                        + '<td><i class="fas fa-key text-muted me-1"></i>' + $('<span>').text(name).html() + '</td>'
                        + '<td><span class="text-muted">Never</span></td>'
                        + '<td>' + res.data.created_at + '</td>'
                        + '<td><button class="btn btn-xs btn-danger btn_revoke" data-id="' + res.data.id + '"><i class="fas fa-trash"></i> Revoke</button></td>'
                        + '</tr>';
                    $('#token_list').append(row);

                    show_success_alert('Token generated successfully.');
                } else {
                    show_error_alert(res.message || 'Failed to generate token.');
                }
            },
            error: function () { show_error_alert('Something went wrong.'); },
            complete: function () { $btn.prop('disabled', false).html('<i class="fas fa-key me-1"></i> Generate Token'); }
        });
    });

    // Copy token
    $('#btn_copy').on('click', function () {
        var input = document.getElementById('raw_token');
        input.select();
        document.execCommand('copy');
        show_success_alert('Token copied to clipboard.');
    });

    // Revoke token
    $(document).on('click', '.btn_revoke', function () {
        var id = $(this).data('id');
        if (!confirm('Revoke this token? Any integration using it will stop working.')) return;

        var postData = { token_id: id };
        postData[csrfName] = csrfHash;

        $.ajax({
            url: baseUrl + 'user-profile/api-tokens/revoke',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function (res) {
                updateCsrf(res);
                if (res.status === 'success') {
                    $('#token_row_' + id).fadeOut(300, function () { $(this).remove(); });
                    show_success_alert('Token revoked.');
                } else {
                    show_error_alert(res.message || 'Failed.');
                }
            }
        });
    });
});
</script>

<?php echo $this->endSection();?>
