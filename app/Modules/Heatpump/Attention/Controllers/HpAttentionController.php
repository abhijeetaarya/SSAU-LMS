<?php

namespace Modules\Heatpump\Attention\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use Hermawan\DataTables\DataTable;

class HpAttentionController extends HpBaseController
{
    /**
     * Attention requests list page.
     */
    public function index()
    {
        return view('Modules\Heatpump\Attention\Views\index', $this->data);
    }

    /**
     * DataTable AJAX.
     */
    public function datatable()
    {
        $builder = $this->hpDb->table('tbl_attention a')
            ->select("a.*,
                CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                l.ref_no, l.phone_no", false)
            ->join('leads l', 'l.id = a.lead_id', 'left');

        $statusFilter = $this->request->getPost('is_active');
        if ($statusFilter !== null && $statusFilter !== '') {
            $builder->where('a.is_active', (int) $statusFilter);
        } else {
            $builder->where('a.is_active', 1); // Default: show active only
        }

        $builder->orderBy('a.created_at', 'DESC');

        // Resolve user names
        $primaryDb = db_connect('default');

        return DataTable::of($builder)
            ->edit('is_active', function ($row) {
                return (int) $row->is_active
                    ? '<span class="badge bg-warning">Active</span>'
                    : '<span class="badge bg-success">Resolved</span>';
            })
            ->edit('requested_by', function ($row) use ($primaryDb) {
                $uid = (int) ($row->requested_by ?? 0);
                if ($uid <= 0) return '-';
                $u = $primaryDb->table('users_list')->select('alias_name')->where('id', $uid)->get()->getRowArray();
                return esc($u['alias_name'] ?? '-');
            })
            ->edit('requested_to', function ($row) use ($primaryDb) {
                $uid = (int) ($row->requested_to ?? 0);
                if ($uid <= 0) return '-';
                $u = $primaryDb->table('users_list')->select('alias_name')->where('id', $uid)->get()->getRowArray();
                return esc($u['alias_name'] ?? '-');
            })
            ->format('created_at', fn($v) => $v ? datetime_display($v) : '')
            ->add('actions', function ($row) {
                $actions = [];
                if ((int) $row->is_active) {
                    $actions[] = ['key' => 'resolve', 'label' => 'Resolve', 'icon' => 'icon-base fas fa-check'];
                }
                $actions[] = ['key' => 'view_lead', 'label' => 'View Lead', 'icon' => 'icon-base fas fa-external-link-alt'];
                return $actions;
            })
            ->add('_id', fn($row) => (int) ($row->id ?? 0))
            ->toJson(true);
    }

    /**
     * Create attention request.
     */
    public function create()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $ctx = $this->ctx();

        $this->hpDb->table('tbl_attention')->insert([
            'lead_id'      => (int) $this->request->getPost('lead_id'),
            'requested_by' => $ctx['user_id'],
            'requested_to' => $this->request->getPost('requested_to') ?: null,
            'title'        => $this->request->getPost('title'),
            'description'  => $this->request->getPost('description'),
            'is_active'    => 1,
        ]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Attention request created.']);
    }

    /**
     * Resolve an attention request.
     */
    public function resolve()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');
        $this->hpDb->table('tbl_attention')->where('id', $id)->update(['is_active' => 0]);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Resolved.']);
    }
}
