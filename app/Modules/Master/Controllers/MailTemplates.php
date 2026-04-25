<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use Modules\Master\Models\MailTemplate\MailTemplateModel;
use Modules\Master\Models\MailTemplate\MailTemplateAttachmentModel;
use Modules\Master\Models\MailTemplate\MailTemplateDocumentCategoryModel;
use Modules\Master\Models\MailTemplate\MailTemplateGroupAccessModel;
use Modules\Master\Models\DocAccess\DocCatModel;
use App\Services\MailTemplateRenderer;
use App\Services\S3Service;
use CodeIgniter\Exceptions\PageNotFoundException;

class MailTemplates extends BaseController
{
    protected MailTemplateModel $model;
    protected MailTemplateAttachmentModel $attachmentModel;
    protected MailTemplateDocumentCategoryModel $docMapModel;
    protected MailTemplateGroupAccessModel $groupAccessModel;
    protected DocCatModel $documentCategoryModel;
    protected MailTemplateRenderer $renderer;

    protected array $scopePermissions = [
        'system' => ['superadmin', 'manager'],
        'common' => ['superadmin', 'manager', 'admin', 'account', 'installer','salesrep'],
        // my => all logged-in users
    ];

    public function __construct()
    {
        $this->model                 = new MailTemplateModel();
        $this->attachmentModel       = new MailTemplateAttachmentModel();
        $this->docMapModel           = new MailTemplateDocumentCategoryModel();
        $this->groupAccessModel      = new MailTemplateGroupAccessModel();
        $this->documentCategoryModel = new DocCatModel();
        $this->renderer              = new MailTemplateRenderer();
    }

    /**
     * LIST page with tabs: system/common/my
     */
    public function index(string $tab = 'my')
    {
        $tab = $this->normalizeTab($tab);

        if ($tab === 'default') {
            return redirect()->to(site_url('mail-templates/my'));
        }

        $ctx = $this->getTabContext($tab);

        if (!$ctx['canView']) {
            return $this->deny();
        }

        $templates = $this->model
            ->where('scope', $ctx['scope'])
            ->where('owner_id', $ctx['owner_id'])
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('\Modules\Master\Views\mail_templates\index', array_merge($this->data, [
            'tab'       => $tab,
            'ctx'       => $ctx,
            'templates' => $templates,
        ]));
    }

    public function create(string $tab)
    {
        $tab = $this->normalizeTab($tab);
        $ctx = $this->getTabContext($tab);

        if (!$ctx['canManage']) {
            return $this->deny();
        }

        return view('\Modules\Master\Views\mail_templates\form', array_merge($this->data, [
            'tab'    => $tab,
            'ctx'    => $ctx,
            'mode'   => 'create',
            'row'    => [
                'id'               => null,
                'scope'            => $ctx['scope'],
                'owner_id'         => $ctx['owner_id'],
                'code'             => '',
                'name'             => '',
                'subject'          => '',
                'send_to_type'     => 'customer',
                'other_to_emails'  => '',
                'cc_emails'        => '',
                'bcc_emails'       => '',
                'body_html'        => '',
                'body_text'        => '',
                'meta_json'        => '',
                'is_active'        => 1,
            ],
            'documentCategories' => $this->documentCategoryModel
                ->where('status', 1)
                ->orderBy('name', 'ASC')
                ->findAll(),
            'selectedCategoryIds' => [],
            'attachments'         => [],
            'allGroups'           => $this->getAllGroups(),
            'selectedGroups'      => [],
            'errors'              => session('errors') ?? [],
        ]));
    }

    public function store(string $tab)
    {
        $tab = $this->normalizeTab($tab);
        $ctx = $this->getTabContext($tab);

        if (!$ctx['canManage']) {
            return $this->deny();
        }

        $data = $this->getPostData();
        $data['scope']    = $ctx['scope'];
        $data['owner_id'] = $ctx['owner_id'];

        $errors = $this->validateTemplate($data, null);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $templateId = (int) $this->model->insert($data, true);

        if ($templateId <= 0) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', ['db' => 'Failed to save template.']);
        }

