<?php
// $selectedCols, $availableCols, $roleId, $listKey, $currentSortCol, $currentSortDir
?>

<div class="border rounded p-3" style="background:#f8fafc;">
    <form id="roleViewForm">
        <input type="hidden" name="role_id" value="<?= esc($roleId) ?>">
        <input type="hidden" name="list_key" value="<?= esc($listKey) ?>">
        <input type="hidden" id="currentSortColValue" value="<?= esc($currentSortCol) ?>">

        <div class="row g-2 mb-3">
            <div class="col-md-3">
                <label class="form-label fw-medium mb-1"><i class="fa-solid fa-sort me-1 text-muted"></i>Default Sort Column</label>
                <select name="sort_col" id="sortCol" class="form-select form-select-sm">
                    <!-- Populated via JS -->
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-medium mb-1"><i class="fa-solid fa-arrow-down-short-wide me-1 text-muted"></i>Sort Direction</label>
                <select name="sort_dir" class="form-select form-select-sm">
                    <option value="asc"  <?= ($currentSortDir ?? 'asc') === 'asc'  ? 'selected' : '' ?>>Ascending</option>
                    <option value="desc" <?= ($currentSortDir ?? 'asc') === 'desc' ? 'selected' : '' ?>>Descending</option>
                </select>
            </div>
        </div>

        <hr class="my-2">

        <div class="row g-3">
            <!-- Available columns -->
            <div class="col-md-5">
                <label class="form-label fw-medium mb-1">
                    <i class="fa-solid fa-layer-group me-1 text-muted"></i> Available Columns
                    <span class="badge rounded-pill bg-label-secondary ms-1" id="countAvailable"><?= count($availableCols) ?></span>
                </label>
                <select id="availableCols" class="form-select" multiple size="14" style="font-size:.82rem;">
                    <?php foreach ($availableCols as $c): ?>
                        <option value="<?= esc($c['column_key']) ?>"><?= esc($c['label']) ?> (<?= esc($c['column_key']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Movement buttons -->
            <div class="col-md-2 d-flex flex-column justify-content-center align-items-center gap-2">
                <button id="btnAdd" type="button" class="btn btn-sm btn-primary waves-effect w-100">
                    <i class="fa-solid fa-chevron-right me-1"></i> Add
                </button>
                <button id="btnRemove" type="button" class="btn btn-sm btn-outline-secondary waves-effect w-100">
                    <i class="fa-solid fa-chevron-left me-1"></i> Remove
                </button>
                <hr class="w-100 my-1">
                <button id="btnUp" type="button" class="btn btn-sm btn-outline-secondary waves-effect w-100">
                    <i class="fa-solid fa-chevron-up me-1"></i> Up
                </button>
                <button id="btnDown" type="button" class="btn btn-sm btn-outline-secondary waves-effect w-100">
                    <i class="fa-solid fa-chevron-down me-1"></i> Down
                </button>
            </div>

            <!-- Selected columns -->
            <div class="col-md-5">
                <label class="form-label fw-medium mb-1">
                    <i class="fa-solid fa-eye me-1 text-primary"></i> Selected Columns
                    <span class="badge rounded-pill bg-label-primary ms-1" id="countSelected"><?= count($selectedCols) ?></span>
                </label>
                <select id="selectedCols" class="form-select" multiple size="14" style="font-size:.82rem;">
                    <?php foreach ($selectedCols as $c): ?>
                        <option value="<?= esc($c['column_key']) ?>"><?= esc($c['label']) ?> (<?= esc($c['column_key']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mt-3">
            <small class="text-muted">
                <i class="fa-solid fa-circle-info me-1"></i>
                Move columns from <strong>Available</strong> to <strong>Selected</strong>. Use <strong>Up/Down</strong> to reorder.
            </small>
            <button type="submit" class="btn btn-sm btn-primary waves-effect">
                <i class="fa-solid fa-check me-1"></i> Save Configuration
            </button>
        </div>

        <div id="colsContainer"></div>
    </form>
</div>
