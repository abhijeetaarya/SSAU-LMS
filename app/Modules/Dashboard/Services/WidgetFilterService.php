<?php

namespace Modules\Dashboard\Services;

use CodeIgniter\Database\BaseBuilder;
use Modules\Master\Models\Dashboard\DashboardWidgetFilterModel;

class WidgetFilterService
{
    protected DashboardWidgetFilterModel $model;

    public function __construct()
    {
        $this->model = new DashboardWidgetFilterModel();
    }

    public function getWidgetFilters(int $widgetId): array
    {
        return $this->model->getFiltersByWidget($widgetId);
    }

    public function getGlobalFilters(int $dashboardId): array
    {
        return $this->model->getGlobalFilters($dashboardId);
    }

    /**
     * Apply runtime filter values to a query builder.
     *
     * @param BaseBuilder $builder
     * @param array       $filterDefs  Filter definitions from DB
     * @param array       $values      Submitted filter values keyed by filter_key
     */
    public function applyFilters(BaseBuilder $builder, array $filterDefs, array $values): BaseBuilder
    {
        foreach ($filterDefs as $def) {
            $key    = $def['filter_key'];
            $col    = $def['db_column'] ?? null;
            $val    = $values[$key] ?? ($def['default_value'] ?? null);

            if ($key === 'quotation_status' && !empty($val)) {
                $this->applyQuotationStatus($builder, (string) $val);
                continue;
            }

            if (empty($val) || empty($col)) {
                continue;
            }

            $type = $def['filter_type'] ?? 'select';

            switch ($type) {
                case 'date_range':
                    $this->applyDateRange($builder, $col, $val);
                    break;

                case 'multi_select':
                    if (is_string($val)) {
                        $val = explode(',', $val);
                    }
                    $builder->whereIn($col, array_map('trim', $val));
                    break;

                case 'period':
                    $this->applyPeriod($builder, $col, $val);
                    break;

                default:
                    $builder->where($col, $val);
                    break;
            }
        }

        return $builder;
    }

    protected function applyQuotationStatus(BaseBuilder $builder, string $status): void
    {
        $status = strtolower(trim($status));
        if ($status === '' || $status === 'all') {
            return;
        }

        $validDaysRow = db_connect()->table('tbl_app_config')
            ->select('quote_valid_days')
            ->where('id', 1)
            ->get()->getRowArray();

        $validDays = (int) ($validDaysRow['quote_valid_days'] ?? 14);
        if ($validDays <= 0) {
            $validDays = 14;
        }

        $expiryRef = date('Y-m-d', strtotime("-{$validDays} days"));
        $expWarn   = date('Y-m-d', strtotime('-' . max(0, $validDays - 2) . ' days'));

        switch ($status) {
            case 'sent':
                $builder->where('sl.quotation_status', 'sent');
                break;

            case 'viewed':
                $builder->where('sl.quotation_view_count >', 0);
                break;

            case 'approved':
                $builder->where('sl.quotation_approved', 'Yes');
                break;

            case 'expired':
                $builder->where("sl.quotation_approved != 'Yes'", null, false);
                $builder->where("sl.quotation_sent_on < '{$expiryRef}'", null, false);
                break;

            case 'expiring':
                $builder->where("sl.quotation_approved != 'Yes'", null, false);
                $builder->where("sl.quotation_sent_on >= '{$expiryRef}'", null, false);
                $builder->where("sl.quotation_sent_on < '{$expWarn}'", null, false);
                break;
        }
    }

    protected function applyDateRange(BaseBuilder $builder, string $col, $val): void
    {
        if (is_string($val) && str_contains($val, ' to ')) {
            [$from, $to] = array_map('trim', explode(' to ', $val, 2));
            $builder->where("{$col} >=", $from);
            $builder->where("{$col} <=", $to . ' 23:59:59');
        }
    }

    protected function applyPeriod(BaseBuilder $builder, string $col, string $period): void
    {
        $now = date('Y-m-d');
        switch ($period) {
            case 'today':
                $builder->where("{$col} >=", $now . ' 00:00:00');
                $builder->where("{$col} <=", $now . ' 23:59:59');
                break;
            case 'this_week':
                $start = date('Y-m-d', strtotime('monday this week'));
                $builder->where("{$col} >=", $start . ' 00:00:00');
                $builder->where("{$col} <=", $now . ' 23:59:59');
                break;
            case 'this_month':
                $builder->where("{$col} >=", date('Y-m-01') . ' 00:00:00');
                $builder->where("{$col} <=", $now . ' 23:59:59');
                break;
            case 'last_4_weeks':
                $builder->where("{$col} >=", date('Y-m-d', strtotime('-27 days')) . ' 00:00:00');
                $builder->where("{$col} <=", $now . ' 23:59:59');
                break;
            case 'this_year':
                $builder->where("{$col} >=", date('Y-01-01') . ' 00:00:00');
                $builder->where("{$col} <=", $now . ' 23:59:59');
                break;
        }
    }
}
