<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;

class IntegrationController extends BaseController
{
    public function index()
    {
        if (!auth()->user()->inGroup('superadmin', 'manager')) {
            return redirect()->to(site_url())->with('error', 'Access denied.');
        }

        $accounts = db_connect()->table('integration_accounts')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $this->data['title']    = 'Integration Management';
        $this->data['accounts'] = $accounts;

        return view('Modules\Master\Views\integration', $this->data);
    }

    public function save()
    {
        if (!auth()->user()->inGroup('superadmin', 'manager')) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Access denied.']);
        }

        $id          = (int) $this->request->getPost('id');
        $provider    = trim($this->request->getPost('provider') ?? '');
        $accountKey  = trim($this->request->getPost('account_key') ?? '');
        $accountName = trim($this->request->getPost('account_name') ?? '');
        $btnColor    = trim($this->request->getPost('btn_color') ?? 'primary');
        $btnIcon     = trim($this->request->getPost('btn_icon') ?? 'fa-solar-panel');
        $isActive    = (int) $this->request->getPost('is_active');

        if (!$provider || !$accountKey || !$accountName) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Provider, key, and name are required.']);
        }

        // Build config JSON based on provider
        $config = [];
        if ($provider === 'bridgeselect') {
            $config = [
                'key'        => trim($this->request->getPost('bs_key') ?? ''),
                'salt'       => trim($this->request->getPost('bs_salt') ?? ''),
                'base_url'   => trim($this->request->getPost('bs_base_url') ?? ''),
                'user_agent' => 'Bridge Select',
                'timeout'    => (int) ($this->request->getPost('bs_timeout') ?? 30),
                'job_url'    => trim($this->request->getPost('bs_job_url') ?? ''),
            ];
        } elseif ($provider === 'greendeal') {
            $config = [
                'client_id'     => trim($this->request->getPost('gd_client_id') ?? ''),
                'client_secret' => trim($this->request->getPost('gd_client_secret') ?? ''),
                'base_url'      => trim($this->request->getPost('gd_base_url') ?? 'https://www.greendeal.com.au/rapi/v1/'),
                'job_url'       => trim($this->request->getPost('gd_job_url') ?? 'https://www.greendeal.com.au/pvds/'),
            ];
        } elseif ($provider === 'pylon') {
            $config = [
                'api_key'  => trim($this->request->getPost('py_api_key') ?? ''),
                'base_url' => trim($this->request->getPost('py_base_url') ?? 'https://api.pylon.com.au/v1/'),
                'job_url'  => trim($this->request->getPost('py_job_url') ?? 'https://app.pylon.com.au/jobs/'),
            ];
        }

        $data = [
            'provider'     => $provider,
            'account_key'  => $accountKey,
            'account_name' => $accountName,
            'is_active'    => $isActive,
            'config_json'  => json_encode($config, JSON_UNESCAPED_SLASHES),
            'btn_color'    => $btnColor,
            'btn_icon'     => $btnIcon,
            'updated_at'   => date('Y-m-d H:i:s'),
        ];

        $db = db_connect();
        if ($id > 0) {
            $db->table('integration_accounts')->where('id', $id)->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('integration_accounts')->insert($data);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Account saved.']);
    }

    public function toggle()
    {
        if (!auth()->user()->inGroup('superadmin', 'manager')) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Access denied.']);
        }

        $id = (int) $this->request->getPost('id');
        $db = db_connect();
        $row = $db->table('integration_accounts')->where('id', $id)->get()->getRowArray();

        if (!$row) return $this->response->setJSON(['error' => 'Yes', 'message' => 'Not found.']);

        $newStatus = ($row['is_active'] == 1) ? 0 : 1;
        $db->table('integration_accounts')->where('id', $id)->update(['is_active' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->response->setJSON(['error' => 'No', 'message' => ($newStatus ? 'Activated' : 'Deactivated') . '.']);
    }

    public function delete()
    {
        if (!auth()->user()->inGroup('superadmin', 'manager')) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Access denied.']);
        }

        $id = (int) $this->request->getPost('id');
        db_connect()->table('integration_accounts')->where('id', $id)->delete();

        return $this->response->setJSON(['error' => 'No', 'message' => 'Account deleted.']);
    }
}
