<?php

namespace Modules\Leads\Services;

use CodeIgniter\Database\BaseBuilder;

/**
 * LeadVisibilityService
 *
 * Central place to apply role-based lead visibility.
 *
 * Expected $ctx keys:
 * - user_id    int
 * - group_name string (role slug: agent, vendor, admin, etc.)
 * - vendor_id  int|null
 */
class LeadVisibilityService
{
    /**
     * Apply role-based visibility conditions to the leads query.
     *
     * @param BaseBuilder $builder Query builder with alias "l" for leads
     * @param array       $ctx     Context (user_id, group_name, vendor_id, etc.)
     *
     * @return BaseBuilder
     */
    public function apply(BaseBuilder $builder, array $ctx): BaseBuilder
    {
        $userId   = (int)($ctx['user_id'] ?? 0);
        $roleSlug = strtolower($ctx['group_name'] ?? '');
        $vendorId = $ctx['vendor_id'] ?? 0;

        switch ($roleSlug) {
            case 'agent':
                // Agents see only leads they created
                $builder->where('l.rep_id', $userId);
                break;
            case 'vendor':
				
				// Vendors see only leads created under vendor
				if ($vendorId) {
				    $builder->where('l.vendor_id', $vendorId);
				} else {
				    $builder->where('1 = 0', null, false);
				}
				break;
            case 'appt_setter':
                // Vendor and Appt Setter see only leads of their vendor
                if ($vendorId) {
                    $builder->where('l.vendor_id', $vendorId);
                } else {
                    // No vendor context = block all
                    $builder->where('1 = 0', null, false);
                }
                break;

            case 'salesrep':
                // Sales reps see only leads assigned to them
                $builder->where('l.sales_rep_id', $userId);
                break;

            case 'admin':
            case 'account':
            case 'installer':
				$builder->where(['l.feedback' => 'Close', 'l.output' => 1, 'l.reason' => 15]);
                break;
			
            case 'manager':
            case 'superadmin':
                // full visibility: no extra where
                break;

            default:
                // Unknown role: safest is deny all
                $builder->where('1 = 0', null, false);
        }

        return $builder;
    }
}