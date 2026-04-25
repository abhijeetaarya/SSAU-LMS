<?php

namespace Modules\Master\Controllers\Acl;

use App\Controllers\BaseController;

class AuthAudit extends BaseController
{
    public function index()
    {
        $db      = db_connect();
        $page    = max(1, (int) $this->request->getGet('page'));
        $perPage = 50;
        $offset  = ($page - 1) * $perPage;

        // Filters
        $event      = trim((string) $this->request->getGet('event'));
        $search     = trim((string) $this->request->getGet('search'));
        $dateFrom   = trim((string) $this->request->getGet('date_from'));
        $dateTo     = trim((string) $this->request->getGet('date_to'));

        $builder = $db->table('auth_audit_log a')
            ->select('a.*, u.first_name, u.last_name, u.username')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->orderBy('a.created_at', 'DESC');

        if ($event !== '') {
            $builder->where('a.event', $event);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('a.identifier', $search)
                ->orLike('a.ip_address', $search)
                ->orLike('u.first_name', $search)
                ->orLike('u.last_name', $search)
                ->orLike('u.username', $search)
                ->groupEnd();
        }
        if ($dateFrom !== '') {
            $builder->where('a.created_at >=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $builder->where('a.created_at <=', $dateTo . ' 23:59:59');
        }

        $total = $builder->countAllResults(false);
        $logs  = $builder->limit($perPage, $offset)->get()->getResultArray();

        $this->data['logs']        = $logs;
        $this->data['total']       = $total;
        $this->data['perPage']     = $perPage;
        $this->data['currentPage'] = $page;
        $this->data['lastPage']    = max(1, (int) ceil($total / $perPage));
        $this->data['filters']     = compact('event', 'search', 'dateFrom', 'dateTo');

        return view('Modules\Master\Views\acl\auth_audit\index', $this->data);
    }
}
