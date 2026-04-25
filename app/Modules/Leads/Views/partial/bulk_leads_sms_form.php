<?php
$lead_ids  = $lead_ids ?? [];
$leedsSafe = $leads ?? [];
$count     = (int) ($count ?? count($lead_ids));
$templates = $templates ?? [];

$templateMap = [];
foreach ($templates as $tpl) {
    $code = (string) ($tpl['code'] ?? '');
    if ($code === '') {
        continue;
    }

    $templateMap[$code] = [
        'id'   => (int) ($tpl['id'] ?? 0),
        'code' => $code,
        'name' => (string) ($tpl['name'] ?? $code),
        'body' => (string) ($tpl['body'] ?? ''),
    ];
}
?>

<?= form_open('leads/bulk_leads_sms_send', ['id' => 'offcanvas_form']) ?>
<?= csrf_field() ?>

<?php foreach ($lead_ids as $id): ?>
    <input type="hidden" name="lead_ids[]" value="<?= (int) $id ?>">
<?php endforeach; ?>

<div class="mb-3">
    <label class="form-label">Selected Leads</label>
    <input type="text" class="form-control" value="<?= (int) $count ?> lead(s)" readonly>
</div>

<div class="mb-3">
    <label class="form-label">Recipients Preview</label>
    <div class="border rounded p-2 bg-light" style="max-height:220px; overflow-y:auto;">
        <?php if (!empty($leedsSafe)): ?>
            <ul class="mb-0 ps-3">
                <?php foreach ($leedsSafe as $row): ?>
                    <?php
                    $name  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    $phone = trim((string) ($row['mobile_no'] ?? ''));
                    if ($phone === '') {
                        $phone = trim((string) ($row['phone_no'] ?? ''));
                    }
                    ?>
                    <li>
                        <?= esc($name !== '' ? $name : ('Lead ID ' . ($row['id'] ?? ''))) ?>
                        <?php if ($phone !== ''): ?>
                            - <?= esc($phone) ?>
                        <?php else: ?>
                            - <span class="text-danger">No phone</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="text-muted">No recipient preview available.</div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">SMS Template</label>
        <select name="template_code" id="bulk_sms_template_code" class="form-select">
            <option value="">Manual SMS</option>
            <?php foreach ($templates as $tpl): ?>
                <option value="<?= esc($tpl['code']) ?>">
                    <?= esc($tpl['name'] ?? $tpl['code']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback d-block" data-field="template_code"></div>
    </div>

    <div class="col-md-6">
        <label class="form-label">Message Info</label>
        <input type="text" id="bulk_sms_meta" class="form-control" value="Manual SMS" readonly>
        <small class="text-muted d-block mt-1">Template content will load into the message box. You can edit it before sending.</small>
    </div>
</div>

<div class="mt-3">
    <label class="form-label">SMS Message <span class="text-danger">*</span></label>
    <textarea
        name="message"
        id="bulk_sms_message"
        class="form-control"
        rows="6"
        maxlength="1000"
        placeholder="Write your SMS here..."
    ></textarea>
    <div class="invalid-feedback d-block" data-field="message"></div>

    <div class="d-flex justify-content-between mt-2">
        <small class="text-muted">
            You can use template placeholders if supported by your SMS renderer.
        </small>
        <small class="text-muted">
            <span id="bulk_sms_char_count">0</span> characters
        </small>
    </div>
</div>

<div class="mt-3">
    <div class="border rounded bg-light p-2">
        <div class="fw-semibold mb-1">SMS Preview</div>
        <div id="bulk_sms_preview" class="small text-break text-wrap text-muted">No message entered.</div>
    </div>
</div>

<script>
window.bulkSmsTemplates = <?= json_encode($templateMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<script>
(function () {
    const templateEl  = document.getElementById('bulk_sms_template_code');
    const messageEl   = document.getElementById('bulk_sms_message');
    const metaEl      = document.getElementById('bulk_sms_meta');
    const previewEl   = document.getElementById('bulk_sms_preview');
    const countEl     = document.getElementById('bulk_sms_char_count');
    const templateMap = window.bulkSmsTemplates || {};

    function updatePreview() {
        const text = (messageEl.value || '').trim();
        countEl.textContent = messageEl.value.length;

        if (text === '') {
            previewEl.textContent = 'No message entered.';
            previewEl.classList.add('text-muted');
        } else {
            previewEl.textContent = text;
            previewEl.classList.remove('text-muted');
        }
    }

    function applyTemplate() {
        const code = templateEl.value || '';

        if (!code || !templateMap[code]) {
            metaEl.value = 'Manual SMS';
            return;
        }

        const tpl = templateMap[code];
        metaEl.value = (tpl.name || tpl.code || 'Template') + ' selected';
        messageEl.value = tpl.body || '';
        updatePreview();
    }

    if (templateEl) {
        templateEl.addEventListener('change', applyTemplate);
    }

    if (messageEl) {
        messageEl.addEventListener('input', updatePreview);
        messageEl.addEventListener('change', updatePreview);
    }

    updatePreview();
})();
</script>

<?= form_close() ?>