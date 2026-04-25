<?php namespace Modules\Leads\Services;

use CodeIgniter\Database\BaseBuilder;
use Modules\Auth\Services\UserHierarchyService;
use Modules\Master\Models\LeadsView\LeadColumnMasterModel;
use Modules\Master\Models\LeadsView\RoleLeadViewColumnModel;

class LeadListService
{
	
	protected BaseConnection $db;
    protected LeadColumnMasterModel $colModel;
    protected RoleLeadViewColumnModel $roleColModel;

    public function __construct()
    {
        $this->db          = db_connect();
        $this->colModel    = new LeadColumnMasterModel();
        $this->roleColModel = new RoleLeadViewColumnModel();
    }
	
	/**
     * Base query with common joins + role-based visibility.
     */
    public function baseQueryForUser(int $userId, string $roleSlug)
    {
        $builder = $this->db->table('leads l');

        // Common joins – always needed for core columns
        $builder->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left');
        $builder->join('vendors v', 'v.id = l.vendor_id', 'left');
        $builder->join('users u_sales', 'u_sales.id = l.sales_rep_id', 'left');
        $builder->join('users u_rep', 'u_rep.id = l.rep_id', 'left');
        $builder->join('lead_sources ls', 'ls.id = l.lead_source', 'left');

        $builder->where('l.deleted_at IS NULL');

        // Visibility rules – adjust role names to your Shield groups
        switch ($roleSlug) {
            case 'agent':
                // Agent sees only leads created by them
                $builder->where('l.created_by', $userId);
                break;

            case 'vendor':
                // Vendor sees all leads created under their vendor_id
                $vendorId = $this->getUserVendorId($userId);
                if ($vendorId) {
                    $builder->where('l.vendor_id', $vendorId);
                } else {
                    $builder->where('1 = 0');
                }
                break;

            case 'appt_setter':
                // Example: appt setter sees leads submitted by their vendor
                $vendorId = $this->getUserVendorId($userId);
                if ($vendorId) {
                    $builder->where('l.vendor_id', $vendorId);
                } else {
                    $builder->where('1 = 0');
                }
                break;

            case 'sales_rep':
                // Sales rep sees only leads assigned to them
                $builder->where('l.sales_rep_id', $userId);
                break;

            case 'admin':
            case 'manager':
                // Full access
                break;

            default:
                // Unknown role – deny
                $builder->where('1 = 0');
        }

        return $builder;
    }

    protected function getUserVendorId(int $userId): ?int
    {
        $row = $this->db->table('users')
            ->select('vendor_id')
            ->where('id', $userId)
            ->get()->getRow();

        return $row ? (int) $row->vendor_id : null;
    }

    /**
     * Apply list-specific filters: all_leads, sales_leads, followup_leads.
     */
    public function applyListFilters($builder, string $listKey): void
    {
        switch ($listKey) {
            case 'all_leads':
                // no extra filter
                break;

            case 'sales_leads':
                // example: treat sales leads as lead_cat = 'Sales'
                $builder->where('l.lead_cat', 'Sales');
                break;

            case 'followup_leads':
                // example: any lead that has follow-up dates
                $builder->groupStart()
                        ->where('l.callon_date IS NOT NULL')
                        ->orWhere('l.rebook_for_date IS NOT NULL')
                        ->groupEnd();
                break;

            default:
                $builder->where('1 = 0');
        }
    }

    /**
     * Get dynamic column metadata + rows for current user/role/list.
     */
    public function getLeadListForUser(
        int $userId,
        int $roleId,
        string $roleSlug,
        string $listKey,
        int $perPage = 50,
        int $page = 1
    ): array {
        $builder = $this->baseQueryForUser($userId, $roleSlug);
        $this->applyListFilters($builder, $listKey);

        // Load role-view columns
        $roleCols = $this->roleColModel->getColumnsForRoleList($roleId, $listKey);
        if (empty($roleCols)) {
            return [
                'columns' => [],
                'rows'    => [],
                'total'   => 0,
                'perPage' => $perPage,
                'page'    => $page,
            ];
        }

        // Load master columns
        $colMaster = $this->colModel->where('is_active', 1)->findAll();
        $masterIndex = [];
        foreach ($colMaster as $cm) {
            $masterIndex[$cm['column_key']] = $cm;
        }

        $selects      = [];
        $columnsMeta  = [];
        $addedJoins   = [];
        $orderByExpr  = null;
        $orderByDir   = 'asc';

        foreach ($roleCols as $rc) {
            $key = $rc['column_key'];
            if (!isset($masterIndex[$key])) {
                continue;
            }

            $m = $masterIndex[$key];

            // Dynamically add joins required by this column
            $joinTable = trim((string) ($m['join_table'] ?? ''));
            $joinCond  = trim((string) ($m['join_condition'] ?? ''));
            if ($joinTable !== '' && $joinCond !== '') {
                $joinKey = $joinTable;
                if (!isset($addedJoins[$joinKey])) {
                    $joinType = strtolower(trim((string) ($m['join_type'] ?? 'left'))) ?: 'left';
                    $builder->join($joinTable, $joinCond, $joinType);
                    $addedJoins[$joinKey] = true;
                }
            }

            // Visible columns: add to SELECT
            if ((int) $rc['visible'] === 1) {
                $selects[] = $m['select_expression']
                    ? $m['select_expression'] . ' AS `' . $key . '`'
                    : $m['db_expression'] . ' AS `' . $key . '`';
            }

            $columnsMeta[] = [
                'column_key' => $key,
                'label'      => $m['label'],
                'visible'    => (bool) $rc['visible'],
                'sortable'   => (bool) $m['sortable'],
                'searchable' => (bool) $m['searchable'],
            ];

            if (!empty($rc['is_default_sort'])) {
                $orderByExpr = $m['sort_expression'] ?: $m['db_expression'];
                $orderByDir  = $rc['sort_direction'] ?: 'asc';
            }
        }

        // Always include ID
        array_unshift($selects, 'l.id AS id');

        if (empty($selects)) {
            $selects = ['l.id AS id'];
        }

        $builder->select(implode(', ', $selects), false);

        // ORDER BY — prefer sort_expression over db_expression
        if ($orderByExpr) {
            $builder->orderBy($orderByExpr, $orderByDir, false);
        } else {
            $builder->orderBy('l.id', 'DESC');
        }

        // Pagination
        $offset = max(0, ($page - 1) * $perPage);
        $total  = $builder->countAllResults(false);
        $rows   = $builder->limit($perPage, $offset)->get()->getResultArray();

        return [
            'columns' => $columnsMeta,
            'rows'    => $rows,
            'total'   => $total,
            'perPage' => $perPage,
            'page'    => $page,
        ];
    }
	
	
}
