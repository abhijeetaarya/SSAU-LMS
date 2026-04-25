<?php

namespace Modules\Attention\Services;

use Modules\Attention\Models\AttentionModel;
use Modules\Attention\Models\AttentionReplyModel;
use App\Services\MailService;
use App\Services\MailDataService;
use App\Services\MailTemplateRenderer;

class AttentionService
{
    protected AttentionModel $model;
    protected AttentionReplyModel $replyModel;

    public function __construct()
    {
        $this->model      = new AttentionModel();
        $this->replyModel = new AttentionReplyModel();
    }

    /**
     * Create a new attention request.
     */
    public function create(array $data): int
    {
        $id = (int)$this->model->insert($data, true);

        if ($id > 0) {
            // Log activity
            db_connect()->table('tbl_lead_remarks')->insert([
                'lead_id'  => $data['lead_id'],
                'added_by' => $data['added_by'],
                'remarks'  => 'Attention requested: ' . ($data['title'] ?? ''),
            ]);

            // Notify sales rep
            $this->notifyOnCreate($id, $data);
        }

        return $id;
    }

    /**
     * Add a reply to an attention.
     */
    public function addReply(array $data): int
    {
        $id = (int)$this->replyModel->insert($data, true);

        if ($id > 0) {
            $attn = $this->model->find($data['a_id']);
            if ($attn) {
                // Log activity
                db_connect()->table('tbl_lead_remarks')->insert([
                    'lead_id'  => $attn['lead_id'],
                    'added_by' => $data['reply_by'],
                    'remarks'  => 'Reply on attention: ' . ($attn['title'] ?? ''),
                ]);

                $this->notifyOnReply($attn, $data);
            }
        }

        return $id;
    }

    /**
     * Close an attention.
     */
    public function close(int $attentionId, int $userId, string $reason = ''): bool
    {
        $attn = $this->model->find($attentionId);
        if (!$attn) return false;

        $this->model->update($attentionId, [
            'is_active'    => 0,
            'closing_date' => date('Y-m-d H:i:s'),
            'close_by'     => $userId,
            'close_reason' => $reason,
        ]);

        db_connect()->table('tbl_lead_remarks')->insert([
            'lead_id'  => $attn['lead_id'],
            'added_by' => $userId,
            'remarks'  => 'Attention closed: ' . ($attn['title'] ?? '') . ($reason ? " — {$reason}" : ''),
        ]);

        return true;
    }

    /**
     * Reopen a closed attention.
     */
    public function reopen(int $attentionId, int $userId): bool
    {
        $attn = $this->model->find($attentionId);
        if (!$attn) return false;

        $this->model->update($attentionId, [
            'is_active'   => 1,
            'closing_date' => null,
            'close_by'     => null,
            'close_reason' => null,
            'reopened_at'  => date('Y-m-d H:i:s'),
            'reopened_by'  => $userId,
        ]);

        db_connect()->table('tbl_lead_remarks')->insert([
            'lead_id'  => $attn['lead_id'],
            'added_by' => $userId,
            'remarks'  => 'Attention reopened: ' . ($attn['title'] ?? ''),
        ]);

        return true;
    }

