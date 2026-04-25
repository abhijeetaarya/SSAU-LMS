<?= $this->extend('template/index') ?>
<?= $this->section('content') ?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h5 class="fw-bold mb-0">
            <a href="<?= site_url('consent-master/forms') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-pencil-alt text-primary me-1"></i> <?= esc($form['title'] ?? 'Consent') ?>
        </h5>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark" style="font-size:.75rem;">DRAFT v<?= (int) $ver['version'] ?></span>
            <a href="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $ver['id'] . '/preview') ?>"
               class="btn btn-sm btn-outline-secondary waves-effect" target="_blank">
                <i class="fas fa-eye me-1"></i> Preview
            </a>
        </div>
    </div>

    <?php if (!empty(session('success'))): ?>
        <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i> <?= esc(session('success')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if (!empty(session('error'))): ?>
        <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-1"></i> <?= esc(session('error')) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Editor -->
    <form method="post" action="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $ver['id'] . '/save') ?>">
        <?= csrf_field() ?>

        <div class="card mb-3">
            <div class="card-header py-2 bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="mb-0"><i class="fas fa-code me-2 text-muted"></i>Content Editor</h6>
                <div class="d-flex align-items-center gap-2">
                    <select id="placeholderPicker" class="form-select form-select-sm" style="max-width:280px;font-size:.8rem;">
                        <option value="">Insert placeholder...</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-primary waves-effect" id="btnInsertPlaceholder">
                        <i class="fas fa-plus-circle"></i>
                    </button>
                </div>
            </div>
            <div class="card-body p-2">
                <textarea id="html_body" name="html_body" class="form-control" rows="18"><?= esc($ver['html_body'] ?? '') ?></textarea>
            </div>
            <div class="card-footer bg-light d-flex align-items-center justify-content-between py-2">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Publishing will not change already-sent consents.
                </small>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary waves-effect">
                        <i class="fas fa-save me-1"></i> Save Draft
                    </button>
                    <button type="submit"
                            formaction="<?= site_url('consent-master/forms/' . $form['id'] . '/versions/' . $ver['id'] . '/publish') ?>"
                            class="btn btn-sm btn-success waves-effect"
                            onclick="return confirm('Publish this draft as Live? The current live version will be archived.')">
                        <i class="fas fa-rocket me-1"></i> Make Live
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Version History (collapsible) -->
    <div class="card">
        <div class="card-header py-2 bg-light d-flex align-items-center justify-content-between" role="button" data-bs-toggle="collapse" data-bs-target="#versionHistory">
            <h6 class="mb-0"><i class="fas fa-history me-2 text-muted"></i>Version History</h6>
            <i class="fas fa-chevron-down text-muted" style="font-size:.75rem;"></i>
        </div>
        <div class="collapse" id="versionHistory">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0" id="versionTable">
                        <thead>
                            <tr>
                                <th class="ps-3" style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Version</th>
                                <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Status</th>
                                <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Instances</th>
                                <th style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Published</th>
                                <th class="pe-3" style="font-size:.72rem;text-transform:uppercase;color:#667085;font-weight:600;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="5" class="text-center py-3 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('public/assets/vendor/ckeditor/ckeditor.js') ?>"></script>
<script>
$(function(){

    // ── Placeholders ──
    $.get('<?= site_url("consent-master/forms/" . $form["id"] . "/placeholders") ?>', function(data){
        var sel = $('#placeholderPicker');
        sel.html('<option value="">Insert placeholder...</option>');
        (data.groups || []).forEach(function(g){
            var og = $('<optgroup>').attr('label', g.label);
            (g.items || []).forEach(function(it){
                og.append($('<option>').val(it.token).text(it.label + ' (' + it.token + ')'));
            });
            sel.append(og);
        });
    });

    $('#btnInsertPlaceholder').on('click', function(){
        var token = $('#placeholderPicker').val();
        if (!token) return;
        if (window.CKEDITOR && CKEDITOR.instances.html_body) {
            CKEDITOR.instances.html_body.insertText(token);
        } else {
            var ta = document.getElementById('html_body');
            if (!ta) return;
            var s = ta.selectionStart, e = ta.selectionEnd;
            ta.value = ta.value.substring(0, s) + token + ta.value.substring(e);
            ta.selectionStart = ta.selectionEnd = s + token.length;
            ta.focus();
        }
    });

    if (window.CKEDITOR) {
        CKEDITOR.replace('html_body');
    }

    // ── Version History (lazy load on expand) ──
    var historyLoaded = false;
    $('#versionHistory').on('show.bs.collapse', function(){
        if (historyLoaded) return;
        historyLoaded = true;

        $.getJSON('<?= site_url("consent-master/forms/" . $form["id"] . "/versions-data") ?>', function(data){
            var $tbody = $('#versionTable tbody');
            var versions = data.versions || [];

            if (!versions.length) {
                $tbody.html('<tr><td colspan="5" class="text-center py-3 text-muted">No versions found.</td></tr>');
                return;
            }

            var html = '';
            versions.forEach(function(v){
                var st    = (v.status || '').toLowerCase();
                var badge = st === 'published' ? 'success' : (st === 'draft' ? 'warning' : 'secondary');
                var label = st === 'published' ? 'LIVE' : st.toUpperCase();
                var isCurrent = (parseInt(v.id) === <?= (int) $ver['id'] ?>);

                html += '<tr' + (isCurrent ? ' class="table-active"' : '') + '>'
                    + '<td class="ps-3 fw-bold" style="font-size:.85rem;">v' + parseInt(v.version) + (isCurrent ? ' <small class="text-primary">(editing)</small>' : '') + '</td>'
                    + '<td><span class="badge bg-' + badge + '" style="font-size:.68rem;">' + label + '</span></td>'
                    + '<td style="font-size:.82rem;">' + parseInt(v.used_count || 0) + '</td>'
                    + '<td style="font-size:.82rem;color:#667085;">' + (v.published_at || '-') + '</td>'
                    + '<td class="pe-3">'
                    + '<a class="btn btn-sm btn-outline-secondary waves-effect" href="<?= site_url("consent-master/forms/" . $form["id"] . "/versions") ?>/' + v.id + '/preview" target="_blank"><i class="fas fa-eye me-1"></i>Preview</a>'
                    + '</td></tr>';
            });

            $tbody.html(html);
        });
    });
});
</script>

<?= $this->endSection() ?>
