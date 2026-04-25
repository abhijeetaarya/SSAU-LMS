<?php

namespace Modules\Heatpump\Users\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Hermawan\DataTables\DataTable;
use Modules\Heatpump\Users\Models\HpInstallerModel;

class HpUsersController extends HpBaseController
{
    protected HpInstallerModel $installerModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->installerModel = new HpInstallerModel();
    }

    /**
     * Users list page.
     */
    public function index()
    {
        $this->data['companies'] = $this->hpDb->table('tbl_3rd_party_company')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        return view('Modules\Heatpump\Users\Views\index', $this->data);
    }

    /**
     * DataTable AJAX.
     */
    public function datatable()
    {
        $builder = $this->hpDb->table('tbl_heatpump_users u')
            ->select('u.*, c.name AS company_name')
            ->join('tbl_3rd_party_company c', 'c.id = u.company_id', 'left');

        $filterType = $this->request->getPost('user_type');
        if (! empty($filterType)) {
            $builder->where('u.user_type', $filterType);
        }

        return DataTable::of($builder)
            ->edit('status', function ($row) {
                return (int) $row->status
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Inactive</span>';
            })
            ->edit('name', function ($row) {
                $html = esc($row->name);
                if (! empty($row->unique_url)) {
                    $url = base_url('hp-job-schedule/' . $row->unique_url);
                    $html .= ' <a href="' . $url . '" target="_blank" class="badge bg-label-info" title="Job Schedule"><i class="fas fa-external-link-alt"></i></a>';
                }
                return $html;
            })
            ->add('actions', function ($row) {
                $actions = [
                    ['key' => 'edit',         'label' => 'Edit',         'icon' => 'icon-base fas fa-edit'],
                    ['key' => 'generate_url', 'label' => 'Generate URL', 'icon' => 'icon-base fas fa-link'],
                    ['key' => 'send_email',   'label' => 'Send Email',   'icon' => 'icon-base fas fa-envelope'],
                    ['key' => 'toggle',       'label' => (int) $row->status ? 'Deactivate' : 'Activate', 'icon' => 'icon-base fas fa-power-off'],
                ];
                return $actions;
            })
            ->add('_id', fn($row) => (int) ($row->id ?? 0))
            ->toJson(true);
    }

    /**
     * Save (create/update) installer.
     */
    public function save()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) ($this->request->getPost('id') ?? 0);

        $rules = [
            'name'       => 'required|max_length[150]',
            'user_type'  => 'required|in_list[plumber,electrician,post_installer]',
            'email'      => 'permit_empty|valid_email|max_length[255]',
            'contact_no' => 'required|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return $this->jsonResponse(['error' => 'Yes', 'errors' => $this->validator->getErrors()], 422);
        }

        $data = [
            'name'       => $this->request->getPost('name'),
            'user_type'  => $this->request->getPost('user_type'),
            'company_id' => $this->request->getPost('company_id') ?: null,
            'email'      => $this->request->getPost('email'),
            'contact_no' => $this->request->getPost('contact_no'),
            'address'    => $this->request->getPost('address'),
        ];

        if ($id > 0) {
            $this->installerModel->update($id, $data);
            $msg = 'User updated.';
        } else {
            $data['status'] = 1;
            $id = $this->installerModel->insert($data);
            $msg = 'User created.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg, 'id' => $id]);
    }

    /**
     * Toggle active/inactive.
     */
    public function toggleStatus()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id      = (int) $this->request->getPost('id');
        $current = $this->installerModel->find($id);
        if (! $current) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Not found'], 404);
        }

        $newStatus = (int) $current['status'] ? 0 : 1;
        $this->installerModel->update($id, ['status' => $newStatus]);

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => $newStatus ? 'Activated.' : 'Deactivated.',
        ]);
    }

    /**
     * Generate unique URL for installer portal.
     */
    public function generateUrl()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id    = (int) $this->request->getPost('id');
        $token = $this->installerModel->generateUniqueUrl($id);
        $url   = base_url('hp-job-schedule/' . $token);

        return $this->jsonResponse(['error' => 'No', 'message' => 'URL generated.', 'url' => $url]);
    }

    /**
     * Send job schedule URL via email.
     */
    public function sendScheduleEmail()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id        = (int) $this->request->getPost('id');
        $installer = $this->installerModel->find($id);

        if (! $installer || empty($installer['email'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No email address'], 422);
        }

        if (empty($installer['unique_url'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Generate URL first'], 422);
        }

        $url     = base_url('hp-job-schedule/' . $installer['unique_url']);
        $subject = 'Your Job Schedule Portal';
        $body    = "Hi " . esc($installer['name']) . ",<br><br>"
                 . "You can access your job schedule portal using the link below:<br><br>"
                 . "<a href='{$url}'>{$url}</a><br><br>"
                 . "Thank you.";

        $sent = send_mail($installer['email'], $subject, $body);

        return $this->jsonResponse([
            'error'   => 'No',
            'message' => $sent ? 'Email sent.' : 'Email queued.',
        ]);
    }

    /**
     * Save 3rd party company.
     */
    public function companySave()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id   = (int) ($this->request->getPost('id') ?? 0);
        $data = [
            'name'       => $this->request->getPost('name'),
            'email'      => $this->request->getPost('email'),
            'contact_no' => $this->request->getPost('contact_no'),
        ];

        if ($id > 0) {
            $this->hpDb->table('tbl_3rd_party_company')->where('id', $id)->update($data);
        } else {
            $data['status'] = 1;
            $this->hpDb->table('tbl_3rd_party_company')->insert($data);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Company saved.']);
    }

    /**
     * List active companies.
     */
    public function companyList()
    {
        $companies = $this->hpDb->table('tbl_3rd_party_company')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON($companies);
    }
}
