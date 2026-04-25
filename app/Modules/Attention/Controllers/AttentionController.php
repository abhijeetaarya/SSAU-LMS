<?php

namespace Modules\Attention\Controllers;

use App\Controllers\BaseController;
use Modules\Attention\Models\AttentionModel;
use Modules\Attention\Models\AttentionReplyModel;
use Modules\Attention\Services\AttentionService;

class AttentionController extends BaseController
{
    protected AttentionModel $model;
    protected AttentionReplyModel $replyModel;
    protected AttentionService $service;

    protected array $officeRoles = ['superadmin', 'manager', 'admin', 'account', 'installer'];

    public function __construct()
    {
        $this->model      = new AttentionModel();
        $this->replyModel = new AttentionReplyModel();
        $this->service    = new AttentionService();
    }

    /**
     * GET /attention — Standalone list page (sidebar link).
     */
    public function index()
    {
        $ctx    = $this->ctx();
        $filter = $this->request->getGet('filter') ?? 'open';
        $isSalesRep = ($ctx['group_name'] === 'salesrep');

        $attentions = $this->model->activeList(
            $isSalesRep ? $ctx['user_id'] : null,
            $ctx['user_id'],
            $filter
        );

        return view('\Modules\Attention\Views\index', array_merge($this->data, [
            'title'      => 'Attention Requests',
            'attentions' => $attentions,
            'filter'     => $filter,
            'isOffice'   => in_array($ctx['group_name'], $this->officeRoles, true),
            'userId'     => $ctx['user_id'],
        ]));
    }

    /**
     * GET /attention/{leadId} — Detail page for a lead.
     */
    public function detail(int $leadId)
    {
        $ctx  = $this->ctx();
        $db   = db_connect();
        $lead = $db->query("
            SELECT l.id, l.ref_no, l.first_name, l.last_name, l.email, l.phone_no, l.mobile_no,
                   l.address, l.suburb, l.state, l.postcode, l.sales_rep_id,
                   u.alias_name AS sales_rep, sl.sale_date
            FROM leads l
            LEFT JOIN users_list u ON u.id = l.sales_rep_id
            LEFT JOIN tbl_sale_lead sl ON sl.lead_id = l.id
            WHERE l.id = ?
        ", [$leadId])->getRowArray();

        if (!$lead) {
            return redirect()->to(site_url('attention'))->with('error', 'Lead not found.');
        }

        $attentions = $this->model->forLead($leadId);

        // Load replies for each attention
        foreach ($attentions as &$a) {
            $a['replies'] = $this->replyModel->forAttention((int)$a['id']);
            // Mark as read
            $this->service->markRead((int)$a['id'], $ctx['user_id']);
        }

        return view('\Modules\Attention\Views\detail', array_merge($this->data, [
            'title'      => 'Attention — ' . trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? '')),
            'lead_id'    => $leadId,
            'lead'       => $lead,
            'attentions' => $attentions,
            'isOffice'   => in_array($ctx['group_name'], $this->officeRoles, true),
            'userId'     => $ctx['user_id'],
        ]));
    }

    /**
     * POST /attention/create — Create new attention (office only).
     */
    public function create()
    {
        $ctx = $this->ctx();
        if (!in_array($ctx['group_name'], $this->officeRoles, true)) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Access denied.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $leadId = (int)$this->request->getPost('lead_id');
        $title  = trim($this->request->getPost('title') ?? '');
        $desc   = trim($this->request->getPost('description') ?? '');

        if (!$leadId || $title === '' || $desc === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Lead ID, Subject and Description are required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $id = $this->service->create([
            'lead_id'      => $leadId,
            'title'        => $title,
            'description'  => $desc,
            'added_by'     => $ctx['user_id'],
            'added_on'     => date('Y-m-d H:i:s'),
            'added_by_role' => $ctx['user_group_id'],
        ]);

        return $this->response->setJSON([
            'error'            => $id > 0 ? 'No' : 'Yes',
            'message'          => $id > 0 ? 'Attention created and notification sent.' : 'Failed to create.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /attention/reply — Add reply with optional attachment.
     */
    public function reply()
    {
        $ctx         = $this->ctx();
        $attentionId = (int)$this->request->getPost('attention_id');
        $replyText   = trim($this->request->getPost('reply') ?? '');

        if (!$attentionId || $replyText === '') {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Reply text is required.', 'csrf_token_name' => csrf_token(), 'csrf_token_value' => csrf_hash()]);
        }

        $data = [
            'a_id'     => $attentionId,
            'reply'    => $replyText,
            'reply_by' => $ctx['user_id'],
            'reply_on' => date('Y-m-d H:i:s'),
        ];

        // Handle file attachment
        $file = $this->request->getFile('attachment');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            try {
                $s3  = service('s3');
                $key = 'uploads/attention/' . $attentionId . '/' . time() . '_' . $file->getClientName();
                $uploaded = $s3->upload_file_aws_s3([
                    'file'          => $file->getTempName(),
                    's3_key'        => $key,
                    'upload_folder' => 'uploads/attention',
                    'contentType'   => $file->getClientMimeType(),
                ]);
                if (($uploaded['error'] ?? 'Yes') === 'No') {
                    $data['attachment_url']  = $uploaded['file_url'] ?? $uploaded['url'] ?? '';
                    $data['attachment_name'] = $file->getClientName();
                }
            } catch (\Throwable $e) {
                log_message('warning', 'Attention attachment upload failed: ' . $e->getMessage());
            }
        }

        $id = $this->service->addReply($data);

        return $this->response->setJSON([
            'error'            => $id > 0 ? 'No' : 'Yes',
            'message'          => $id > 0 ? 'Reply added.' : 'Failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /attention/close — Close attention (office only).
     */
    public function close()
    {
        $ctx  = $this->ctx();
        $id   = (int)$this->request->getPost('attention_id');
        $reason = trim($this->request->getPost('close_reason') ?? '');

        $ok = $this->service->close($id, $ctx['user_id'], $reason);

        return $this->response->setJSON([
            'error'            => $ok ? 'No' : 'Yes',
            'message'          => $ok ? 'Attention closed.' : 'Failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * POST /attention/reopen
     */
    public function reopen()
    {
        $ctx = $this->ctx();
        $id  = (int)$this->request->getPost('attention_id');

        $ok = $this->service->reopen($id, $ctx['user_id']);

        return $this->response->setJSON([
            'error'            => $ok ? 'No' : 'Yes',
            'message'          => $ok ? 'Attention reopened.' : 'Failed.',
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    /**
     * GET /attention/unread-count — AJAX badge count.
     */
    public function unreadCount()
    {
        $ctx   = $this->ctx();
        $count = $this->model->countUnread($ctx['user_id'], $ctx['group_name']);

        return $this->response->setJSON(['count' => $count]);
    }
}