        $this->saveDocumentCategoryMappings($templateId, true);
        $this->saveGroupAccess($templateId);
        $attachmentErrors = $this->saveAttachments($templateId);

        if (!empty($attachmentErrors)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', ['attachments' => implode(' ', $attachmentErrors)]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('errors', ['db' => 'Failed to save template.']);
        }

        return redirect()->to(site_url('mail-templates/' . $tab))
            ->with('success', 'Template created.');
    }

    public function edit(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('mail-templates/common'))->with('error', 'Template not found.');
        }

        $tab = $this->tabFromRow($row);
        $ctx = $this->getTabContext($tab);

        if (!$this->canAccessRow($row, $ctx)) {
            return $this->deny();
        }

        $selectedCategoryIds = $this->docMapModel
            ->where('template_id', $row['id'])
            ->findColumn('document_category_id') ?? [];

        $attachments = $this->attachmentModel
            ->where('template_id', $row['id'])
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('\Modules\Master\Views\mail_templates\form', array_merge($this->data, [
            'tab'                  => $tab,
            'ctx'                  => $ctx,
            'mode'                 => 'edit',
            'row'                  => $row,
            'errors'               => session('errors') ?? [],
            'documentCategories'   => $this->documentCategoryModel
                ->where('status', 1)
                ->orderBy('name', 'ASC')
                ->findAll(),
            'selectedCategoryIds'  => $selectedCategoryIds,
            'attachments'          => $attachments,
            'allGroups'            => $this->getAllGroups(),
            'selectedGroups'       => $this->groupAccessModel->groupsForTemplate((int)$row['id']),
        ]));
    }

    public function update(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('mail-templates/common'))->with('error', 'Template not found.');
        }

        $tab = $this->tabFromRow($row);
        $ctx = $this->getTabContext($tab);

        if (!$this->canAccessRow($row, $ctx) || !$ctx['canManage']) {
            return $this->deny();
        }

        $data              = $this->getPostData();
        $data['scope']     = $row['scope'];
        $data['owner_id']  = (int) $row['owner_id'];

        $errors = $this->validateTemplate($data, $id);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->model->update($id, $data);

        $this->saveDocumentCategoryMappings($id, true);
        $this->saveGroupAccess($id);

        $attachmentErrors = $this->saveAttachments($id);
        if (!empty($attachmentErrors)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', ['attachments' => implode(' ', $attachmentErrors)]);
        }

        $deleteErrors = $this->deleteSelectedAttachments($id);
        if (!empty($deleteErrors)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('errors', ['attachments' => implode(' ', $deleteErrors)]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('errors', ['db' => 'Failed to update template.']);
        }

        return redirect()->to(site_url('mail-templates/' . $tab))
            ->with('success', 'Template updated.');
    }

    public function delete(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('mail-templates/common'))->with('error', 'Template not found.');
        }

        $tab = $this->tabFromRow($row);
        $ctx = $this->getTabContext($tab);

        if (!$this->canAccessRow($row, $ctx) || !$ctx['canManage']) {
            return $this->deny();
        }

        $this->model->delete($id);

        return redirect()->to(site_url('mail-templates/' . $tab))
            ->with('success', 'Template deleted.');
    }

    public function duplicate(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('mail-templates/common'))->with('error', 'Template not found.');
        }

        $tab = $this->tabFromRow($row);
        $ctx = $this->getTabContext($tab);

        if (!$this->canAccessRow($row, $ctx) || !$ctx['canManage']) {
            return $this->deny();
        }

        $base = $row['code'] . '_COPY';
        $code = $this->nextUniqueCode($row['scope'], (int) $row['owner_id'], $base);

        unset($row['id'], $row['created_at'], $row['updated_at'], $row['deleted_at']);
        $row['code'] = $code;
        $row['name'] = ($row['name'] ?? '') . ' (Copy)';

        $db = \Config\Database::connect();
        $db->transStart();

        $newId = (int) $this->model->insert($row, true);

        if ($newId > 0) {
            $categoryIds = $this->docMapModel
                ->where('template_id', $id)
                ->findColumn('document_category_id') ?? [];

            foreach ($categoryIds as $categoryId) {
                $this->docMapModel->insert([
                    'template_id' => $newId,
                    'document_category_id' => (int) $categoryId,
                ]);
            }

            $attachments = $this->attachmentModel
                ->where('template_id', $id)
                ->findAll();

            foreach ($attachments as $att) {
                unset($att['id'], $att['created_at'], $att['updated_at'], $att['deleted_at']);
                $att['template_id'] = $newId;
                $this->attachmentModel->insert($att);
            }

            // Copy group access
            $srcGroups = $this->groupAccessModel->groupsForTemplate($id);
            if (!empty($srcGroups)) {
                $this->groupAccessModel->syncGroups($newId, $srcGroups);
            }
        }

        $db->transComplete();

        if (!$db->transStatus() || $newId <= 0) {
            return redirect()->back()->with('error', 'Failed to duplicate template.');
        }

        return redirect()->to(site_url('mail-templates/edit/' . $newId))
            ->with('success', 'Template duplicated.');
    }

    public function preview(int $id)
    {
        $row = $this->model->find($id);

        if (!$row) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tab = $this->tabFromRow($row);
        $ctx = $this->getTabContext($tab);

        if (!$this->canAccessRow($row, $ctx)) {
            return $this->deny();
        }

        preg_match_all('/{{(.*?)}}/', (string) ($row['body_html'] ?? ''), $matches);
        $placeholders = $matches[1] ?? [];

        $sampleValues = [];
        foreach ($placeholders as $p) {
            $p = trim((string) $p);
            if ($p === '') {
                continue;
            }
            $sampleValues[$p] = ucfirst(str_replace('_', ' ', $p));
        }

        return view('\Modules\Master\Views\mail_templates\preview', array_merge($this->data, [
            'row'          => $row,
            'sampleValues' => $sampleValues,
            'previewHtml'  => null,
        ]));
    }

    public function previewRender(int $id)
    {
        $row = $this->model->find($id);

        if (!$row) {
            throw PageNotFoundException::forPageNotFound();
        }

        $tab = $this->tabFromRow($row);
        $ctx = $this->getTabContext($tab);

        if (!$this->canAccessRow($row, $ctx)) {
            return $this->deny();
        }

        $vars = $this->request->getPost('vars') ?? [];
        $html = (string) ($row['body_html'] ?? '');

        foreach ((array) $vars as $key => $val) {
            $html = str_replace('{{' . $key . '}}', (string) $val, $html);
        }

        return view('\Modules\Master\Views\mail_templates\preview', array_merge($this->data, [
            'row'          => $row,
            'sampleValues' => (array) $vars,
            'previewHtml'  => $html,
        ]));
    }

    // ------------------------
    // Helpers
    // ------------------------

    private function normalizeTab(string $tab): string
    {
        $tab = strtolower(trim($tab));

        if ($tab === '' || $tab === '/') {
            return 'default';
        }

        if (!in_array($tab, ['system', 'common', 'my'], true)) {
            return 'my';
        }

        return $tab;
    }

    private function getTabContext(string $tab): array
    {
        $userId = $this->currentUserId();

        if ($tab === 'system') {
            $can = $this->inAllowedGroups($this->scopePermissions['system'] ?? []);
            return [
                'tab'       => 'system',
                'scope'     => 'system',
                'owner_id'  => 0,
                'title'     => 'System Templates',
                'canView'   => $can,
                'canManage' => $can,
            ];
        }

        if ($tab === 'common') {
            $can = $this->inAllowedGroups($this->scopePermissions['common'] ?? []);
            return [
                'tab'       => 'common',
                'scope'     => 'common',
                'owner_id'  => 0,
                'title'     => 'Common Templates',
                'canView'   => $can,
                'canManage' => $can,
            ];
        }

        $canView = $userId > 0;

        return [
            'tab'       => 'my',
            'scope'     => 'individual',
            'owner_id'  => $userId,
            'title'     => 'My Templates',
            'canView'   => $canView,
            'canManage' => $canView,
        ];
    }

    private function tabFromRow(array $row): string
    {
        $scope = $row['scope'] ?? 'common';
        $owner = (int) ($row['owner_id'] ?? 0);

        if ($scope === 'system' && $owner === 0) {
            return 'system';
        }

        if ($scope === 'common' && $owner === 0) {
            return 'common';
        }

        return 'my';
    }

    private function canAccessRow(array $row, array $ctx): bool
    {
        if (($row['scope'] ?? '') !== $ctx['scope']) {
            return false;
        }

        if ((int) ($row['owner_id'] ?? 0) !== (int) $ctx['owner_id']) {
            return false;
        }

        return (bool) $ctx['canView'];
    }

    private function validateTemplate(array $data, ?int $excludeId): array
    {
        $errors = [];

        $code         = trim((string) ($data['code'] ?? ''));
        $name         = trim((string) ($data['name'] ?? ''));
        $subject      = trim((string) ($data['subject'] ?? ''));
        $isActive     = (int) ($data['is_active'] ?? 0);
        $sendToType   = trim((string) ($data['send_to_type'] ?? ''));
        $otherTo      = trim((string) ($data['other_to_emails'] ?? ''));
        $ccEmails     = trim((string) ($data['cc_emails'] ?? ''));
        $bccEmails    = trim((string) ($data['bcc_emails'] ?? ''));

        if ($code === '') {
            $errors['code'] = 'Code is required.';
        } elseif (strlen($code) > 80) {
            $errors['code'] = 'Code max 80 chars.';
        } elseif (!preg_match('/^[A-Za-z0-9_.-]+$/', $code)) {
            $errors['code'] = 'Code can contain only letters, numbers, underscore, dash, dot.';
        }

        if ($name === '') {
            $errors['name'] = 'Name is required.';
        } elseif (strlen($name) > 150) {
            $errors['name'] = 'Name max 150 chars.';
        }

        if ($subject === '') {
            $errors['subject'] = 'Subject is required.';
        } elseif (strlen($subject) > 255) {
            $errors['subject'] = 'Subject max 255 chars.';
        }

        if (!in_array($isActive, [0, 1], true)) {
            $errors['is_active'] = 'Invalid active value.';
        }

        if (!in_array($sendToType, ['customer', 'customer_sales_rep', 'sales_rep', 'other'], true)) {
            $errors['send_to_type'] = 'Invalid send email to option.';
        }

        if ($sendToType === 'other' && $otherTo === '') {
            $errors['other_to_emails'] = 'Other email is required when Send To = Other.';
        }

        if ($ccEmails !== '' && !$this->isValidEmailList($ccEmails)) {
            $errors['cc_emails'] = 'Invalid CC email list.';
        }

        if ($bccEmails !== '' && !$this->isValidEmailList($bccEmails)) {
            $errors['bcc_emails'] = 'Invalid BCC email list.';
        }

        if ($otherTo !== '' && !$this->isValidEmailList($otherTo)) {
            $errors['other_to_emails'] = 'Invalid Other email list.';
        }

        if ($code !== '' && $this->codeExists($data['scope'], (int) $data['owner_id'], $code, $excludeId)) {
            $errors['code'] = 'This code already exists for this scope/owner.';
        }

        return $errors;
    }

    private function codeExists(string $scope, int $ownerId, string $code, ?int $excludeId): bool
    {
        $qb = $this->model
            ->where('scope', $scope)
            ->where('owner_id', $ownerId)
            ->where('code', $code);

        if ($excludeId) {
            $qb = $qb->where('id !=', $excludeId);
        }

        $row = $qb->first();

        return !empty($row);
    }

    private function nextUniqueCode(string $scope, int $ownerId, string $base): string
    {
        $code = $base;
        $i    = 1;

        while ($this->codeExists($scope, $ownerId, $code, null)) {
            $code = $base . '_' . $i;
            $i++;
        }

        return $code;
    }

    private function getPostData(): array
    {
        return [
            'code'            => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'            => trim((string) $this->request->getPost('name')),
            'subject'         => trim((string) $this->request->getPost('subject')),
            'send_to_type'    => trim((string) $this->request->getPost('send_to_type')),
            'other_to_emails' => $this->normalizeEmailList($this->request->getPost('other_to_emails')),
            'cc_emails'       => $this->normalizeEmailList($this->request->getPost('cc_emails')),
            'bcc_emails'      => $this->normalizeEmailList($this->request->getPost('bcc_emails')),
            'body_html'       => (string) $this->request->getPost('body_html'),
            'body_text'       => (string) $this->request->getPost('body_text'),
            'meta_json'       => (string) $this->request->getPost('meta_json'),
            'is_active'       => (int) ($this->request->getPost('is_active') ? 1 : 0),
        ];
    }

    private function currentUserId(): int
    {
        if (function_exists('user_id')) {
            return (int) user_id();
        }

        return (int) (session('user_id') ?? 0);
    }

    private function inAllowedGroups(array $groups): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        foreach ($groups as $g) {
            if ($user->inGroup($g)) {
                return true;
            }
        }

        return false;
    }

    private function deny()
    {
        return $this->response->setStatusCode(403)->setBody('Access denied');
    }

    private function normalizeEmailList($value): string
    {
        if (is_array($value)) {
            $emails = $value;
        } else {
            $emails = preg_split('/[\s,;]+/', (string) $value);
        }

        $emails = array_filter(array_map(static function ($email) {
            $email = trim((string) $email);
            return filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : null;
        }, $emails));

        $emails = array_values(array_unique($emails));

        return implode(',', $emails);
    }

    private function isValidEmailList(string $emails): bool
    {
        if ($emails === '') {
            return true;
        }

        $parts = preg_split('/[\s,;]+/', $emails);
        foreach ((array) $parts as $email) {
            $email = trim((string) $email);
            if ($email === '') {
                continue;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return false;
            }
        }

        return true;
    }

    private function saveDocumentCategoryMappings(int $templateId, bool $reset = false): void
    {
        $categoryIds = $this->request->getPost('document_category_ids') ?? [];
        $categoryIds = array_values(array_unique(array_filter(array_map('intval', (array) $categoryIds))));

        if ($reset) {
            $this->docMapModel->where('template_id', $templateId)->delete();
        }

        foreach ($categoryIds as $categoryId) {
            $exists = $this->docMapModel
                ->where('template_id', $templateId)
                ->where('document_category_id', $categoryId)
                ->first();

            if (!$exists) {
                $this->docMapModel->insert([
                    'template_id'          => $templateId,
                    'document_category_id' => $categoryId,
                ]);
            }
        }
    }

    /**
     * Upload attachments to S3 and save DB rows.
     * Returns array of error messages.
     */
    private function saveAttachments(int $templateId): array
    {
        $errors = [];

        $files = $this->request->getFiles();
        $attachments = $files['default_attachments'] ?? null;

        if (!$attachments) {
            return $errors;
        }

        if (!is_array($attachments)) {
            $attachments = [$attachments];
        }

        $s3 = service('s3');
        $uploadFolder = 'uploads/document/common_doc';
        $baseKey = trim($uploadFolder, '/');

        foreach ($attachments as $file) {
            if (!$file || !$file->isValid() || $file->hasMoved()) {
                continue;
            }

            $origName = trim((string) $file->getClientName());
            $origBase = pathinfo($origName, PATHINFO_FILENAME);
            $origExt  = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));

            if ($origExt === '') {
                $origExt = strtolower((string) $file->getClientExtension());
            }

            $safeBase = preg_replace('/[^a-zA-Z0-9\-\_\s]/', '', $origBase);
            $safeBase = trim((string) preg_replace('/\s+/', ' ', $safeBase));
            $safeBase = str_replace(' ', '_', $safeBase);

            if ($safeBase === '') {
                $safeBase = 'file';
            }

            $finalName = $safeBase . ($origExt ? '.' . $origExt : '');

            $finalName = $this->resolveUniqueAttachmentName($templateId, $finalName);

            $s3Key = $baseKey . '/' . $finalName;

            $uploaded = $s3->upload_file_aws_s3([
                'file'          => $file->getTempName(),
                's3_key'        => $s3Key,
                'upload_folder' => $uploadFolder,
                'contentType'   => $file->getClientMimeType(),
            ]);

            if (($uploaded['error'] ?? 'Yes') !== 'No') {
                $errors[] = $uploaded['msg'] ?? $uploaded['message'] ?? ('Upload failed for ' . $finalName);
                continue;
            }

            $fileUrl = $uploaded['file_url'] ?? $uploaded['url'] ?? $s3->publicUrl($s3Key);

            $ok = $this->attachmentModel->insert([
                'template_id' => $templateId,
                'file_name'   => $finalName,
                'stored_name' => $finalName,
                'file_path'   => $fileUrl,
                'mime_type'   => $file->getClientMimeType(),
                'file_size'   => $file->getSize(),
            ]);

            if (!$ok) {
                $s3->delete_file_aws_s3(['s3_key' => $s3Key]);
                $errors[] = 'Database error while saving attachment: ' . $finalName;
            }
        }

        return $errors;
    }

    private function resolveUniqueAttachmentName(int $templateId, string $fileName): string
    {
        $baseNoExt = pathinfo($fileName, PATHINFO_FILENAME);
        $ext       = pathinfo($fileName, PATHINFO_EXTENSION);

        $candidate = $fileName;
        $i = 2;

        while (
            $this->attachmentModel
                ->where('template_id', $templateId)
                ->where('stored_name', $candidate)
                ->countAllResults() > 0
        ) {
            $candidate = $baseNoExt . '_' . $i . ($ext ? '.' . $ext : '');
            $i++;
        }

        return $candidate;
    }

    /**
     * Delete selected attachment rows and S3 files if possible.
     * Returns array of error messages.
     */
    private function deleteSelectedAttachments(int $templateId): array
    {
        $errors = [];
        $deleteIds = $this->request->getPost('delete_attachment_ids') ?? [];
        $deleteIds = array_map('intval', (array) $deleteIds);

        if (empty($deleteIds)) {
            return $errors;
        }

        $rows = $this->attachmentModel
            ->where('template_id', $templateId)
            ->whereIn('id', $deleteIds)
            ->findAll();

        if (empty($rows)) {
            return $errors;
        }

        $s3 = service('s3');
        $baseKey = 'uploads/document/common_doc';

        foreach ($rows as $row) {
            try {
                $storedName = trim((string) ($row['stored_name'] ?? ''));
                if ($storedName !== '') {
                    $s3Key = $baseKey . '/' . $storedName;
                    $s3->delete_file_aws_s3(['s3_key' => $s3Key]);
                }

                $this->attachmentModel->delete((int) $row['id']);
            } catch (\Throwable $e) {
                $errors[] = 'Failed to delete attachment: ' . ($row['file_name'] ?? 'Unknown file');
            }
        }

        return $errors;
    }

    /**
     * Save shared group access from POST data.
     */
    private function saveGroupAccess(int $templateId): void
    {
        $groups = $this->request->getPost('shared_groups') ?? [];
        $groups = is_array($groups) ? $groups : [];
        $this->groupAccessModel->syncGroups($templateId, $groups);
    }

    /**
     * Get all available user groups from the groups table.
     */
    private function getAllGroups(): array
    {
        $db = \Config\Database::connect();
        return $db->table('groups')
            ->select('name')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }
}