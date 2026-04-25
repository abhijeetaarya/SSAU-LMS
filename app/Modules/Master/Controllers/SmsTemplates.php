<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Master\Models\SmsTemplateModel;
use App\Services\SmsTemplateRenderer;

class SmsTemplates extends BaseController
{
    protected SmsTemplateModel $model;

    public function __construct()
    {
        $this->model = new SmsTemplateModel();
    }

    public function index()
    {
        $type = trim((string) $this->request->getGet('type')) ?: null;  // system/common/individual
        $q    = trim((string) $this->request->getGet('q')) ?: null;

        $rows = $this->model->listForUser((int) (user_id() ?? 0), $type, $q);

        return view('\Modules\\Master\\Views\\sms_templates\\index', array_merge($this->data, [
            'rows' => $rows,
            'type' => $type,
            'q'    => $q,
        ]));
    }

    public function create()
    {
        if ($this->request->getMethod() === 'POST') {
			
            $data = $this->collectInput();

            $rules = [
                'code'          => 'required|alpha_numeric_punct',
                'name'          => 'required|max_length[160]',
                'body'          => 'required',
                'template_type' => 'required|in_list[system,common,individual]',
                'scope'         => 'permit_empty|max_length[50]',
                'is_active'     => 'required|in_list[0,1]',
            ];

            if ($data['template_type'] === 'individual') {
                $data['owner_user_id'] = (int) user_id();
            } else {
                $data['owner_user_id'] = null;
            }

            if (!$this->validate($rules)) {
                return view('\Modules\\Master\\Views\\sms_templates\\form', array_merge($this->data, [
                    'mode'   => 'create',
                    'row'    => $data,
                    'errors' => $this->validator->getErrors(),
                ]));
            }
			
            $data['meta_json'] = json_encode($this->buildMeta($data['body']), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            $this->model->insert($data);

            return redirect()->to(site_url('sms-templates'))->with('message', 'Template created');
        }

        return view('\Modules\\Master\\Views\\sms_templates\\form', array_merge($this->data, [
            'mode' => 'create',
            'row'  => [
                'code'          => '',
                'name'          => '',
                'body'          => '',
                'meta_json'     => '',
                'template_type' => 'common',
                'owner_user_id' => null,
                'scope'         => 'sms',
                'is_active'     => 1,
            ],
            'errors' => [],
        ]));
    }

    public function edit(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('sms-templates'))->with('error', 'Template not found');
        }

        // protect system templates (same behavior as Email templates)
        if (($row['template_type'] ?? '') === 'system') {
            return redirect()->to(site_url('sms-templates'))->with('error', 'System SMS templates cannot be edited');
        }

        // protect other users' individual templates
        if (($row['template_type'] ?? '') === 'individual' && (int) ($row['owner_user_id'] ?? 0) !== (int) user_id()) {
            return redirect()->to(site_url('sms-templates'))->with('error', 'You cannot edit another user\'s template');
        }
		
        if ($this->request->getMethod() === 'POST') {
            
			$data = $this->collectInput();

            $rules = [
                'code'          => 'required|alpha_numeric_punct',
                'name'          => 'required|max_length[160]',
                'body'          => 'required',
                'template_type' => 'required|in_list[common,individual]', // system is locked
                'scope'         => 'permit_empty|max_length[50]',
                'is_active'     => 'required|in_list[0,1]',
            ];

            if ($data['template_type'] === 'individual') {
                $data['owner_user_id'] = (int) user_id();
            } else {
                $data['owner_user_id'] = null;
            }

            if (!$this->validate($rules)) {
                return view('\Modules\\Master\\Views\\sms_templates\\form', array_merge($this->data, [
                    'mode'   => 'edit',
                    'row'    => array_merge($row, $data),
                    'errors' => $this->validator->getErrors(),
                ]));
            }

            $data['meta_json'] = json_encode($this->buildMeta($data['body']), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

            $this->model->update($id, $data);
            return redirect()->to(site_url('sms-templates'))->with('message', 'Template updated');
        }

        return view('\Modules\\Master\\Views\\sms_templates\\form', array_merge($this->data, [
            'mode'   => 'edit',
            'row'    => $row,
            'errors' => [],
        ]));
    }

    public function delete(int $id)
    {
        $row = $this->model->find($id);
        if (!$row) {
            return redirect()->to(site_url('sms-templates'))->with('error', 'Template not found');
        }

        if (($row['template_type'] ?? '') === 'system') {
            return redirect()->to(site_url('sms-templates'))->with('error', 'System SMS templates cannot be deleted');
        }

        if (($row['template_type'] ?? '') === 'individual' && (int) ($row['owner_user_id'] ?? 0) !== (int) user_id()) {
            return redirect()->to(site_url('sms-templates'))->with('error', 'You cannot delete another user\'s template');
        }

        $this->model->delete($id);
        return redirect()->to(site_url('sms-templates'))->with('message', 'Template deleted');
    }

    private function collectInput(): array
    {
        return [
            'code'          => trim((string) $this->request->getPost('code')),
            'name'          => trim((string) $this->request->getPost('name')),
            'body'          => (string) $this->request->getPost('body'),
            'template_type' => trim((string) $this->request->getPost('template_type')) ?: 'common',
            'scope'         => trim((string) $this->request->getPost('scope')) ?: 'sms',
            'is_active'     => (int) $this->request->getPost('is_active'),
        ];
    }

    /**
     * Build clean meta_json: { placeholders: { lead: ["lead.name", ...] } }
     */
    private function buildMeta(string $text): array
    {
        $re = SmsTemplateRenderer::PLACEHOLDER_REGEX;
        preg_match_all($re, $text, $m);
        $keys = $m[1] ?? [];

        $uniq = [];
        foreach ($keys as $k) {
            $uniq[$k] = true;
        }
        $keys = array_keys($uniq);
        sort($keys);

        $grouped = [];
        foreach ($keys as $k) {
            $root = explode('.', $k)[0];
            $grouped[$root] = $grouped[$root] ?? [];
            $grouped[$root][] = $k;
        }

        return ['placeholders' => $grouped];
    }
	
}
