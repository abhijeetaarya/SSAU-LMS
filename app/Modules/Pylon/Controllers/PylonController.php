<?php

namespace Modules\Pylon\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Pylon\Models\PylonProjectModel;
use Modules\Pylon\Models\PylonSolarDesignModel;
use Modules\Pylon\Services\PylonLeadSyncService;
use Hermawan\DataTables\DataTable;

class PylonController extends BaseController
{
    protected PylonProjectModel $projectModel;
    protected PylonSolarDesignModel $designModel;
    protected PylonLeadSyncService $syncService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->projectModel = new PylonProjectModel($this->db);
        $this->designModel  = new PylonSolarDesignModel($this->db);
        $this->syncService  = new PylonLeadSyncService($this->db);
    }

    public function index()
    {
        return view('\Modules\Pylon\Views\index', array_merge($this->data, [
            'page_title'     => 'Pylon Projects',
            'page_sub_title' => 'List of all Pylon Projects',
        ]));
    }

    public function list()
    {
        $builder = $this->db->table('pylon_projects pp')
            ->select("
                pp.id,
                pp.pylon_project_id,
                pp.project_name,
                pp.project_status,
                pp.customer_name,
                pp.customer_email,
                pp.customer_mobile,
                pp.push_direction,
                pp.synced_at,
                pp.lead_id,
                l.id as lead_id_ref,
                l.ref_no,
                CONCAT_WS(' ', l.first_name, l.last_name) as lead_name
            ", false)
            ->join('leads l', 'l.id = pp.lead_id', 'left');

        // Extra filter: push_direction
        $direction = trim((string) ($this->request->getPost('direction') ?? ''));
        if ($direction !== '') {
            $builder->where('pp.push_direction', $direction);
        }

        return DataTable::of($builder)
            ->filter(function ($builder, $request) {
                $request = is_object($request) ? (array) $request : $request;
                $searchArr = is_object($request['search'] ?? null) ? (array) $request['search'] : ($request['search'] ?? []);
                $search = $searchArr['value'] ?? '';
                if (trim($search) !== '') {
                    $builder->groupStart()
                        ->like('pp.pylon_project_id', $search)
                        ->orLike('pp.project_name', $search)
                        ->orLike('pp.customer_name', $search)
                        ->orLike('pp.customer_email', $search)
                        ->orLike('pp.customer_mobile', $search)
                        ->orLike('l.ref_no', $search)
                        ->orLike('l.first_name', $search)
                        ->orLike('l.last_name', $search)
                    ->groupEnd();
                }
            })
            ->edit('pylon_project_id', function ($row) {
                $id = esc($row->pylon_project_id ?? '');
                return $id ? '<span class="fw-semibold">' . $id . '</span>' : '<span class="text-muted">—</span>';
            })
            ->edit('project_status', function ($row) {
                $status = esc($row->project_status ?? '');
                if ($status === '') return '<span class="text-muted">—</span>';
                return '<span class="badge bg-label-primary">' . $status . '</span>';
            })
            ->edit('push_direction', function ($row) {
                $dir = $row->push_direction ?? '';
                if ($dir === 'push') return '<span class="badge bg-label-info">Push</span>';
                if ($dir === 'pull') return '<span class="badge bg-label-warning">Pull</span>';
                return '<span class="text-muted">—</span>';
            })
            ->edit('lead_id_ref', function ($row) {
                $leadId  = $row->lead_id_ref ?? '';
                $refNo   = esc($row->ref_no ?? '');
                $name    = esc($row->lead_name ?? '');
                if (!$leadId) return '<span class="text-muted">Not linked</span>';
                $url = site_url('salesform/' . $leadId);
                return '<a href="' . $url . '" class="fw-semibold">' . ($refNo ?: '#' . $leadId) . '</a>'
                    . ($name ? '<br><small class="text-muted">' . $name . '</small>' : '');
            })
            ->edit('synced_at', function ($row) {
                $dt = $row->synced_at ?? '';
                return $dt ? '<small>' . esc($dt) . '</small>' : '<span class="text-muted">—</span>';
            })
            ->add('actions', function ($row) {
                $pid = esc($row->pylon_project_id ?? '');
                $html = '<div class="d-flex gap-1">';
                if ($pid) {
                    $html .= '<a href="' . site_url('pylon/view/' . urlencode($pid)) . '" class="btn btn-sm btn-outline-info"><i class="fas fa-eye"></i></a>';
                    $html .= '<button type="button" class="btn btn-sm btn-outline-primary btn-resync" data-id="' . $pid . '"><i class="fas fa-sync-alt"></i></button>';
                }
                return $html . '</div>';
            })
            ->toJson(true);
    }

    public function view($projectId = null)
    {
        if (!$projectId) {
            return redirect()->to(site_url('pylon'))->with('error', 'Project ID missing.');
        }

        $project = $this->projectModel->getFullRow($projectId);

        if (!$project) {
            return redirect()->to(site_url('pylon'))->with('error', 'Project not found.');
        }

        $designs = $this->designModel->getByProjectId($projectId);

        return view('Modules\Pylon\Views\view', array_merge($this->data, [
            'page_title'     => 'Pylon Project view',
            'page_sub_title' => '',
            'project'        => $project,
            'designs'        => $designs,
        ]));
    }

    public function syncProject()
    {
        $projectId = trim((string) $this->request->getPost('project_id'));

        if ($projectId === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => false,
                'message' => 'Project ID is required.',
            ]);
        }

        return $this->syncNow($projectId);
    }

    public function syncProjectById($projectId = null)
    {
        if (!$projectId) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => false,
                'message' => 'Project ID is required.',
            ]);
        }

        return $this->syncNow($projectId);
    }

    protected function syncNow(string $projectId)
    {
        $userId = function_exists('auth') && auth()->user() ? auth()->id() : null;

        $result = $this->syncService->syncProjectToLead($projectId, [
            'vendor_id'          => 0,
            'rep_id'             => $userId ?? 0,
            'lead_source'        => 0,
            'lead_sub_source'    => null,
            'lead_cat'           => 'Solar',
            'output'             => 'Open',
            'reason'             => 0,
            'feedback'           => 'Open',
            'created_by'         => $userId,
            'original_lead_type' => 'Pylon',
        ]);

        $statusCode = !empty($result['status']) ? 200 : 500;

        return $this->response->setStatusCode($statusCode)->setJSON($result);
    }

    public function syncAll()
    {
        ini_set('max_execution_time', 0);

        $userId = function_exists('auth') && auth()->user() ? auth()->id() : null;

        $startPage = (int) ($this->request->getPost('start_page') ?? 1);
        $pageSize  = (int) ($this->request->getPost('page_size') ?? 25);
        $maxPages  = (int) ($this->request->getPost('max_pages') ?? 20);

        if ($startPage < 1) $startPage = 1;
        if ($pageSize < 1)  $pageSize  = 25;
        if ($maxPages < 1)  $maxPages  = 100;

        $result = $this->syncService->syncAllProjectsToDatabase($startPage, $pageSize, $maxPages, [
            'vendor_id'          => 1,
            'rep_id'             => $userId ?? 0,
            'lead_source'        => 1,
            'lead_sub_source'    => null,
            'lead_cat'           => 'Commercial',
            'output'             => 0,
            'reason'             => 0,
            'feedback'           => 'Open',
            'created_by'         => $userId,
            'original_lead_type' => 'Pylon',
        ]);

        return $this->response->setJSON($result);
    }

    public function importPage()
    {
        return view('Modules\Pylon\Views\import_page', array_merge($this->data, [
            'page_title'     => 'Import All Pylon Projects',
            'page_sub_title' => '&nbsp;',
        ]));
    }
}
