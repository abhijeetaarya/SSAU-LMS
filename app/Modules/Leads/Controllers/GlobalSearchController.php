<?php

namespace Modules\Leads\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use CodeIgniter\Database\BaseConnection;
use Modules\Leads\Services\LeadVisibilityService;

class GlobalSearchController extends BaseController
{
    

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        
    }

    /**
     * AJAX: Quick search leads.
     *
     * POST params:
     *   scope   – "solar" or "global"
     *   field   – "lmsid", "name", "phone", "email", "address", "salesrep", "feedback", "reason"
     *   keyword – search text (min 2 chars)
     */
    public function search()
    {
        $scope   = (string) $this->request->getPost('scope');
        $field   = (string) $this->request->getPost('field');
        $keyword = trim((string) $this->request->getPost('keyword'));

        if (mb_strlen($keyword) < 2) {
            return $this->response->setJSON(['status' => true, 'rows' => [], 'message' => 'Type at least 2 characters']);
        }

        $builder = $this->db->table('leads l')
            ->select("
                l.id,
                l.ref_no,
                CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                l.phone_no,
                l.mobile_no,
                l.email,
                CONCAT_WS(', ', NULLIF(l.address,''), NULLIF(l.suburb,''), NULLIF(l.state,''), NULLIF(l.postcode,'')) AS full_address,
                l.feedback,
                COALESCE(cr.reason, '') AS reason_text,
                COALESCE(sr.alias_name, '') AS salesrep_name,
                l.created_at
            ")
            ->join('tbl_output_reason cr', 'cr.id = l.reason', 'left')
            ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left');

        // Scope filter
        if ($scope === 'solar') {
            $builder->where('l.lead_cat', 'Residential');
        }

        // Field-specific search
        $this->applyFieldSearch($builder, $field, $keyword);

        // Role-based visibility
        $ctx = [
            'user_id'    => (int) user_id(),
            'group_name' => session('group_name') ?? '',
            'vendor_id'  => session('vendor_id') ?? null,
        ];
        (new LeadVisibilityService())->apply($builder, $ctx);

        $rows = $builder
            ->orderBy('l.id', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status' => true,
            'rows'   => $rows,
            'count'  => count($rows),
        ]);
    }

    /**
     * AJAX: Return active output reasons for the dropdown.
     */
    public function reasons()
    {
        $rows = $this->db->table('tbl_output_reason')
            ->select('id, reason')
            ->where('status', 1)
            ->orderBy('reason', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['status' => true, 'reasons' => $rows]);
    }

    protected function applyFieldSearch($builder, string $field, string $keyword): void
    {
        $kw = $this->db->escapeLikeString($keyword);

        switch ($field) {
            case 'lmsid':
                $builder->where('l.id', (int) $keyword);
                break;

            case 'name':
                $builder->groupStart()
                    ->like('l.first_name', $kw, 'both', null, true)
                    ->orLike('l.last_name', $kw, 'both', null, true)
                    ->orWhere("CONCAT_WS(' ', l.first_name, l.last_name) LIKE '%{$kw}%'", null, false)
                    ->groupEnd();
                break;

            case 'phone':
                $digits = preg_replace('/[^0-9]/', '', $keyword);
                if ($digits !== '') {
                    $builder->groupStart()
                        ->like('l.phone_no', $digits)
                        ->orLike('l.mobile_no', $digits)
                        ->groupEnd();
                }
                break;

            case 'email':
                $builder->like('l.email', $kw);
                break;

            case 'address':
                $builder->groupStart()
                    ->like('l.address', $kw)
                    ->orLike('l.suburb', $kw)
                    ->orLike('l.state', $kw)
                    ->orLike('l.postcode', $kw)
                    ->groupEnd();
                break;

            case 'salesrep':
                $builder->like('sr.alias_name', $kw);
                break;

            case 'feedback':
                $builder->like('l.feedback', $kw);
                break;

            case 'reason':
                $builder->like('cr.reason', $kw);
                break;

            default:
                // Fallback: search across name + phone + email
                $builder->groupStart()
                    ->like('l.first_name', $kw)
                    ->orLike('l.last_name', $kw)
                    ->orLike('l.phone_no', $kw)
                    ->orLike('l.mobile_no', $kw)
                    ->orLike('l.email', $kw)
                    ->groupEnd();
                break;
        }
    }
}
