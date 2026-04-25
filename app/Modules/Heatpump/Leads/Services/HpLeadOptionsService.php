<?php

namespace Modules\Heatpump\Leads\Services;

/**
 * Provides dropdown options for HP lead forms and filters.
 * Queries the heatpump DB for HP-specific lookups,
 * and the primary DB for shared data (users, vendors).
 */
class HpLeadOptionsService
{
    protected $hpDb;
    protected $primaryDb;

    public function __construct()
    {
        $this->hpDb      = db_connect('heatpump');
        $this->primaryDb = db_connect('default');
    }

    /**
     * Case statuses from HP database.
     */
    public function caseStatuses(): array
    {
        return $this->hpDb->table('tbl_case_status')
            ->where('status', 1)
            ->orderBy('order_no', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Current statuses from HP database.
     */
    public function currentStatuses(): array
    {
        return $this->hpDb->table('tbl_current_status')
            ->where('status', 1)
            ->orderBy('current_status', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Lead sources from HP database.
     */
    public function leadSources(): array
    {
        return $this->hpDb->table('tbl_lead_source')
            ->where('status', 1)
            ->orderBy('source', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Business types from HP database.
     */
    public function businessTypes(): array
    {
        return $this->hpDb->table('tbl_business_type')
            ->where('status', 1)
            ->orderBy('business_type', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Output reasons from HP database.
     */
    public function outputReasons(): array
    {
        return $this->hpDb->table('tbl_output_reason')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * HP Users (plumbers, electricians, post-installers) from HP database.
     */
    public function hpUsers(?string $userType = null): array
    {
        $builder = $this->hpDb->table('tbl_heatpump_users')
            ->where('status', 1);

        if ($userType !== null) {
            $builder->where('user_type', $userType);
        }

        return $builder->orderBy('name', 'ASC')->get()->getResultArray();
    }

    public function plumbers(): array
    {
        return $this->hpUsers('plumber');
    }

    public function electricians(): array
    {
        return $this->hpUsers('electrician');
    }

    public function postInstallers(): array
    {
        return $this->hpUsers('post_installer');
    }

    /**
     * Vendors from PRIMARY database (shared with Solar).
     */
    public function vendors(array $ctx): array
    {
        $builder = $this->primaryDb->table('vendor')
            ->select('id, name')
            ->where('status', 1);

        if (! empty($ctx['vendor_id'])) {
            $builder->where('id', (int) $ctx['vendor_id']);
        }

        return $builder->orderBy('name', 'ASC')->get()->getResultArray();
    }

    /**
     * Agents / sales reps from PRIMARY database (shared with Solar).
     */
    public function agents(array $ctx, ?int $vendorId = null): array
    {
        $builder = $this->primaryDb->table('users_list')
            ->select('id, alias_name as name');

        $role = $ctx['group_name'] ?? '';

        if (in_array($role, ['vendor', 'quality'], true) && ! empty($ctx['vendor_id'])) {
            $builder->where('vendor_id', (int) $ctx['vendor_id']);
        } elseif ($vendorId) {
            $builder->where('vendor_id', (int) $vendorId);
        }

        return $builder->orderBy('alias_name', 'ASC')->get()->getResultArray();
    }

    /**
     * Sales reps from PRIMARY database.
     */
    public function salesReps(array $ctx): array
    {
        $builder = $this->primaryDb->table('users_list')
            ->select('id, alias_name as name')
            ->where('group_name', 'salesrep');

        if (! empty($ctx['vendor_id'])) {
            $builder->where('vendor_id', (int) $ctx['vendor_id']);
        }

        return $builder->orderBy('alias_name', 'ASC')->get()->getResultArray();
    }

    /**
     * Lead sub-sources from PRIMARY database (shared with Solar), filtered by lead source.
     */
    public function leadSubSources(int $leadSourceId): array
    {
        return $this->primaryDb->table('tbl_lead_sub_source')
            ->where('lead_source_id', $leadSourceId)
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Lead types (Residential / Commercial).
     */
    public function leadTypes(): array
    {
        return [
            ['name' => 'Residential'],
            ['name' => 'Commercial'],
        ];
    }

    /**
     * Titles for customer name.
     */
    public function titles(): array
    {
        return [
            ['name' => 'Mr'],
            ['name' => 'Mrs'],
            ['name' => 'Ms'],
            ['name' => 'Fr'],
            ['name' => 'Dr'],
        ];
    }

    /**
     * States list (Australian states).
     */
    public function states(): array
    {
        return [
            ['id' => 'VIC', 'name' => 'VIC'],
            ['id' => 'NSW', 'name' => 'NSW'],
            ['id' => 'QLD', 'name' => 'QLD'],
            ['id' => 'SA',  'name' => 'SA'],
            ['id' => 'WA',  'name' => 'WA'],
            ['id' => 'TAS', 'name' => 'TAS'],
            ['id' => 'NT',  'name' => 'NT'],
            ['id' => 'ACT', 'name' => 'ACT'],
        ];
    }
}
