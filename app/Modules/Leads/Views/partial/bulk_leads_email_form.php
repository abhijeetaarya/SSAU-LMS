<?php
$lead_ids   = $lead_ids ?? [];
$leads      = $leads ?? [];
$count      = (int) ($count ?? count($lead_ids));
$templates  = $templates ?? [];

$templateMap = [];
foreach ($templates as $tpl) {
    $code = (string) ($tpl['code'] ?? '');
    if ($code === '') {
        continue;
    }

    $templateMap[$code] = [
        'id'              => (int) ($tpl['id'] ?? 0),
        'code'            => $code,
        'name'            => (string) ($tpl['name'] ?? $code),
        'subject'         => (string) ($tpl['subject'] ?? ''),
        'body_html'       => (string) ($tpl['body_html'] ?? ''),
        'body_text'       => (string) ($tpl['body_text'] ?? ''),
        'cc_emails'       => (string) ($tpl['cc_emails'] ?? ''),
        'bcc_emails'      => (string) ($tpl['bcc_emails'] ?? ''),
        'send_to_type'    => (string) ($tpl['send_to_type'] ?? 'customer'),
        'other_to_emails' => (string) ($tpl['other_to_emails'] ?? ''),
    ];
}
?>

<?= form_open_multipart('leads/bulk_leads_email_send', ['id' => 'offcanvas_form']) ?>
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
    <div class="border rounded p-2 bg-light" style="max-height: 220px; overflow-y: auto;">
        <?php if (!empty($leads)): ?>
            <ul class="mb-0 ps-3">
                <?php foreach ($leads as $row): ?>
                    <?php
                    $name  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    $email = trim((string) ($row['email'] ?? ''));
                    ?>
                    <li>
                        <?= esc($name !== '' ? $name : ('Lead ID ' . ($row['id'] ?? ''))) ?>
                        <?php if ($email !== ''): ?>
                            - <?= esc($email) ?>
                        <?php else: ?>
                            - <span class="text-danger">No email</span>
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
    <div class="col-md-4">
        <label class="form-label">Email Template</label>
        <select name="template_code" id="bulk_email_template_code" class="form-select">
            <option value="">Manual Email</option>
            <?php foreach ($templates as $tpl): ?>
                <option value="<?= esc($tpl['code']) ?>">
                    <?= esc($tpl['name'] ?? $tpl['code']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback d-block" data-field="template_code"></div>
    </div>

    <div class="col-md-4">
        <label class="form-label">Send To</label>
        <input type="text" id="template_send_to_preview" class="form-control" value="Manual / Customer" readonly>
        <small class="text-muted d-block mt-1" id="template_other_to_preview" style="display:none;"></small>
    </div>

    <div class="col-md-4">
        <label class="form-label">Send Mode</label>
        <div class="form-check form-switch mt-2">
            <input class="form-check-input" type="checkbox" name="sync" id="bulk_email_sync" value="1">
            <label class="form-check-label" for="bulk_email_sync">Send immediately</label>
        </div>
        <small class="text-muted">Keep off to queue emails.</small>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-12">
        <label class="form-label">Subject <span class="text-danger">*</span></label>
        <input type="text" name="subject" id="bulk_email_subject" class="form-control" placeholder="Subject">
        <div class="invalid-feedback d-block" data-field="subject"></div>
    </div>

    <div class="col-md-6">
        <label class="form-label">CC List</label>
        <input type="text" name="cc_emails" id="bulk_email_cc_emails" class="form-control" placeholder="cc1@example.com, cc2@example.com">
        <div class="invalid-feedback d-block" data-field="cc_emails"></div>
    </div>

    <div class="col-md-6">
        <label class="form-label">BCC List</label>
        <input type="text" name="bcc_emails" id="bulk_email_bcc_emails" class="form-control" placeholder="bcc1@example.com, bcc2@example.com">
        <div class="invalid-feedback d-block" data-field="bcc_emails"></div>
    </div>
</div>

<div class="mt-3">
    <label class="form-label">Attachment(s)</label>
    <input type="file" name="attachments[]" class="form-control" multiple>
    <div class="invalid-feedback d-block" data-field="attachments"></div>
    <small class="text-muted">You can upload runtime attachments for this bulk email.</small>
</div>

<div class="mt-3">
    <label class="form-label">Email Body <span class="text-danger">*</span></label>
    <textarea name="message" id="bulk_email_message" class="form-control" rows="12" placeholder="Write your email message here..."></textarea>
    <div class="invalid-feedback d-block" data-field="message"></div>
    <small class="text-muted">Template content will load into the editor. You can modify it before sending.</small>
</div>

<script src="<?= base_url('public/assets/vendor/ckeditor/ckeditor.js') ?>"></script>
<script>
window.bulkMailTemplates = <?= json_encode($templateMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

<script>
(function () {
    const templateEl   = document.getElementById('bulk_email_template_code');
    const subjectEl    = document.getElementById('bulk_email_subject');
    const ccEl         = document.getElementById('bulk_email_cc_emails');
    const bccEl        = document.getElementById('bulk_email_bcc_emails');
    const sendToInfoEl = document.getElementById('template_send_to_preview');
    const otherToEl    = document.getElementById('template_other_to_preview');
    const messageId    = 'bulk_email_message';

    const templateMap = window.bulkMailTemplates || {};

    function sendToLabel(type) {
        switch (type) {
            case 'customer_sales_rep':
                return 'Customer & Sales Rep';
            case 'sales_rep':
                return 'Sales Rep';
            case 'other':
                return 'Other';
            case 'customer':
            default:
                return 'Customer';
        }
    }

    function getEditorInstance() {
        if (typeof CKEDITOR === 'undefined') {
            return null;
        }
        return CKEDITOR.instances[messageId] || null;
    }

    function setEditorData(content) {
        const editor = getEditorInstance();
        if (editor) {
            editor.setData(content || '');
            return;
        }

        const textarea = document.getElementById(messageId);
        if (textarea) {
            textarea.value = content || '';
        }
    }

    function getTemplateBody(tpl) {
        if (!tpl) {
            return '';
        }

        if ((tpl.body_html || '').trim() !== '') {
            return tpl.body_html || '';
        }

        return tpl.body_text || '';
    }

    function resetManualMode() {
        sendToInfoEl.value = 'Manual / Customer';
        otherToEl.style.display = 'none';
        otherToEl.textContent = '';

        subjectEl.value = '';
        ccEl.value = '';
        bccEl.value = '';
        setEditorData('');
    }

    function applyTemplate() {
        const code = templateEl.value || '';

        if (!code || !templateMap[code]) {
            resetManualMode();
            return;
        }

        const tpl = templateMap[code];

        subjectEl.value = tpl.subject || '';
        ccEl.value      = tpl.cc_emails || '';
        bccEl.value     = tpl.bcc_emails || '';
        setEditorData(getTemplateBody(tpl));

        const sendToType = tpl.send_to_type || 'customer';
        sendToInfoEl.value = sendToLabel(sendToType);

        if (sendToType === 'other' && (tpl.other_to_emails || '').trim() !== '') {
            otherToEl.style.display = 'block';
            otherToEl.textContent = 'Other recipients: ' + tpl.other_to_emails;
        } else {
            otherToEl.style.display = 'none';
            otherToEl.textContent = '';
        }
    }

    function initCKEditor4() {
        if (typeof CKEDITOR === 'undefined') {
            return;
        }

        if (CKEDITOR.instances[messageId]) {
            try {
                CKEDITOR.instances[messageId].destroy(true);
            } catch (e) {}
        }

        CKEDITOR.replace(messageId, {
            height: 300,
            removeButtons: 'Subscript,Superscript',
            allowedContent: true,
            toolbar: [
                { name: 'clipboard', items: ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'] },
                { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', '-', 'RemoveFormat'] },
                { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote'] },
                { name: 'links', items: ['Link', 'Unlink'] },
                { name: 'insert', items: ['Table', 'HorizontalRule', 'SpecialChar'] },
                { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
                { name: 'colors', items: ['TextColor', 'BGColor'] },
                { name: 'align', items: ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock'] },
                { name: 'document', items: ['Source'] }
            ]
        });
    }

    if (templateEl) {
        templateEl.addEventListener('change', applyTemplate);
    }

    initCKEditor4();
})();
</script>

<?= form_close() ?>