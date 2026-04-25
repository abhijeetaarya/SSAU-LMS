<?php

namespace Modules\Master\Models\Dashboard;

use App\Models\BaseModel;

class DashboardWidgetModel extends BaseModel
{
    protected $table         = 'dashboard_widgets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'dashboard_id', 'title', 'slug', 'widget_type', 'chart_type',
        'width', 'min_height', 'sort_order', 'refresh_interval', 'cache_ttl',
        'icon', 'color', 'click_url',
        'data_source', 'config_json',
        'is_active', 'created_by', 'updated_by',
    ];

    protected $validationRules = [
        'dashboard_id' => 'required|integer',
        'title'        => 'required|max_length[255]',
        'widget_type'  => 'required|in_list[summary_card,table,chart,sales_matrix,preapproval_expiry,stc_expiry,rebate_expiry,pending_upload,vendor_lead_action_hub,sales_pipeline_card,stale_leads_alert,my_wins_month,my_day_action_queue]',
    ];

    public function getWidgetsByDashboard(int $dashboardId, bool $activeOnly = true): array
    {
        $builder = $this->where('dashboard_id', $dashboardId);
        if ($activeOnly) {
            $builder->where('is_active', 1);
        }
        return $builder->orderBy('sort_order', 'ASC')->findAll();
    }
}
