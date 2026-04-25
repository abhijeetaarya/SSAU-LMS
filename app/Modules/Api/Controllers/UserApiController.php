<?php

namespace Modules\Api\Controllers;

class UserApiController extends BaseApiController
{
    /**
     * GET /api/v1/vendors
     * Returns active vendors.
     */
    public function vendors(): \CodeIgniter\HTTP\ResponseInterface
    {
        $vendors = $this->db->table('vendor')
            ->select('id, name')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        if (empty($vendors)) {
            return $this->error('No vendors found.', 404);
        }

        return $this->success($vendors, 'List of all vendors.');
    }

    /**
     * GET /api/v1/agents?vendor_id=X
     * Returns agents (sales reps) for a vendor.
     */
    public function agents(): \CodeIgniter\HTTP\ResponseInterface
    {
        $vendorId = (int)$this->request->getGet('vendor_id');

        if ($vendorId <= 0) {
            return $this->error('vendor_id is required.', 400);
        }

        // Verify vendor exists
        $vendor = $this->db->table('vendor')
            ->select('id')
            ->where(['id' => $vendorId, 'status' => 1])
            ->get()->getRowArray();

        if (empty($vendor)) {
            return $this->error('Not a valid vendor.', 400);
        }

        $agents = $this->db->table('users_list')
            ->select('id, alias_name AS name')
            ->where('vendor_id', $vendorId)
            ->where('active', 1)
            ->orderBy('alias_name', 'ASC')
            ->get()->getResultArray();

        if (empty($agents)) {
            return $this->error('No agents found for this vendor.', 404);
        }

        return $this->success($agents, 'List of agents.');
    }
}
