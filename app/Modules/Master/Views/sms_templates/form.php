<?php echo $this->extend('template/index'); ?>
<?php echo $this->section('content'); ?>

<?php
$isEdit   = ($mode === 'edit');
$isSystem = (($row['template_type'] ?? '') === 'system');
$action   = $isEdit ? site_url('sms-templates/edit/' . $row['id']) : site_url('sms-templates/create');
?>

<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h5 class="fw-bold mb-0">
            <a href="<?= site_url('sms-templates') ?>" class="text-muted me-2"><i class="fas fa-arrow-left"></i></a>
            <i class="fas fa-<?= $isEdit ? 'pencil-alt' : 'plus-circle' ?> text-primary me-1"></i>
            <?= $isEdit ? 'Edit SMS Template' : 'Create SMS Template' ?>
        </h5>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-1"></i> Please fix the errors below:
        <ul class="mb-0 mt-1">
            <?php foreach ($errors as $k => $e): ?>
            <li><strong><?= esc($k) ?>:</strong> <?= esc($e) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= $action ?>" id="sms_template_form">
        <?= csrf_field() ?>

        <!-- Details -->
        <div class="card mb-3">
            <div class="card-header py-2 bg-light">
                <h6 class="mb-0"><i class="fas fa-info-circle me-2 text-muted"></i>Template Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label fw-medium">Type</label>
                        <select name="template_type" class="form-select form-select-sm" <?= $isSystem ? 'disabled' : '' ?>>
                            <?php if (!$isEdit && auth()->user()->can('master.system_sms_template')): ?>
                            <option value="system" <?= (($row['template_type'] ?? 'common') === 'system') ? 'selected' : '' ?>>System</option>
                            <?php endif; ?>
                            <?php if (auth()->user()->can('master.common_sms_template')): ?>
                            <option value="common" <?= (($row['template_type'] ?? 'common') === 'common') ? 'selected' : '' ?>>Common</option>
                            <?php endif; ?>
                            <option value="individual" <?= (($row['template_type'] ?? 'common') === 'individual') ? 'selected' : '' ?>>Individual</option>
                        </select>
                        <small class="text-muted">Individual = bound to your user.</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-medium">Scope</label>
                        <input type="text" name="scope" class="form-control form-control-sm"
                               value="<?= esc($row['scope'] ?? 'sms') ?>" placeholder="sms" <?= $isSystem ? 'readonly' : '' ?>>
                        <small class="text-muted">e.g. <code>sms</code>, <code>lead</code>, <code>auth</code></small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm"
                               value="<?= esc($row['name'] ?? '') ?>" placeholder="e.g. Customer Proposal">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Code</label>
                        <input type="text" name="code" class="form-control form-control-sm"
                               value="<?= esc($row['code'] ?? '') ?>" placeholder="e.g. CUSTOMER_PROPOSAL"
                               data-lock="<?= ($isEdit || $isSystem) ? '1' : '0' ?>"
                               <?= $isSystem ? 'readonly' : '' ?>>
                        <small class="text-muted">Auto-generated from name.</small>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-medium">Status</label>
                        <select name="is_active" class="form-select form-select-sm">
                            <option value="1" <?= (int) ($row['is_active'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= (int) ($row['is_active'] ?? 1) === 0 ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Body -->
        <div class="card mb-3">
            <div class="card-header py-2 bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                <h6 class="mb-0"><i class="fas fa-comment-dots me-2 text-muted"></i>Message Body</h6>
                <div class="d-flex align-items-center gap-2">
                    <select id="ph_select" class="form-select form-select-sm" style="min-width:240px;font-size:.8rem;">
                        <option value="">Select placeholder...</option>
                    </select>
                    <button type="button" id="btnInsert" class="btn btn-sm btn-outline-primary waves-effect">
                        <i class="fas fa-plus-circle me-1"></i> Insert
                    </button>
                </div>
            </div>
            <div class="card-body">
                <textarea id="body" name="body" class="form-control" rows="6" placeholder="Type your SMS message here. Use placeholders like {lead.first_name}..."><?= esc($row['body'] ?? '') ?></textarea>
                <div class="d-flex align-items-center justify-content-between mt-2">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Use <code>{lead.first_name}</code>, <code>{otp.code}</code> etc. Keep SMS short (160 chars per segment).
                    </small>
                    <span class="badge bg-label-secondary" id="charCount" style="font-size:.75rem;">0 chars</span>
                </div>
            </div>
        </div>

        <!-- Meta JSON -->
        <div class="card mb-3">
            <div class="card-header py-2 bg-light d-flex align-items-center justify-content-between">
                <h6 class="mb-0"><i class="fas fa-code me-2 text-muted"></i>Meta JSON <small class="text-muted fw-normal">(auto-generated)</small></h6>
                <button type="button" id="btnMeta" class="btn btn-sm btn-outline-secondary waves-effect">
                    <i class="fas fa-sync-alt me-1"></i> Regenerate
                </button>
            </div>
            <div class="card-body">
                <textarea id="meta_json" name="meta_json" class="form-control" rows="4" readonly style="font-size:.8rem;font-family:monospace;background:#f8fafc;"><?= esc($row['meta_json'] ?? '') ?></textarea>
                <small class="text-muted">Stores only placeholders used in the body. Auto-updates as you type.</small>
            </div>
        </div>

        <!-- Save -->
        <div class="card">
            <div class="card-body py-2 d-flex align-items-center justify-content-center gap-2">
                <button type="submit" class="btn btn-primary waves-effect px-4">
                    <i class="fas fa-save me-1"></i> Save Template
                </button>
                <a href="<?= site_url('sms-templates') ?>" class="btn btn-outline-secondary waves-effect">Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){

    var nameInput = document.querySelector('input[name="name"]');
    var codeInput = document.querySelector('input[name="code"]');
    var bodyTa    = document.getElementById('body');
    var metaTa    = document.getElementById('meta_json');
    var sel       = document.getElementById('ph_select');
    var btnInsert = document.getElementById('btnInsert');
    var btnMeta   = document.getElementById('btnMeta');
    var charCount = document.getElementById('charCount');

    if (!bodyTa || !metaTa || !sel || !btnInsert || !btnMeta) return;

    // ── Code auto-generate ──
    if (nameInput && codeInput) {
        var isLocked = (codeInput.dataset.lock === '1');
        var touched = false;
        codeInput.addEventListener('input', function(){ touched = true; });

        function toCode(v){
            return (v || '').trim().toUpperCase()
                .replace(/[^A-Z0-9]+/g, '_').replace(/^_+|_+$/g, '').replace(/_+/g, '_') || 'TEMPLATE';
        }

        nameInput.addEventListener('input', function(){
            if (isLocked || touched) return;
            codeInput.value = toCode(nameInput.value);
        });
    }

    // ── Character count ──
    function updateCharCount(){
        var len = (bodyTa.value || '').length;
        var segments = Math.ceil(len / 160) || 1;
        charCount.textContent = len + ' chars / ' + segments + ' segment' + (segments > 1 ? 's' : '');
        charCount.className = 'badge ' + (len > 160 ? 'bg-label-warning' : 'bg-label-secondary');
        charCount.style.fontSize = '.75rem';
    }

    // ── Placeholders & Meta ──
    function insertAtCursor(input, text){
        if (!input || !text) return;
        input.focus();
        var start = input.selectionStart, end = input.selectionEnd;
        if (typeof start === 'number') {
            var val = input.value || '';
            input.value = val.slice(0, start) + text + val.slice(end);
            input.selectionStart = input.selectionEnd = start + text.length;
        } else {
            input.value = (input.value || '') + text;
        }
    }

    function extractPlaceholders(str){
        var re = /\{([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)\}/g;
        var uniq = {}, m;
        while ((m = re.exec(str || '')) !== null) uniq[m[1]] = true;
        return Object.keys(uniq).sort();
    }

    function groupByRoot(keys){
        var map = {};
        keys.forEach(function(k){ var root = k.split('.')[0]; (map[root] = map[root] || []).push(k); });
        return map;
    }

    function buildMeta(){
        var keys = extractPlaceholders(bodyTa.value);
        metaTa.value = JSON.stringify({ placeholders: groupByRoot(keys) }, null, 2);
    }

    async function loadQuickSelect(){
        sel.innerHTML = '<option value="">Loading...</option>';
        try {
            var url = '<?= site_url("placeholders") ?>?scope=' + encodeURIComponent('sms');
            var res = await fetch(url, { credentials: 'same-origin' });
            var json = await res.json();
            var items = (json && Array.isArray(json.data)) ? json.data : [];

            if (!items.length) { sel.innerHTML = '<option value="">No placeholders</option>'; return; }

            var groups = {};
            items.forEach(function(p){
                var g = String(p.group || 'general').trim() || 'general';
                (groups[g] = groups[g] || []).push(p);
            });

            sel.innerHTML = '<option value="">Select placeholder...</option>';
            Object.keys(groups).sort().forEach(function(g){
                var og = document.createElement('optgroup');
                og.label = g.toUpperCase();
                groups[g].forEach(function(p){
                    var opt = document.createElement('option');
                    opt.value = p.placeholder;
                    opt.textContent = p.placeholder + ' — ' + (p.label || '');
                    og.appendChild(opt);
                });
                sel.appendChild(og);
            });
        } catch (e) {
            sel.innerHTML = '<option value="">Failed to load</option>';
        }
    }

    btnInsert.addEventListener('click', function(){
        var ph = sel.value || '';
        if (!ph) return;
        insertAtCursor(bodyTa, ph);
        buildMeta();
        updateCharCount();
    });

    btnMeta.addEventListener('click', buildMeta);

    var timer = null;
    bodyTa.addEventListener('input', function(){
        clearTimeout(timer);
        timer = setTimeout(buildMeta, 300);
        updateCharCount();
    });

    // Init
    loadQuickSelect();
    buildMeta();
    updateCharCount();
});
</script>

<?php echo $this->endSection(); ?>
