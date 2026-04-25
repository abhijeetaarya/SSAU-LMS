<?php

namespace Modules\Followup\Controllers;

use App\Controllers\BaseController;

class CloserReviewController extends BaseController
{
    protected array $allowedRoles = ['superadmin', 'manager'];
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * GET /closer-review — List all pending final closers.
     */
    public function index()
    {
        $ctx = $this->ctx();
        if (!in_array($ctx['group_name'], $this->allowedRoles, true)) {
            return redirect()->to(site_url('dashboard'))->with('error', 'Access denied.');
        }

        $pending = $this->db->query("
            SELECT cn.id, cn.lead_id, cn.closed_by, cn.closer_date, cn.followup_id, cn.final_close,
                   l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email,
                   l.address, l.suburb, l.state, l.postcode,
                   l.lead_appointment, l.interaction_date, l.sales_rep_id, l.feedback,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                   sr.alias_name AS sales_rep,
                   cb.alias_name AS closed_by_name,
                   v.name,
                   f.output, f.reason, f.remarks AS follow_remarks, f.met_status,
                   (SELECT COUNT(*) FROM tbl_follow_up WHERE lead_id = cn.lead_id) AS followup_count
            FROM tbl_closer_notification cn
            JOIN leads l ON l.id = cn.lead_id
            LEFT JOIN users_list sr ON sr.id = l.sales_rep_id
            LEFT JOIN users_list cb ON cb.id = cn.closed_by
            LEFT JOIN tbl_follow_up f ON f.id = cn.followup_id
            LEFT JOIN vendor v ON v.id = l.vendor_id
            WHERE cn.final_close = 1
            ORDER BY cn.closer_date DESC
        ")->getResultArray();

        // Get outputs and reasons for the action form
        $outputs = $this->db->query("SELECT DISTINCT output AS id, CASE output WHEN 1 THEN 'Interested' WHEN 2 THEN 'Not Interested' ELSE CONCAT('Output ',output) END AS name FROM tbl_output_reason WHERE status=1 ORDER BY output")->getResultArray();
        $reasons = $this->db->table('tbl_output_reason')->where('status', 1)->orderBy('output,id')->get()->getResultArray();
        $salesReps = $this->db->table('users_list')->select('id, alias_name')->where('active', 1)->orderBy('alias_name')->get()->getResultArray();

        return view('\Modules\Followup\Views\closer_review', array_merge($this->data, [
            'title'    => 'Final Closer Review',
            'pending'  => $pending,
            'outputs'  => $outputs,
            'reasons'  => $reasons,
            'salesReps' => $salesReps,
            'userId'   => $ctx['user_id'],
        ]));
    }

    /**
     * POST /closer-review/action — Process final closer action.
     */
    public function action()
    {
        $ctx = $this->ctx();
        if (!in_array($ctx['group_name'], $this->allowedRoles, true)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Access denied.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $cnId    = (int)$this->request->getPost('cn_id');
        $leadId  = (int)$this->request->getPost('lead_id');
        $action  = $this->request->getPost('action'); // Close, Close_Reassign, Reopen, Reassign
        $output  = (int)$this->request->getPost('output');
        $reason  = (int)$this->request->getPost('reason');
        $repId   = (int)$this->request->getPost('sales_rep_id');
        $remarks = trim($this->request->getPost('remarks') ?? '');

        if (!$cnId || !$leadId || !$action) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Missing required data.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        // Validate per action
        if (in_array($action, ['Close', 'Close_Reassign'], true) && (!$output || !$reason)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Output and Reason are required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }
        if (in_array($action, ['Close_Reassign', 'Reassign'], true) && !$repId) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Sales rep is required for reassignment.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $this->db->transStart();

        // Build followup record
        $follow = [
            'lead_id'       => $leadId,
            'date'          => date('Y-m-d'),
            'time'          => date('H:i:s'),
            'role_id'       => $ctx['user_group_id'],
            'caller_id'     => $ctx['user_id'],
        ];

        $leadUpdate = [];

        switch ($action) {
            case 'Close':
                $follow['follow_status'] = 'Close';
                $follow['output']        = $output;
                $follow['reason']        = $reason;
                $follow['remarks']       = $remarks ?: 'Final closer by manager';
                $leadUpdate['feedback']  = 'Close';
                $leadUpdate['output']    = $output;
                $leadUpdate['reason']    = $reason;
                break;

            case 'Close_Reassign':
                $follow['follow_status'] = 'Open';
                $follow['output']        = $output;
                $follow['reason']        = $reason;
                $follow['remarks']       = $remarks ?: 'Closed and reassigned by manager';
                $leadUpdate['feedback']      = 'Open';
                $leadUpdate['output']        = $output;
                $leadUpdate['reason']        = $reason;
                $leadUpdate['sales_rep_id']  = $repId;
                break;

            case 'Reopen':
                $follow['follow_status'] = 'Open';
                $follow['remarks']       = $remarks ?: 'Lead reopened and reassigned by manager';
                $leadUpdate['feedback']  = 'Open';
                break;

            case 'Reassign':
                $follow['follow_status'] = 'Open';
                $follow['remarks']       = $remarks ?: 'Lead reassigned by manager';
                $leadUpdate['feedback']      = 'Open';
                $leadUpdate['sales_rep_id']  = $repId;
                break;

            default:
                return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid action.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        // Insert followup
        $this->db->table('tbl_follow_up')->insert($follow);

        // Update lead
        if (!empty($leadUpdate)) {
            $this->db->table('leads')->where('id', $leadId)->update($leadUpdate);
        }

        // Reset final_close flag
        $this->db->table('tbl_closer_notification')->where('id', $cnId)->update(['final_close' => 0]);

        // Activity log
        $this->db->table('tbl_lead_remarks')->insert([
            'lead_id'  => $leadId,
            'added_by' => $ctx['user_id'],
            'remarks'  => "Final closer: {$action}" . ($remarks ? " — {$remarks}" : ''),
        ]);

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Database error.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        return $this->response->setJSON([
            'error'            => 'No',
            'message'          => "Lead #{$leadId} — {$action} completed.",
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }
}
