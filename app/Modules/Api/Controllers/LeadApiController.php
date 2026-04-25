<?php

namespace Modules\Api\Controllers;

use Modules\Leads\Models\LeadModel;

class LeadApiController extends BaseApiController
{
    protected LeadModel $leadModel;

    public function __construct()
    {
        $this->leadModel = new LeadModel();
    }

    /**
     * GET /api/v1/lead-sources
     * Returns active lead sources.
     */
    public function sources(): \CodeIgniter\HTTP\ResponseInterface
    {
        $sources = $this->db->table('tbl_lead_source')
            ->select('id, name AS source')
            ->where('status', 1)
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        if (empty($sources)) {
            return $this->error('No lead sources found.', 404);
        }

        return $this->success($sources, 'List of all lead sources.');
    }

    /**
     * POST /api/v1/leads
     * Create a new lead (full form — mirrors CI3 leadAdd).
     */
    public function create(): \CodeIgniter\HTTP\ResponseInterface
    {
        // --- Validation rules ---
        $rules = [
            'vendor_name'  => 'required|string',
            'agent_name'   => 'required|string',
            'create_date'  => 'required',
            'title'        => 'required|string',
            'first_name'   => 'required|string',
            'last_name'    => 'required|string',
            'address'      => 'required|string',
            'suburb'       => 'required|string',
            'state'        => 'required|string',
            'postcode'     => 'required|string',
            'lead_source'  => 'required|string',
            'remarks'      => 'required|string',
        ];

        // At least one phone number required
        $phoneNo  = trim($this->request->getVar('phone_no') ?? '');
        $mobileNo = trim($this->request->getVar('mobile_no') ?? '');

        if ($phoneNo === '' && $mobileNo === '') {
            $rules['phone_no']  = 'required|numeric|exact_length[10]';
            $rules['mobile_no'] = 'required|numeric|exact_length[10]';
        } else {
            if ($phoneNo !== '') {
                $rules['phone_no'] = 'numeric|exact_length[10]';
            }
            if ($mobileNo !== '') {
                $rules['mobile_no'] = 'numeric|exact_length[10]';
            }
        }

        // Appointment rules
        $leadAppointment = trim($this->request->getVar('lead_appointment') ?? '');
        if ($leadAppointment === 'Appointment') {
            $rules['appointment_date'] = 'required';
            $rules['appointment_time'] = 'required';
        } else {
            $rules['call_back_time'] = 'required';
        }

        if (!$this->validate($rules)) {
            return $this->validationError($this->validator->getErrors());
        }

        // --- Resolve vendor, agent, source ---
        $vendor = $this->db->table('vendor')
            ->select('id')
            ->where(['name' => $this->request->getVar('vendor_name'), 'status' => 1])
            ->get()->getRowArray();

        if (empty($vendor)) {
            return $this->error('Not a valid vendor.', 400);
        }

        $agent = $this->db->table('users_list')
            ->select('id')
            ->where(['alias_name' => $this->request->getVar('agent_name'), 'vendor_id' => $vendor['id']])
            ->get()->getRowArray();

        if (empty($agent)) {
            return $this->error('Not a valid agent.', 400);
        }

        $source = $this->db->table('tbl_lead_source')
            ->select('id')
            ->where(['name' => $this->request->getVar('lead_source'), 'status' => 1])
            ->get()->getRowArray();

        if (empty($source)) {
            return $this->error('Not a valid lead source.', 400);
        }

        // --- Insert lead ---
        $data = [
            'rep_id'           => $agent['id'],
            'vendor_id'        => $vendor['id'],
            'create_date'      => mysql_date($this->request->getVar('create_date')),
            'lead_appointment' => $leadAppointment,
            'lead_cat'         => $this->request->getVar('lead_cat') ?? null,
            'lead_source'      => $source['id'],
            'title'            => $this->request->getVar('title'),
            'first_name'       => $this->request->getVar('first_name'),
            'last_name'        => $this->request->getVar('last_name'),
            'phone_no'         => $phoneNo,
            'mobile_no'        => $mobileNo,
            'address'          => $this->request->getVar('address'),
            'suburb'           => $this->request->getVar('suburb'),
            'state'            => $this->request->getVar('state'),
            'postcode'         => $this->request->getVar('postcode'),
            'electricity_bill' => $this->request->getVar('electricity_bill') ?? null,
            'email'            => $this->request->getVar('email') ?? null,
            'call_back_time'   => ($leadAppointment === 'Lead') ? $this->request->getVar('call_back_time') : null,
            'appointment_date' => ($leadAppointment !== 'Lead') ? mysql_date($this->request->getVar('appointment_date')) : null,
            'interaction_time' => ($leadAppointment !== 'Lead') ? $this->request->getVar('appointment_time') : null,
            'remarks'          => $this->request->getVar('remarks'),
            'company_name'     => $this->request->getVar('company_name') ?? null,
            'qc_status'        => 'QC',
        ];

        $leadId = $this->leadModel->insert($data);

        if (!$leadId) {
            return $this->error('Lead not submitted. Please contact API provider.', 500);
        }

        // Create sale_lead row
        $this->db->table('tbl_sale_lead')->insert(['lead_id' => $leadId]);

        return $this->success(['ref_id' => $leadId], 'Lead submitted successfully.', 201);
    }

