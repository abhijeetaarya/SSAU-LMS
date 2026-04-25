<?php

namespace Modules\Heatpump\Followup\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;

class HpFollowupController extends HpBaseController
{
    /**
     * List follow-ups for a lead (AJAX — returns HTML or JSON).
     */
    public function list(int $leadId)
    {
        $followups = $this->hpDb->table('tbl_follow_up')
            ->where('lead_id', $leadId)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        // Resolve user names from primary DB
        $primaryDb = db_connect('default');
        foreach ($followups as &$f) {
            $uid = (int) ($f['added_by'] ?? 0);
            $f['added_by_name'] = '';
            if ($uid > 0) {
                $u = $primaryDb->table('users_list')->select('alias_name')->where('id', $uid)->get()->getRowArray();
                $f['added_by_name'] = $u['alias_name'] ?? '';
            }
        }

        $outputReasons = $this->hpDb->table('tbl_output_reason')
            ->where('status', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        if ($this->request->isAJAX()) {
            $html = view('Modules\Heatpump\Followup\Views\followup_list', [
                'followups'     => $followups,
                'leadId'        => $leadId,
                'outputReasons' => $outputReasons,
            ]);
            return $this->jsonResponse(['error' => 'No', 'html' => $html, 'count' => count($followups)]);
        }

        return view('Modules\Heatpump\Followup\Views\followup_list', [
            'followups'     => $followups,
            'leadId'        => $leadId,
            'outputReasons' => $outputReasons,
        ]);
    }

    /**
     * Save a follow-up record.
     */
    public function save()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $ctx    = $this->ctx();
        $leadId = (int) $this->request->getPost('lead_id');

        $data = [
            'lead_id'          => $leadId,
            'date'             => $this->request->getPost('date') ?: date('Y-m-d'),
            'time'             => $this->request->getPost('time') ?: null,
            'follow_status'    => $this->request->getPost('follow_status'),
            'met_status'       => $this->request->getPost('met_status'),
            'output'           => (int) ($this->request->getPost('output') ?? 0),
            'reason'           => $this->request->getPost('reason') ?: null,
            'remarks'          => $this->request->getPost('remarks'),
            'added_by'         => $ctx['user_id'],
            'interaction_date' => $this->request->getPost('interaction_date') ?: null,
            'interaction_time' => $this->request->getPost('interaction_time') ?: null,
        ];

        $this->hpDb->table('tbl_follow_up')->insert($data);

        // Update lead feedback based on follow-up output
        $updateLead = [];
        $followStatus = $data['follow_status'] ?? '';
        if ($followStatus === 'Close') {
            $updateLead['feedback'] = 'Close';
            $updateLead['output']   = $data['output'];
            $updateLead['reason']   = $data['reason'];
        }
        if (! empty($data['interaction_date'])) {
            $updateLead['interaction_date'] = $data['interaction_date'];
            $updateLead['interaction_time'] = $data['interaction_time'];
        }
        if (! empty($updateLead)) {
            $this->hpDb->table('leads')->where('id', $leadId)->update($updateLead);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Follow-up saved.']);
    }

    /**
     * Delete a follow-up record.
     */
    public function delete()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');
        $this->hpDb->table('tbl_follow_up')->where('id', $id)->delete();

        return $this->jsonResponse(['error' => 'No', 'message' => 'Deleted.']);
    }
}