    /**
     * Mark attention as read by user.
     */
    public function markRead(int $attentionId, int $userId): void
    {
        $db = db_connect();
        $exists = $db->table('tbl_attention_read_status')
            ->where('attention_id', $attentionId)
            ->where('user_id', $userId)
            ->get()->getRowArray();

        if ($exists) {
            $db->table('tbl_attention_read_status')
                ->where('attention_id', $attentionId)
                ->where('user_id', $userId)
                ->update(['last_read_at' => date('Y-m-d H:i:s')]);
        } else {
            $db->table('tbl_attention_read_status')->insert([
                'attention_id' => $attentionId,
                'user_id'      => $userId,
                'last_read_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Notify sales rep on new attention.
     */
    protected function notifyOnCreate(int $attentionId, array $data): void
    {
        try {
            $db       = db_connect();
            $lead     = $db->table('leads')->select('sales_rep_id, first_name, last_name')->where('id', $data['lead_id'])->get()->getRowArray();
            if (empty($lead['sales_rep_id'])) return;

            $repEmail = $db->table('auth_identities')
                ->where('user_id', $lead['sales_rep_id'])
                ->where('type', 'email_password')
                ->get()->getRowArray();
            if (empty($repEmail['secret'])) return;

            $creator  = $db->table('users_list')->select('alias_name, email')->where('id', $data['added_by'])->get()->getRowArray();
            $custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));

            $dataService = new MailDataService();
            $vars        = $dataService->forLead((int)$data['lead_id']);

            (new MailService())->send([
                'sync'          => true,
                'template_code' => 'ATTENTION_REQUEST',
                'to'            => [$repEmail['secret']],
                'cc'            => [$creator['email'] ?? ''],
                'vars'          => array_merge($vars, [
                    'attention' => [
                        'title'       => $data['title'] ?? '',
                        'description' => $data['description'] ?? '',
                        'created_by'  => $creator['alias_name'] ?? '',
                        'link'        => site_url("attention/{$data['lead_id']}"),
                    ],
                ]),
                'lead_id' => $data['lead_id'],
                'sent_by' => $data['added_by'],
            ]);

            // In-app notification
            $db->table('notifications')->insert([
                'user_id'    => $lead['sales_rep_id'],
                'type'       => 'attention_request',
                'title'      => 'Attention Required',
                'message'    => ($creator['alias_name'] ?? 'Office') . " needs your input on {$custName} — " . ($data['title'] ?? ''),
                'ref_type'   => 'attention',
                'ref_id'     => $attentionId,
                'created_on' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Attention notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Notify on reply — if salesrep replies, notify creator; if office replies, notify salesrep.
     */
    protected function notifyOnReply(array $attn, array $replyData): void
    {
        try {
            $db       = db_connect();
            $lead     = $db->table('leads')->select('sales_rep_id, first_name, last_name')->where('id', $attn['lead_id'])->get()->getRowArray();
            $replier  = $db->table('users_list')->select('alias_name, email')->where('id', $replyData['reply_by'])->get()->getRowArray();
            $custName = trim(($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));

            // Determine who to notify
            $notifyUserId = null;
            if ((int)$replyData['reply_by'] === (int)($lead['sales_rep_id'] ?? 0)) {
                // Salesrep replied → notify creator
                $notifyUserId = (int)$attn['added_by'];
            } else {
                // Office replied → notify salesrep
                $notifyUserId = (int)($lead['sales_rep_id'] ?? 0);
            }

            if (!$notifyUserId) return;

            $notifyEmail = $db->table('auth_identities')
                ->where('user_id', $notifyUserId)
                ->where('type', 'email_password')
                ->get()->getRowArray();

            if (!empty($notifyEmail['secret'])) {
                $dataService = new MailDataService();
                $vars        = $dataService->forLead((int)$attn['lead_id']);

                (new MailService())->send([
                    'sync'          => true,
                    'template_code' => 'ATTENTION_REPLY',
                    'to'            => [$notifyEmail['secret']],
                    'cc'            => [$replier['email'] ?? ''],
                    'vars'          => array_merge($vars, [
                        'attention' => [
                            'title'      => $attn['title'] ?? '',
                            'reply'      => $replyData['reply'] ?? '',
                            'replied_by' => $replier['alias_name'] ?? '',
                            'link'       => site_url("attention/{$attn['lead_id']}"),
                        ],
                    ]),
                    'lead_id' => $attn['lead_id'],
                    'sent_by' => $replyData['reply_by'],
                ]);
            }

            // In-app notification
            $db->table('notifications')->insert([
                'user_id'    => $notifyUserId,
                'type'       => 'attention_reply',
                'title'      => 'Attention Reply',
                'message'    => ($replier['alias_name'] ?? 'User') . " replied on {$custName} — " . ($attn['title'] ?? ''),
                'ref_type'   => 'attention',
                'ref_id'     => (int)$attn['id'],
                'created_on' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Attention reply notification failed: ' . $e->getMessage());
        }
    }
}
