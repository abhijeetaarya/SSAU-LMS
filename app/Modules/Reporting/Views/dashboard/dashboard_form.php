<form id="dashboardForm">
    <input type="hidden" name="id" value="<?= $dashboard['id'] ?? '' ?>">

    <div class="mb-3">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" value="<?= esc($dashboard['name'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="2"><?= esc($dashboard['description'] ?? '') ?></textarea>
    </div>

    <div class="mb-3">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_shared" value="1" id="isShared"
                <?= (int)($dashboard['is_shared'] ?? 0) ? 'checked' : '' ?>>
            <label class="form-check-label" for="isShared">Share with teams</label>
        </div>
    </div>

    <div class="mb-3" id="groupsSection" style="<?= (int)($dashboard['is_shared'] ?? 0) ? '' : 'display:none' ?>">
        <label class="form-label">Allowed Groups (leave empty for all)</label>
        <?php
            $selectedGroups = [];
            if (!empty($dashboard['allowed_groups'])) {
                $selectedGroups = is_string($dashboard['allowed_groups'])
                    ? (json_decode($dashboard['allowed_groups'], true) ?: [])
                    : $dashboard['allowed_groups'];
            }
        ?>
        <?php foreach ($groups as $g): ?>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="allowed_groups[]"
                    value="<?= esc($g['alias']) ?>"
                    <?= in_array($g['alias'], $selectedGroups) ? 'checked' : '' ?>>
                <label class="form-check-label"><?= esc($g['title']) ?></label>
            </div>
        <?php endforeach; ?>
    </div>

    <button type="submit" class="btn btn-primary">Save Dashboard</button>
</form>

<script>
document.getElementById('isShared')?.addEventListener('change', function() {
    document.getElementById('groupsSection').style.display = this.checked ? '' : 'none';
});

document.getElementById('dashboardForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    const id = fd.get('id');
    const payload = {
        name: fd.get('name'),
        description: fd.get('description'),
        is_shared: fd.get('is_shared') ? 1 : 0,
        allowed_groups: fd.getAll('allowed_groups[]'),
    };

    const url = id
        ? '<?= site_url('reporting/dashboards/update/') ?>' + id
        : '<?= site_url('reporting/dashboards/create') ?>';

    const body = new FormData();
    body.append('payload', JSON.stringify(payload));
    body.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    fetch(url, {
        method: 'POST',
        body: body,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        if (data.error === 'No') {
            if (typeof AppOffcanvas !== 'undefined') AppOffcanvas.close();
        } else {
            alert(data.message || 'Error');
        }
    });
});
</script>
