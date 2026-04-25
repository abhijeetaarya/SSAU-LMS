<?php

namespace Modules\Complaint\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Complaint\Models\TicketModel;
use Modules\Complaint\Models\TicketFeedbackModel;
use Modules\Complaint\Models\TicketFileModel;

class CustomerPortalController extends Controller
{
    protected $request;
    protected $data = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->data['appConfig'] = model('\Modules\Master\Models\AppSettingModel')->find(1);
    }

    /**
     * GET /complaint-portal/{encryptedId}
     */
    public function view(string $encryptedId)
    {
        helper('security');
        $ticketId = (int)decrypt_url($encryptedId);

        $ticket = (new TicketModel())->ticketInfo($ticketId);
        if (!$ticket) {
            return $this->response->setStatusCode(404)->setBody('Ticket not found.');
        }

        $feedback = (new TicketFeedbackModel())
            ->where('t_id', $ticketId)
            ->where('is_internal', 0)  // Hide internal notes from customer
            ->orderBy('id', 'ASC')
            ->findAll();

        // Enrich feedback with user names
        $db = db_connect();
        foreach ($feedback as &$f) {
            $f['_name'] = '';
            if (!empty($f['is_customer']) && !empty($f['customer_name'])) {
                $f['_name'] = $f['customer_name'];
            } elseif (!empty($f['added_by'])) {
                $u = $db->table('users_list')->select('alias_name')->where('id', $f['added_by'])->get()->getRowArray();
                $f['_name'] = $u['alias_name'] ?? 'Staff';
            }
        }

        $files = (new TicketFileModel())->forTicket($ticketId);

        // CSAT
        $csat = $db->table('tbl_ticket_csat')->where('ticket_id', $ticketId)->get()->getRowArray();

        return view('\Modules\Complaint\Views\customer\portal', array_merge($this->data, [
            'ticket'      => $ticket,
            'feedback'    => $feedback,
            'files'       => $files,
            'csat'        => $csat,
            'encryptedId' => $encryptedId,
            'isClosed'    => (int)($ticket['is_closed'] ?? 0) === 1,
        ]));
    }

    /**
     * POST /complaint-portal/{enc}/comment
     */
    public function addComment(string $encryptedId)
    {
        helper('security');
        $ticketId = (int)decrypt_url($encryptedId);
        $comment  = trim($this->request->getPost('comment') ?? '');
        $name     = trim($this->request->getPost('name') ?? 'Customer');

        if (!$ticketId || $comment === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Comment is required.']);
        }

        (new TicketFeedbackModel())->insert([
            't_id'          => $ticketId,
            'remarks'       => $comment,
            'is_customer'   => 1,
            'customer_name' => $name,
            'added_on'      => date('Y-m-d H:i:s'),
        ]);

        // Log
        $ticket = (new TicketModel())->find($ticketId);
        if ($ticket) {
            db_connect()->table('tbl_lead_remarks')->insert([
                'lead_id'  => $ticket['lead_id'],
                'added_by' => 0,
                'remarks'  => "Customer commented on complaint #{$ticket['ticket_no']}",
            ]);
        }

        return $this->response->setJSON(['error' => 'No', 'message' => 'Comment submitted.']);
    }

    /**
     * POST /complaint-portal/{enc}/upload
     */
    public function uploadFile(string $encryptedId)
    {
        helper('security');
        $ticketId = (int)decrypt_url($encryptedId);
        $file     = $this->request->getFile('file');

        if (!$ticketId || !$file || !$file->isValid()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid file.']);
        }

        try {
            $s3  = service('s3');
            $key = 'uploads/complaint/' . $ticketId . '/customer_' . time() . '_' . $file->getClientName();
            $uploaded = $s3->upload_file_aws_s3([
                'file'          => $file->getTempName(),
                's3_key'        => $key,
                'upload_folder' => 'uploads/complaint',
                'contentType'   => $file->getClientMimeType(),
            ]);

            if (($uploaded['error'] ?? 'Yes') === 'No') {
                (new TicketFileModel())->insert([
                    'tid'         => $ticketId,
                    'filename'    => $file->getClientName(),
                    'fileurl'     => $uploaded['file_url'] ?? $uploaded['url'] ?? '',
                    'file_size'   => $file->getSize(),
                    'mime_type'   => $file->getClientMimeType(),
                    'uploaded_by' => 0,
                    'uploaded_on' => date('Y-m-d H:i:s'),
                ]);
                return $this->response->setJSON(['error' => 'No', 'message' => 'File uploaded.']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer complaint file upload failed: ' . $e->getMessage());
        }

        return $this->response->setJSON(['error' => 'Yes', 'message' => 'Upload failed.']);
    }

    /**
     * POST /complaint-portal/{enc}/csat
     */
    public function submitCsat(string $encryptedId)
    {
        helper('security');
        $ticketId = (int)decrypt_url($encryptedId);
        $rating   = (int)$this->request->getPost('rating');
        $comment  = trim($this->request->getPost('comment') ?? '');

        if (!$ticketId || $rating < 1 || $rating > 5) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Valid rating (1-5) required.']);
        }

        $db = db_connect();
        $exists = $db->table('tbl_ticket_csat')->where('ticket_id', $ticketId)->get()->getRowArray();

        if ($exists) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Feedback already submitted.']);
        }

        $db->table('tbl_ticket_csat')->insert([
            'ticket_id'    => $ticketId,
            'rating'       => $rating,
            'comment'      => $comment,
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Thank you for your feedback!']);
    }
}