    /**
     * POST /api/v1/leads/fb
     * Create a lead from Facebook (lighter validation — mirrors CI3 addFBLead).
     */
    public function createFbLead(): \CodeIgniter\HTTP\ResponseInterface
    {
        $rules = [
            'vendor_name'  => 'required|string',
            'agent_name'   => 'required|string',
            'create_date'  => 'required',
            'first_name'   => 'required|string',
            'postcode'     => 'required|string',
            'lead_source'  => 'required|string',
        ];

        $phoneNo  = trim($this->request->getVar('phone_no') ?? '');
        $mobileNo = trim($this->request->getVar('mobile_no') ?? '');

        if ($phoneNo === '' && $mobileNo === '') {
            $rules['phone_no']  = 'required';
            $rules['mobile_no'] = 'required';
        }

        $email = trim($this->request->getVar('email') ?? '');
        if ($email !== '') {
            $rules['email'] = 'valid_email';
        }

        $leadAppointment = trim($this->request->getVar('lead_appointment') ?? '');
        if ($leadAppointment === 'Appointment') {
            $rules['appointment_date'] = 'required';
            $rules['appointment_time'] = 'required';
        }

        if (!$this->validate($rules)) {
            return $this->validationError($this->validator->getErrors());
        }

        // --- Resolve vendor, agent, source ---
        $vendor = $this->db->table('vendor')
            ->select('id')
            ->where(['name' => $this->request->getVar('vendor_name'), 'status' => 1])
            ->get()->getRowArray();

        if (empty($vendor)) {
            return $this->error('Not a valid vendor.', 400);
        }

        $agent = $this->db->table('users_list')
            ->select('id')
            ->where(['alias_name' => $this->request->getVar('agent_name'), 'vendor_id' => $vendor['id']])
            ->get()->getRowArray();

        if (empty($agent)) {
            return $this->error('Not a valid agent.', 400);
        }

        $source = $this->db->table('tbl_lead_source')
            ->select('id')
            ->where(['name' => $this->request->getVar('lead_source'), 'status' => 1])
            ->get()->getRowArray();

        if (empty($source)) {
            return $this->error('Not a valid lead source.', 400);
        }

        // --- Insert lead ---
        $contactNo = $phoneNo !== '' ? $phoneNo : $mobileNo;
        // Normalize: strip non-digits, keep last 10
        $contactNo = preg_replace('/\D/', '', $contactNo);
        if (strlen($contactNo) > 10) {
            $contactNo = substr($contactNo, -10);
        }

        $data = [
            'rep_id'           => $agent['id'],
            'vendor_id'        => $vendor['id'],
            'create_date'      => mysql_date($this->request->getVar('create_date')),
            'lead_appointment' => $leadAppointment,
            'lead_cat'         => $this->request->getVar('lead_cat') ?? null,
            'lead_source'      => $source['id'],
            'first_name'       => $this->request->getVar('first_name'),
            'last_name'        => $this->request->getVar('last_name') ?? '',
            'mobile_no'        => $contactNo,
            'address'          => $this->request->getVar('address') ?? '',
            'suburb'           => $this->request->getVar('suburb') ?? '',
            'postcode'         => $this->request->getVar('postcode'),
            'state'            => $this->request->getVar('state') ?? '',
            'electricity_bill' => $this->request->getVar('electricity_bill') ?? null,
            'email'            => $email ?: null,
            'call_back_time'   => ($leadAppointment === 'Lead') ? ($this->request->getVar('call_back_time') ?? null) : null,
            'appointment_date' => ($leadAppointment !== 'Lead' && $leadAppointment !== '') ? mysql_date($this->request->getVar('appointment_date')) : null,
            'interaction_time' => ($leadAppointment !== 'Lead' && $leadAppointment !== '') ? ($this->request->getVar('appointment_time') ?? null) : null,
            'remarks'          => $this->request->getVar('remarks') ?? '',
            'qc_status'        => 'QC',
        ];

        $leadId = $this->leadModel->insert($data);

        if (!$leadId) {
            return $this->error('Lead not submitted. Please contact API provider.', 500);
        }

        $this->db->table('tbl_sale_lead')->insert(['lead_id' => $leadId]);

        return $this->success(['ref_id' => $leadId], 'Lead submitted successfully.', 201);
    }
}
