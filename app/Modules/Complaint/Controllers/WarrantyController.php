<?php

namespace Modules\Complaint\Controllers;

use App\Controllers\BaseController;
use Modules\Complaint\Models\WarrantyModel;
use Modules\Complaint\Models\TicketModel;
use Modules\Complaint\Services\TicketService;

class WarrantyController extends BaseController
{
    protected WarrantyModel $model;

    public function __construct()
    {
        $this->model = new WarrantyModel();
    }

    /**
     * GET /complaint/warranty/{warrantyId}
     */
    public function index(int $warrantyId)
    {
        $warranty = $this->model->warrantyInfo($warrantyId);
        if (!$warranty) {
            return redirect()->to(site_url('complaint'))->with('error', 'Warranty not found.');
        }

        return view('\Modules\Complaint\Views\warranty\form', array_merge($this->data, [
            'title'         => "Warranty — Ticket #{$warranty['ticket_no']}",
            'warranty'      => $warranty,
            'statuses'      => $this->model->getStatuses(),
            'docCategories' => $this->model->getDocCategories(),
        ]));
    }

    /**
     * POST /complaint/warranty/create — Create warranty from ticket.
     */
    public function create()
    {
        $ctx      = $this->ctx();
        $ticketId = (int)$this->request->getPost('ticket_id');
        $ticket   = (new TicketModel())->find($ticketId);

        if (!$ticket) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Ticket not found.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        // Check if warranty already exists
        $existing = $this->model->where('tid', $ticketId)->first();
        if ($existing) {
            return $this->response->setJSON(['error' => 'No', 'message' => 'Warranty already exists.', 'warranty_id' => $existing['id'], 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $wid = $this->model->createFromTicket($ticketId, (int)$ticket['lead_id'], $ctx['user_id']);

        // Update ticket status to "Warranty Applied"
        $db = db_connect();
        $wStatus = $db->table('tbl_ticket_statuses')->where('name', 'Warranty Applied')->get()->getRowArray();
        if ($wStatus) {
            (new TicketModel())->update($ticketId, ['status_id' => $wStatus['id']]);
            (new TicketService())->logActivity($ticketId, 'warranty_applied', 'status_id', $ticket['status_id'], $wStatus['id'], $ctx['user_id']);
        }

        return $this->response->setJSON([
            'error'            => $wid > 0 ? 'No' : 'Yes',
            'message'          => $wid > 0 ? 'Warranty created.' : 'Failed.',
            'warranty_id'      => $wid,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /complaint/warranty/save — Update warranty fields.
     */
    public function save()
    {
        $id   = (int)$this->request->getPost('warranty_id');
        $data = [
            'warranty_applied_date'      => $this->request->getPost('warranty_applied_date') ?: null,
            'warranty_approved_date'     => $this->request->getPost('warranty_approved_date') ?: null,
            'product_have_issue'         => trim($this->request->getPost('product_have_issue') ?? ''),
            'faulty_product_serial_no'   => trim($this->request->getPost('faulty_product_serial_no') ?? ''),
            'new_product_serial_no'      => trim($this->request->getPost('new_product_serial_no') ?? ''),
            'warranty_claim_ref_no'      => trim($this->request->getPost('warranty_claim_ref_no') ?? ''),
            'replaced_on'                => $this->request->getPost('replaced_on') ?: null,
            'faulty_product_picked_on'   => $this->request->getPost('faulty_product_picked_on') ?: null,
            'replacement_deliver_address' => trim($this->request->getPost('replacement_deliver_address') ?? ''),
            'warranty_status'            => ((int)$this->request->getPost('warranty_status')) ?: null,
        ];

        $ok = $this->model->update($id, $data);

        return $this->response->setJSON([
            'error'            => $ok ? 'No' : 'Yes',
            'message'          => $ok ? 'Warranty updated.' : 'Failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /complaint/warranty/upload-doc
     */
    public function uploadDoc()
    {
        $ctx = $this->ctx();
        $wid = (int)$this->request->getPost('warranty_id');
        $leadId = (int)$this->request->getPost('lead_id');
        $docType = (int)$this->request->getPost('doc_type');
        $file = $this->request->getFile('file');

        if (!$wid || !$file || !$file->isValid()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid file.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        try {
            $s3  = service('s3');
            $key = "uploads/{$leadId}/complaint_warranty/" . time() . '_' . $file->getClientName();
            $uploaded = $s3->upload_file_aws_s3([
                'file'          => $file->getTempName(),
                's3_key'        => $key,
                'upload_folder' => "uploads/{$leadId}/complaint_warranty",
                'contentType'   => $file->getClientMimeType(),
            ]);

            if (($uploaded['error'] ?? 'Yes') === 'No') {
                db_connect()->table('tbl_complaint_warranty_files')->insert([
                    'lead_id'     => $leadId,
                    'wid'         => $wid,
                    'doc_type'    => $docType ?: null,
                    'filename'    => $file->getClientName(),
                    'filetype'    => $file->getClientMimeType(),
                    'fileurl'     => $uploaded['file_url'] ?? $uploaded['url'] ?? '',
                    'filepath'    => $key,
                    'uploaded_by' => $ctx['user_id'],
                    'uploaded_on' => date('Y-m-d H:i:s'),
                ]);
                return $this->response->setJSON(['error' => 'No', 'message' => 'Document uploaded.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Warranty doc upload failed: ' . $e->getMessage());
        }

        return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }

    /**
     * POST /complaint/warranty/delete-doc
     */
    public function deleteDoc()
    {
        $ids = $this->request->getPost('file_ids') ?? [];
        if (empty($ids)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'No files selected.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $db = db_connect();
        $s3 = service('s3');

        foreach ((array)$ids as $fid) {
            $file = $db->table('tbl_complaint_warranty_files')->where('id', (int)$fid)->get()->getRowArray();
            if ($file) {
                try {
                    if (!empty($file['filepath'])) {
                        $s3->delete_file_aws_s3(['s3_key' => $file['filepath']]);
                    }
                } catch (\Throwable $e) {}
                $db->table('tbl_complaint_warranty_files')->where('id', (int)$fid)->update(['status' => 0]);
            }
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Files deleted.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
    }
}
