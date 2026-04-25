<?php

namespace Modules\Heatpump\Leads\Services;

use CodeIgniter\Database\BaseBuilder;

/**
 * Applies role-based lead visibility for the Heatpump module.
 *
 * Same pattern as Solar's LeadVisibilityService but with
 * additional HP-specific roles (post_installer).
 *
 * Expected $ctx keys: user_id, group_name, vendor_id
 */
class HpLeadVisibilityService
{
    public function apply(BaseBuilder $builder, array $ctx): BaseBuilder
    {
        $userId   = (int) ($ctx['user_id'] ?? 0);
        $roleSlug = strtolower($ctx['group_name'] ?? '');
        $vendorId = $ctx['vendor_id'] ?? null;

        switch ($roleSlug) {
            case 'agent':
                $builder->where('l.rep_id', $userId);
                break;

            case 'vendor':
                $builder->where('l.vendor_id', $vendorId);
                break;

            case 'appt_setter':
                if ($vendorId) {
                    $builder->where('l.vendor_id', $vendorId);
                } else {
                    $builder->where('1 = 0', null, false);
                }
                break;

            case 'salesrep':
                $builder->where('l.sales_rep_id', $userId);
                break;

            case 'post_installer':
                $builder->where('l.post_installer_id', $userId);
                break;

            case 'admin':
            case 'account':
            case 'installer':
                // Restricted roles see only sales leads
                $builder->where(['l.feedback' => 'Close', 'l.output' => 1, 'l.reason' => 15]);
                break;

            case 'manager':
            case 'superadmin':
                // Full visibility
                break;

            default:
                $builder->where('1 = 0', null, false);
        }

        return $builder;
    }
}
