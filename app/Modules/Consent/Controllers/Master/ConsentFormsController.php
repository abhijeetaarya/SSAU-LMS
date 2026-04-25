<?php

namespace Modules\Consent\Controllers\Master;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

use Modules\Consent\Models\ConsentFormModel;
use Modules\Consent\Models\ConsentFormFieldModel;
use Modules\Consent\Models\ConsentFormVersionModel;
use Modules\Consent\Models\ConsentInstanceModel;

class ConsentFormsController extends BaseController
{
    protected ConsentFormVersionModel $versionModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->versionModel = new ConsentFormVersionModel();
    }

    /**
     * Page 1 — List all consent forms with version/instance counts.
     */
    public function index()
    {
        $forms = (new ConsentFormModel())->orderBy('id', 'DESC')->findAll();

        $instanceModel = new ConsentInstanceModel();

        foreach ($forms as &$f) {
            $fId = (int) $f['id'];

            // Live version
            $live = $this->versionModel->getLive($fId);
            $f['live_version'] = $live ? (int) $live['version'] : null;

            // Draft version
            $draft = $this->versionModel
                ->where('consent_form_id', $fId)
                ->where('status', 'draft')
                ->orderBy('version', 'DESC')
                ->first();
            $f['has_draft']    = !empty($draft);
            $f['draft_id']     = $draft ? (int) $draft['id'] : null;
            $f['draft_version'] = $draft ? (int) $draft['version'] : null;

            // Instance count
            $f['instance_count'] = $instanceModel
                ->where('consent_form_id', $fId)
                ->countAllResults(false);
        }

        return view('\Modules\Consent\Views\master\forms_index', array_merge($this->data, [
            'forms' => $forms,
        ]));
    }

    /**
     * "Edit Content" — redirect to editor.
     * Auto-creates a draft if none exists (cloning live if available).
     */
    public function editContent(int $formId)
    {
        $form = (new ConsentFormModel())->find($formId);
        if (!$form) {
            return redirect()->to(site_url('consent-master/forms'))->with('error', 'Form not found');
        }

        // Find existing draft or create one
        $draft = $this->versionModel
            ->where('consent_form_id', $formId)
            ->where('status', 'draft')
            ->orderBy('version', 'DESC')
            ->first();

        if (!$draft) {
            $draft = $this->versionModel->createDraftFromLive($formId);
        }

        return redirect()->to(site_url('consent-master/forms/' . $formId . '/versions/' . $draft['id'] . '/edit'));
    }

    /**
     * Offcanvas: load form for Add/Edit.
     */
    public function consent_form()
    {
        $this->data['action'] = (string) $this->request->getPost('action');
        $this->data['id']     = (int) $this->request->getPost('id');

        $form = [];
        if ($this->data['action'] === 'Edit') {
            $form = (new ConsentFormModel())->find($this->data['id']);
            if (!$form) {
                return $this->jsonResponse([
                    'error'   => 'Yes',
                    'errors'  => '',
                    'message' => 'Consent form not found.',
                ]);
            }
        }

        $modRow = $this->db->table('custom_modules')
            ->select('id')
            ->where('module_key', 'consent')
            ->get()->getRowArray();

        $consentModuleId = (int) ($modRow['id'] ?? 0);

        $allFields = [];
        if ($consentModuleId) {
            $allFields = $this->db->table('custom_fields')
                ->where('module_id', $consentModuleId)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        }

        $mappedIds = [];
        if ($this->data['action'] === 'Edit') {
            $mappedIds = array_column(
                (new ConsentFormFieldModel())
                    ->where('consent_form_id', $this->data['id'])
                    ->orderBy('sort_order', 'ASC')
                    ->findAll(),
                'field_id'
            );
            $mappedIds = array_map('intval', $mappedIds);
        }

        return view('\Modules\Consent\Views\master\consent_form', array_merge(
            $this->data,
            compact('form', 'allFields', 'mappedIds')
        ));
    }

    /**
     * Offcanvas: process Add/Edit.
     */
    public function consent_form_post()
    {
        $action = (string) $this->request->getPost('action');
        $id     = (int) $this->request->getPost('id');

        if (trim((string) $this->request->getPost('title')) === '') {
            return $this->response->setJSON([
                'error'   => 'Yes',
                'errors'  => ['title' => 'Title is required'],
                'message' => 'Please provide required fields',
            ]);
        }

        if ($action === 'Add') {
            return $this->store();
        }

        if ($action === 'Edit') {
            return $this->update($id);
        }

        return $this->jsonResponse([
            'error'   => 'Yes',
            'errors'  => ['action' => 'Invalid action'],
            'message' => 'Invalid action',
        ]);
    }

    public function store()
    {
        $id = (new ConsentFormModel())->insert([
            'key'            => trim((string) $this->request->getPost('key')),
            'title'          => trim((string) $this->request->getPost('title')),
            'status'         => 'draft',
            'effective_from' => $this->request->getPost('effective_from') ?: null,
            'effective_to'   => $this->request->getPost('effective_to') ?: null,
        ]);

        $fieldIds = (array) $this->request->getPost('field_ids');
        $fieldIds = array_values(array_unique(array_map('intval', $fieldIds)));

        $mapModel = new ConsentFormFieldModel();

        $sort = 0;
        foreach ($fieldIds as $fid) {
            $mapModel->insert([
                'consent_form_id' => $id,
                'field_id'        => $fid,
                'sort_order'      => $sort++,
                'is_required'     => 0,
            ]);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'errors'  => '',
            'message' => 'Consent form created successfully.',
        ]);
    }

    public function update($id)
    {
        $id = (int) $id;

        $m    = new ConsentFormModel();
        $form = $m->find($id);
        if (!$form) {
            throw new \RuntimeException('Not found');
        }

        $m->update($id, [
            'title'          => trim((string) $this->request->getPost('title')),
            'effective_from' => $this->request->getPost('effective_from') ?: null,
            'effective_to'   => $this->request->getPost('effective_to') ?: null,
        ]);

        $fieldIds = (array) $this->request->getPost('field_ids');
        $fieldIds = array_values(array_unique(array_map('intval', $fieldIds)));

        $mapModel = new ConsentFormFieldModel();
        $mapModel->where('consent_form_id', $id)->delete();

        $sort = 0;
        foreach ($fieldIds as $fid) {
            $mapModel->insert([
                'consent_form_id' => $id,
                'field_id'        => $fid,
                'sort_order'      => $sort++,
                'is_required'     => 0,
            ]);
        }

        return $this->jsonResponse([
            'error'   => 'No',
            'errors'  => '',
            'message' => 'Consent form updated successfully.',
        ]);
    }

    public function publish($id)
    {
        (new ConsentFormModel())->update((int) $id, ['status' => 'published']);
        return redirect()->back()->with('success', 'Published');
    }
}
