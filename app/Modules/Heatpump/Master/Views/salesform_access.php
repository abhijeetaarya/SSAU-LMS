<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= base_url('hp/master') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            HP Salesform Access
        </h5>
    </div>

    <div class="card">
        <div class="card-body">
            <!-- Role selector -->
            <div class="row align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold" style="font-size:.8rem">Select Role</label>
                    <select id="selRole" class="form-select form-select-sm">
                        <option value="">-- choose role --</option>
                        <?php foreach ($groups as $g): ?>
                        <option value="<?= esc($g['id']) ?>"><?= esc($g['display_name'] ?? $g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button id="btnLoad" class="btn btn-sm btn-primary"><i class="fas fa-sync-alt me-1"></i> Load</button>
                </div>
                <div class="col-auto d-none" id="wrapSave">
                    <button id="btnSave" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i> Save</button>
                </div>
            </div>

            <!-- Matrix table -->
            <div id="matrixWrap"></div>
        </div>
    </div>
</div>

<style>
#matrixTable { font-size: .82rem; }
#matrixTable th { font-size: .75rem; text-transform: uppercase; letter-spacing: .3px; }
#matrixTable tbody tr:nth-child(even) { background: #f9fafb; }
#matrixTable tbody tr:nth-child(odd) { background: #fff; }
#matrixTable .group-header td { background: #e9ecef; font-weight: 700; font-size: .78rem; text-transform: uppercase; letter-spacing: .4px; padding: .45rem .6rem; }
.badge-section  { background: #0d6efd; color: #fff; }
.badge-field    { background: #198754; color: #fff; }
.badge-action   { background: #dc3545; color: #fff; }
</style>

<script>
$(function(){
    const BASE = '<?= site_url("hp/master/salesform-access") ?>';
    let resources = [];

    $('#btnLoad').on('click', function(){
        const roleId = $('#selRole').val();
        if (!roleId) { alert('Please select a role first.'); return; }

        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Loading...');

        // fetch resources and role rules in parallel
        $.when(
            $.getJSON(BASE + '/resources'),
            $.getJSON(BASE + '/role-rules', { role_id: roleId })
        ).done(function(resData, rulesData){
            const res   = resData[0];
            const rules = rulesData[0];

            if (!res.ok || !rules.ok) {
                alert('Failed to load data.');
                return;
            }

            resources = res.rows;
            buildTable(resources, rules.map);
            $('#wrapSave').removeClass('d-none');
        }).fail(function(){
            alert('Network error loading data.');
        }).always(function(){
            $btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i> Load');
        });
    });

    function buildTable(rows, ruleMap) {
        if (!rows.length) {
            $('#matrixWrap').html('<p class="text-muted small mt-2">No resources defined.</p>');
            return;
        }

        // group by resource_type
        const typeOrder = ['section', 'field', 'action'];
        const grouped = {};
        rows.forEach(function(r){
            const t = r.resource_type || 'other';
            if (!grouped[t]) grouped[t] = [];
            grouped[t].push(r);
        });

        let html = '<table id="matrixTable" class="table table-sm table-bordered mb-0">';
        html += '<thead><tr>';
        html += '<th style="width:35%">Label</th>';
        html += '<th style="width:25%">Key</th>';
        html += '<th style="width:10%">Type</th>';
        html += '<th class="text-center" style="width:10%">No Access</th>';
        html += '<th class="text-center" style="width:10%">Read Only</th>';
        html += '<th class="text-center" style="width:10%">Read/Write</th>';
        html += '</tr></thead><tbody>';

        typeOrder.forEach(function(type){
            const items = grouped[type];
            if (!items || !items.length) return;

            const typeLabel = type.charAt(0).toUpperCase() + type.slice(1) + 's';
            html += '<tr class="group-header"><td colspan="6"><i class="fas fa-layer-group me-1"></i> ' + typeLabel + '</td></tr>';

            items.forEach(function(r){
                const rid = r.id;
                const perm = ruleMap[rid] !== undefined ? parseInt(ruleMap[rid]) : 0;
                const badgeClass = 'badge-' + type;

                html += '<tr>';
                html += '<td>' + escHtml(r.label) + '</td>';
                html += '<td><code class="small">' + escHtml(r.resource_key) + '</code></td>';
                html += '<td><span class="badge ' + badgeClass + '" style="font-size:.68rem">' + escHtml(type) + '</span></td>';

                for (let v = 0; v <= 2; v++) {
                    const checked = (perm === v) ? ' checked' : '';
                    html += '<td class="text-center">';
                    html += '<div class="form-check form-check-inline m-0">';
                    html += '<input class="form-check-input perm-radio" type="radio" name="perm_' + rid + '" value="' + v + '" data-rid="' + rid + '"' + checked + '>';
                    html += '</div></td>';
                }
                html += '</tr>';
            });
        });

        // any remaining types not in typeOrder
        Object.keys(grouped).forEach(function(type){
            if (typeOrder.indexOf(type) !== -1) return;
            const items = grouped[type];
            const typeLabel = type.charAt(0).toUpperCase() + type.slice(1) + 's';
            html += '<tr class="group-header"><td colspan="6"><i class="fas fa-layer-group me-1"></i> ' + typeLabel + '</td></tr>';
            items.forEach(function(r){
                const rid = r.id;
                const perm = ruleMap[rid] !== undefined ? parseInt(ruleMap[rid]) : 0;
                html += '<tr>';
                html += '<td>' + escHtml(r.label) + '</td>';
                html += '<td><code class="small">' + escHtml(r.resource_key) + '</code></td>';
                html += '<td><span class="badge bg-secondary" style="font-size:.68rem">' + escHtml(type) + '</span></td>';
                for (let v = 0; v <= 2; v++) {
                    const checked = (perm === v) ? ' checked' : '';
                    html += '<td class="text-center"><div class="form-check form-check-inline m-0">';
                    html += '<input class="form-check-input perm-radio" type="radio" name="perm_' + rid + '" value="' + v + '" data-rid="' + rid + '"' + checked + '>';
                    html += '</div></td>';
                }
                html += '</tr>';
            });
        });

        html += '</tbody></table>';
        $('#matrixWrap').html(html);
    }

    // Save
    $('#btnSave').on('click', function(){
        const roleId = $('#selRole').val();
        if (!roleId) { alert('Select a role first.'); return; }

        const rules = {};
        $('.perm-radio:checked').each(function(){
            rules[$(this).data('rid')] = parseInt($(this).val());
        });

        if (!Object.keys(rules).length) {
            alert('No permissions to save.');
            return;
        }

        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.post(BASE + '/role-save', {
            role_id: roleId,
            rules: JSON.stringify(rules)
        }, function(res){
            if (res.error === 'No') {
                alert(res.message);
            } else {
                alert(res.message || 'Save failed.');
            }
        }).fail(function(){
            alert('Network error.');
        }).always(function(){
            $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Save');
        });
    });

    function escHtml(str) {
        if (!str) return '';
        return $('<span>').text(str).html();
    }
});
</script>

<?php echo $this->endSection(); ?>
