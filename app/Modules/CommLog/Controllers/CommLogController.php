<?php

namespace Modules\CommLog\Controllers;

use App\Controllers\BaseController;
use Modules\Master\Models\MailTemplate\MailLogModel;
use Modules\CommLog\Models\SmsLogModel;
use Modules\Leads\Services\LeadVisibilityService;

class CommLogController extends BaseController
{
    protected MailLogModel $mailLog;
    protected SmsLogModel  $smsLog;

    public function __construct()
    {
        $this->mailLog = new MailLogModel();
        $this->smsLog  = new SmsLogModel();
    }

    // ─── Page: Dashboard ─────────────────────────────────

    public function dashboard()
    {
        $this->data['title']     = 'Communication Log';
        $this->data['sub_title'] = 'Email & SMS delivery overview';
        $this->data['active_tab'] = 'dashboard';

        return view('Modules\CommLog\Views\dashboard', $this->data);
    }

    // ─── AJAX: Stats ─────────────────────────────────────

    public function stats()
    {
        $from  = $this->request->getGet('from') ?: date('Y-m-d', strtotime('-30 days'));
        $to    = $this->request->getGet('to')   ?: date('Y-m-d');
        $toEnd = $to . ' 23:59:59';
        $ctx   = $this->ctx();
        $db    = db_connect();

        // ── Email aggregate ──
        $emailBuilder = $db->table('mail_logs ml')
            ->select("
                COUNT(*)                                    AS total,
                SUM(ml.status = 'sent')                     AS sent,
                SUM(ml.status = 'failed')                   AS failed,
                SUM(ml.email_opened_at IS NOT NULL)          AS opened,
                IFNULL(SUM(ml.email_open_count), 0)          AS total_opens
            ", false)
            ->join('leads l', 'l.id = ml.lead_id', 'left')
            ->where('ml.status !=', 'pending')
            ->where('ml.created_at >=', $from)
            ->where('ml.created_at <=', $toEnd);

        (new LeadVisibilityService())->apply($emailBuilder, $ctx);
        $email = $emailBuilder->get()->getRowArray();

        // ── SMS aggregate ──
        $smsBuilder = $db->table('sms_logs sl')
            ->select("
                COUNT(*)                  AS total,
                SUM(sl.status = 'sent')   AS sent,
                SUM(sl.status = 'failed') AS failed
            ", false)
            ->join('leads l', 'l.id = sl.lead_id', 'left')
            ->where('sl.created_at >=', $from)
            ->where('sl.created_at <=', $toEnd);

        (new LeadVisibilityService())->apply($smsBuilder, $ctx);
        $sms = $smsBuilder->get()->getRowArray();

        // ── Email daily breakdown ──
        $emailDailyBuilder = $db->table('mail_logs ml')
            ->select("
                DATE(ml.created_at) AS day,
                SUM(ml.status = 'sent')                    AS sent,
                SUM(ml.status = 'failed')                  AS failed,
                SUM(ml.email_opened_at IS NOT NULL)          AS opened
            ", false)
            ->join('leads l', 'l.id = ml.lead_id', 'left')
            ->where('ml.status !=', 'pending')
            ->where('ml.created_at >=', $from)
            ->where('ml.created_at <=', $toEnd)
            ->groupBy('DATE(ml.created_at)')
            ->orderBy('day', 'ASC');

        (new LeadVisibilityService())->apply($emailDailyBuilder, $ctx);
        $emailDaily = $emailDailyBuilder->get()->getResultArray();

        // ── SMS daily breakdown ──
        $smsDailyBuilder = $db->table('sms_logs sl')
            ->select("
                DATE(sl.created_at) AS day,
                SUM(sl.status = 'sent')   AS sent,
                SUM(sl.status = 'failed') AS failed
            ", false)
            ->join('leads l', 'l.id = sl.lead_id', 'left')
            ->where('sl.created_at >=', $from)
            ->where('sl.created_at <=', $toEnd)
            ->groupBy('DATE(sl.created_at)')
            ->orderBy('day', 'ASC');

        (new LeadVisibilityService())->apply($smsDailyBuilder, $ctx);
        $smsDaily = $smsDailyBuilder->get()->getResultArray();

        // Open rate
        $emailSent   = (int) ($email['sent'] ?? 0);
        $emailOpened = (int) ($email['opened'] ?? 0);
        $openRate    = $emailSent > 0 ? round(($emailOpened / $emailSent) * 100, 1) : 0;

        return $this->response->setJSON([
            'email'      => $email,
            'sms'        => $sms,
            'open_rate'  => $openRate,
            'emailDaily' => $emailDaily,
            'smsDaily'   => $smsDaily,
        ]);
    }

    // ─── Page: Email Logs ────────────────────────────────

    public function emailLogs()
    {
        $this->data['title']      = 'Email Logs';
        $this->data['active_tab'] = 'email';

        return view('Modules\CommLog\Views\email_logs', $this->data);
    }

    // ─── AJAX: Email DataTable ───────────────────────────

    public function emailDatatable()
    {
        $post = $this->request->getPost();
        $db   = db_connect();
        $ctx  = $this->ctx();

        $selectCols = "
            ml.id, ml.created_at, ml.to_json, ml.subject, ml.status,
            ml.email_opened_at, ml.email_open_count, ml.lead_id,
            ml.sent_by, ml.on_behalf_of, ml.error_text, ml.channel,
            IFNULL(u.alias_name, '') AS sent_by_name,
            CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name
        ";

        $builder = $db->table('mail_logs ml')
            ->select($selectCols, false)
            ->join('users_list u', 'u.id = ml.sent_by', 'left')
            ->join('leads l', 'l.id = ml.lead_id', 'left');

        // Lead visibility
        (new LeadVisibilityService())->apply($builder, $ctx);

        // Filters
        $filterStatus = $post['filter_status'] ?? '';
        $filterFrom   = $post['filter_from'] ?? '';
        $filterTo     = $post['filter_to'] ?? '';

        if ($filterStatus !== '') {
            $builder->where('ml.status', $filterStatus);
        }
        if ($filterFrom !== '') {
            $builder->where('ml.created_at >=', $filterFrom);
        }
        if ($filterTo !== '') {
            $builder->where('ml.created_at <=', $filterTo . ' 23:59:59');
        }

        // Exclude pending pre-log rows (tracking pixel pre-inserts)
        $builder->where('ml.status !=', 'pending');

        // Search
        $search = trim($post['search']['value'] ?? '');
        if ($search !== '') {
            $builder->groupStart()
                ->like('ml.subject', $search)
                ->orLike('ml.to_json', $search)
                ->orLike('l.first_name', $search)
                ->orLike('l.last_name', $search)
            ->groupEnd();
        }

        // Count filtered
        $countBuilder = clone $builder;
        $recordsFiltered = $countBuilder->countAllResults(false);

        // Count total (with visibility applied)
        $totalBuilder = $db->table('mail_logs ml')
            ->join('leads l', 'l.id = ml.lead_id', 'left')
            ->where('ml.status !=', 'pending');
        (new LeadVisibilityService())->apply($totalBuilder, $ctx);
        $recordsTotal = $totalBuilder->countAllResults();

        // Order
        $orderCols = [
            'ml.id', 'ml.created_at', 'ml.to_json', 'ml.subject', 'ml.status',
            'ml.email_opened_at', 'sent_by_name', 'ml.lead_id',
        ];
        if (!empty($post['order'])) {
            foreach ($post['order'] as $ord) {
                $colIdx = (int) $ord['column'];
                if (isset($orderCols[$colIdx])) {
                    $builder->orderBy($orderCols[$colIdx], $ord['dir'] === 'asc' ? 'ASC' : 'DESC');
                }
            }
        } else {
            $builder->orderBy('ml.id', 'DESC');
        }

        // Pagination
        $length = (int) ($post['length'] ?? 25);
        $start  = (int) ($post['start'] ?? 0);
        if ($length > 0) {
            $builder->limit($length, $start);
        }

        $rows = $builder->get()->getResultArray();
        $data = [];

        foreach ($rows as $r) {
            $toEmails = json_decode($r['to_json'] ?? '[]', true) ?: [];
            $toStr    = implode(', ', array_slice($toEmails, 0, 2));
            if (count($toEmails) > 2) {
                $toStr .= ' +' . (count($toEmails) - 2);
            }

            // Status badge
            $statusBadge = $r['status'] === 'sent'
                ? '<span class="cl-badge cl-badge--sent">Sent</span>'
                : '<span class="cl-badge cl-badge--failed">Failed</span>';

            // Opened indicator
            $openedHtml = '-';
            if ($r['status'] === 'sent') {
                if (!empty($r['email_opened_at'])) {
                    $count = (int) ($r['email_open_count'] ?? 1);
                    $openedHtml = '<span class="cl-opened"><i class="fa-solid fa-envelope-open-text"></i> '
                        . $count . 'x</span>';
                } else {
                    $openedHtml = '<span class="text-muted small">No</span>';
                }
            }

            // Lead link
            $leadHtml = '-';
            if (!empty($r['lead_id'])) {
                $name = trim($r['customer_name'] ?? '');
                $leadHtml = '<a href="' . site_url('salesform/' . $r['lead_id']) . '" target="_blank" class="text-decoration-none">'
                    . '#' . $r['lead_id'] . ($name ? ' ' . esc($name) : '')
                    . '</a>';
            }

            // View button
            $viewBtn = '<button class="btn btn-xs btn-outline-primary js-view-email" data-id="' . (int) $r['id'] . '" title="View Detail"><i class="fa-solid fa-eye"></i></button>';

            $data[] = [
                (int) $r['id'],
                !empty($r['created_at']) ? esc(date_display($r['created_at'])) : '-',
                '<span class="cl-email-to" title="' . esc(implode(', ', $toEmails)) . '">' . esc($toStr) . '</span>',
                '<span class="cl-subject">' . esc(mb_strimwidth($r['subject'] ?? '', 0, 60, '...')) . '</span>',
                $statusBadge,
                $openedHtml,
                esc($r['sent_by_name'] ?: '-'),
                $leadHtml,
                $viewBtn,
            ];
        }

        return $this->response->setJSON([
            'draw'            => (int) ($post['draw'] ?? 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    // ─── AJAX: Email Detail ─────────────────────────────

    public function emailDetail(int $logId)
    {
        $db  = db_connect();
        $log = $db->table('mail_logs ml')
            ->select("
                ml.*,
                IFNULL(u.alias_name, '') AS sent_by_name,
                IFNULL(ob.alias_name, '') AS on_behalf_name,
                CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name
            ", false)
            ->join('users_list u', 'u.id = ml.sent_by', 'left')
            ->join('users_list ob', 'ob.id = ml.on_behalf_of', 'left')
            ->join('leads l', 'l.id = ml.lead_id', 'left')
            ->where('ml.id', $logId)
            ->get()
            ->getRowArray();

        if (!$log) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Log not found.']);
        }

        // Verify visibility — non-admins can only view their own leads' emails
        if (!empty($log['lead_id'])) {
            $ctx = $this->ctx();
            $visCheck = $db->table('leads l')
                ->select('l.id')
                ->where('l.id', (int) $log['lead_id']);
            (new LeadVisibilityService())->apply($visCheck, $ctx);
            if (!$visCheck->get()->getRowArray()) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied.']);
            }
        }

        // Extract email body from request_json
        $body = '';
        if (!empty($log['request_json'])) {
            $req = json_decode($log['request_json'], true);
            $body = $req['html'] ?? $req['text'] ?? '';
        }

        $toEmails = json_decode($log['to_json'] ?? '[]', true) ?: [];

        return $this->response->setJSON([
            'id'              => (int) $log['id'],
            'subject'         => $log['subject'] ?? '',
            'to'              => $toEmails,
            'status'          => $log['status'],
            'sent_at'         => $log['sent_at'] ?? '',
            'created_at'      => $log['created_at'] ?? '',
            'error_text'      => $log['error_text'] ?? '',
            'message_id'      => $log['message_id'] ?? '',
            'channel'         => $log['channel'] ?? 'email',
            'lead_id'         => (int) ($log['lead_id'] ?? 0),
            'customer_name'   => trim($log['customer_name'] ?? ''),
            'sent_by_name'    => $log['sent_by_name'] ?? '',
            'on_behalf_name'  => $log['on_behalf_name'] ?? '',
            'email_opened_at' => $log['email_opened_at'] ?? null,
            'email_open_count' => (int) ($log['email_open_count'] ?? 0),
            'body'            => $body,
        ]);
    }

    // ─── Page: SMS Logs ──────────────────────────────────

    public function smsLogs()
    {
        $this->data['title']      = 'SMS Logs';
        $this->data['active_tab'] = 'sms';

        return view('Modules\CommLog\Views\sms_logs', $this->data);
    }

    // ─── AJAX: SMS DataTable ─────────────────────────────

    public function smsDatatable()
    {
        $post = $this->request->getPost();
        $db   = db_connect();
        $ctx  = $this->ctx();

        $selectCols = "
            sl.id, sl.created_at, sl.to_phone, sl.body, sl.status,
            sl.template_code, sl.error, sl.lead_id, sl.user_id,
            IFNULL(u.alias_name, '') AS sent_by_name,
            CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name
        ";

        $builder = $db->table('sms_logs sl')
            ->select($selectCols, false)
            ->join('users_list u', 'u.id = sl.user_id', 'left')
            ->join('leads l', 'l.id = sl.lead_id', 'left');

        // Lead visibility
        (new LeadVisibilityService())->apply($builder, $ctx);

        // Filters
        $filterStatus = $post['filter_status'] ?? '';
        $filterFrom   = $post['filter_from'] ?? '';
        $filterTo     = $post['filter_to'] ?? '';

        if ($filterStatus !== '') {
            $builder->where('sl.status', $filterStatus);
        }
        if ($filterFrom !== '') {
            $builder->where('sl.created_at >=', $filterFrom);
        }
        if ($filterTo !== '') {
            $builder->where('sl.created_at <=', $filterTo . ' 23:59:59');
        }

        // Search
        $search = trim($post['search']['value'] ?? '');
        if ($search !== '') {
            $builder->groupStart()
                ->like('sl.to_phone', $search)
                ->orLike('sl.body', $search)
                ->orLike('l.first_name', $search)
                ->orLike('l.last_name', $search)
            ->groupEnd();
        }

        $countBuilder = clone $builder;
        $recordsFiltered = $countBuilder->countAllResults(false);

        // Count total (with visibility)
        $totalBuilder = $db->table('sms_logs sl')
            ->join('leads l', 'l.id = sl.lead_id', 'left');
        (new LeadVisibilityService())->apply($totalBuilder, $ctx);
        $recordsTotal = $totalBuilder->countAllResults();

        // Order
        $orderCols = [
            'sl.id', 'sl.created_at', 'sl.to_phone', 'sl.body', 'sl.status',
            'sl.template_code', 'sent_by_name', 'sl.lead_id',
        ];
        if (!empty($post['order'])) {
            foreach ($post['order'] as $ord) {
                $colIdx = (int) $ord['column'];
                if (isset($orderCols[$colIdx])) {
                    $builder->orderBy($orderCols[$colIdx], $ord['dir'] === 'asc' ? 'ASC' : 'DESC');
                }
            }
        } else {
            $builder->orderBy('sl.id', 'DESC');
        }

        $length = (int) ($post['length'] ?? 25);
        $start  = (int) ($post['start'] ?? 0);
        if ($length > 0) {
            $builder->limit($length, $start);
        }

        $rows = $builder->get()->getResultArray();
        $data = [];

        foreach ($rows as $r) {
            $statusBadge = $r['status'] === 'sent'
                ? '<span class="cl-badge cl-badge--sent">Sent</span>'
                : '<span class="cl-badge cl-badge--failed">Failed</span>';

            $bodyTrunc = mb_strimwidth($r['body'] ?? '', 0, 80, '...');

            $leadHtml = '-';
            if (!empty($r['lead_id'])) {
                $name = trim($r['customer_name'] ?? '');
                $leadHtml = '<a href="' . site_url('salesform/' . $r['lead_id']) . '" target="_blank" class="text-decoration-none">'
                    . '#' . $r['lead_id'] . ($name ? ' ' . esc($name) : '')
                    . '</a>';
            }

            $data[] = [
                (int) $r['id'],
                !empty($r['created_at']) ? esc(date_display($r['created_at'])) : '-',
                esc($r['to_phone'] ?? '-'),
                '<span class="cl-sms-body" title="' . esc($r['body'] ?? '') . '">' . esc($bodyTrunc) . '</span>',
                $statusBadge,
                esc($r['template_code'] ?? '-'),
                esc($r['sent_by_name'] ?: '-'),
                $leadHtml,
            ];
        }

        return $this->response->setJSON([
            'draw'            => (int) ($post['draw'] ?? 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }
}
