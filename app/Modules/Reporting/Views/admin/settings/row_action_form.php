<form id="rowActionForm">
    <input type="hidden" name="id" value="<?= $action['id'] ?? '' ?>">
    <input type="hidden" name="source_id" value="<?= $source_id ?>">

    <div class="mb-3">
        <label class="form-label">Action Key <span class="text-danger">*</span></label>
        <input type="text" name="action_key" class="form-control" value="<?= esc($action['action_key'] ?? '') ?>"
            placeholder="e.g. view_lead" required pattern="^[a-zA-Z_][a-zA-Z0-9_]*$">
        <small class="text-muted">Unique identifier. Letters, numbers, underscores only.</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Label <span class="text-danger">*</span></label>
        <input type="text" name="label" class="form-control" value="<?= esc($action['label'] ?? '') ?>" required>
    </div>

    <div class="mb-3">
        <label class="form-label">URL Template <span class="text-danger">*</span></label>
        <input type="text" name="url_template" class="form-control" value="<?= esc($action['url_template'] ?? '') ?>"
            placeholder="/leads/view/{lead_id}" required>
        <small class="text-muted">Use {column_alias} placeholders. E.g. /leads/view/{lead_id}</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Icon (Font Awesome class)</label>
        <input type="text" name="icon" class="form-control" value="<?= esc($action['icon'] ?? 'fas fa-eye') ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Target</label>
        <select name="target" class="form-select">
            <option value="_blank" <?= ($action['target'] ?? '') === '_blank' ? 'selected' : '' ?>>New Tab</option>
            <option value="_self" <?= ($action['target'] ?? '') === '_self' ? 'selected' : '' ?>>Same Tab</option>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Required Columns</label>
        <select name="required_columns[]" class="form-select" multiple size="5">
            <?php
                $reqCols = [];
                if (!empty($action['required_columns'])) {
                    $reqCols = is_string($action['required_columns'])
                        ? (json_decode($action['required_columns'], true) ?: [])
                        : $action['required_columns'];
                }
            ?>
            <?php foreach ($columns as $col): ?>
                <option value="<?= esc($col['column_alias']) ?>"
                    <?= in_array($col['column_alias'], $reqCols) ? 'selected' : '' ?>>
                    <?= esc($col['label']) ?> (<?= esc($col['column_alias']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <small class="text-muted">Columns that must be in the report for this action to appear.</small>
    </div>

    <div class="mb-3">
        <label class="form-label">Required Permission (optional)</label>
        <input type="text" name="required_permission" class="form-control"
            value="<?= esc($action['required_permission'] ?? '') ?>" placeholder="e.g. leads.view">
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <label class="form-label">Sort Order</label>
            <input type="number" name="sort_order" class="form-control" value="<?= (int)($action['sort_order'] ?? 0) ?>">
        </div>
        <div class="col-6">
            <label class="form-label">Status</label>
            <select name="is_active" class="form-select">
                <option value="1" <?= (int)($action['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (int)($action['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Save</button>
</form>
