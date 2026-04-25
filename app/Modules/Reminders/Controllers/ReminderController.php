<?php

namespace Modules\Reminders\Controllers;

use App\Controllers\BaseController;
use Modules\Reminders\Models\ReminderModel;

class ReminderController extends BaseController
{
    protected ReminderModel $model;
    protected array $officeRoles = ['superadmin', 'manager', 'admin', 'account', 'installer'];

    public function __construct()
    {
        $this->model = new ReminderModel();
    }

    /**
     * GET /reminders — Full list page.
     */
    public function index()
    {
        $ctx = $this->ctx();
        $db  = db_connect();

        return view('\Modules\Reminders\Views\index', array_merge($this->data, [
            'title'     => 'My Reminders',
            'reminders' => $this->model->allForUser($ctx['user_id']),
            'userId'    => $ctx['user_id'],
            'isOffice'  => in_array($ctx['group_name'], $this->officeRoles, true),
            'users'     => in_array($ctx['group_name'], $this->officeRoles, true)
                ? $db->table('users_list')->select('id, alias_name')->where('active', 1)->orderBy('alias_name')->get()->getResultArray()
                : [],
        ]));
    }

    /**
     * POST /reminders/store — Create reminder.
     */
    public function store()
    {
        $ctx   = $this->ctx();
        $title = trim($this->request->getPost('title') ?? '');
        $date  = $this->request->getPost('reminder_date') ?? '';
        $time  = $this->request->getPost('reminder_time') ?? '';

        if ($title === '' || $date === '' || $time === '') {
            return $this->json('Yes', 'Title, date and time are required.');
        }

        // Parse time (handles both "H:i" and "h:i A" formats)
        $reminderDT = strtotime("{$date} {$time}");
        if (!$reminderDT) {
            // Try explicit format parse
            $parsed = \DateTime::createFromFormat('Y-m-d g:i A', "{$date} {$time}");
            if (!$parsed) $parsed = \DateTime::createFromFormat('Y-m-d H:i', "{$date} {$time}");
            $reminderDT = $parsed ? $parsed->getTimestamp() : false;
        }

        if (!$reminderDT) {
            return $this->json('Yes', 'Invalid date or time format.');
        }

        // Convert time to 24h for storage
        $time24 = date('H:i:s', $reminderDT);

        // Only check past for today's date — future dates are always valid
        if (date('Y-m-d', $reminderDT) === date('Y-m-d') && $reminderDT < time()) {
            return $this->json('Yes', 'Cannot set reminder in the past.');
        }

        $alertBefore = (int)($this->request->getPost('alert_before') ?? 0);
        $alertAt = date('H:i:s', $reminderDT - ($alertBefore * 60));

        // Determine target user
        $targetUser = $ctx['user_id'];
        $forUser = (int)$this->request->getPost('for_user');
        if ($forUser && in_array($ctx['group_name'], $this->officeRoles, true)) {
            $targetUser = $forUser;
        }

        $id = (int)$this->model->insert([
            'lead_id'        => ((int)$this->request->getPost('lead_id')) ?: null,
            'user_id'        => $targetUser,
            'created_by'     => $ctx['user_id'],
            'title'          => $title,
            'remarks'        => trim($this->request->getPost('remarks') ?? ''),
            'priority'       => $this->request->getPost('priority') ?? 'normal',
            'reminder_date'  => $date,
            'reminder_time'  => $time24,
            'alert_before'   => $alertBefore,
            'alert_at'       => $alertAt,
            'is_recurring'   => (int)($this->request->getPost('is_recurring') ?? 0),
            'recur_type'     => $this->request->getPost('recur_type') ?: null,
            'recur_until'    => $this->request->getPost('recur_until') ?: null,
        ], true);

        // Notify target user if created by someone else
        if ($id > 0 && $targetUser !== $ctx['user_id']) {
            db_connect()->table('notifications')->insert([
                'user_id'    => $targetUser,
                'type'       => 'reminder_assigned',
                'title'      => 'New Reminder',
                'message'    => "{$title} — set for " . date('d M Y', strtotime($date)) . " at {$time}",
                'ref_type'   => 'reminder',
                'ref_id'     => $id,
                'created_on' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->json($id > 0 ? 'No' : 'Yes', $id > 0 ? 'Reminder created.' : 'Failed.', ['id' => $id]);
    }

    /**
     * POST /reminders/update/{id}
     */
    public function update(int $id)
    {
        $ctx  = $this->ctx();
        $r    = $this->model->find($id);
        if (!$r || ((int)$r['user_id'] !== $ctx['user_id'] && !in_array($ctx['group_name'], $this->officeRoles, true))) {
            return $this->json('Yes', 'Not found or access denied.');
        }

        $date = $this->request->getPost('reminder_date') ?? $r['reminder_date'];
        $time = $this->request->getPost('reminder_time') ?? $r['reminder_time'];
        $alertBefore = (int)($this->request->getPost('alert_before') ?? $r['alert_before']);

        // Parse AM/PM time
        $parsedDT = strtotime("{$date} {$time}");
        if (!$parsedDT) {
            $parsed = \DateTime::createFromFormat('Y-m-d g:i A', "{$date} {$time}");
            if (!$parsed) $parsed = \DateTime::createFromFormat('Y-m-d H:i', "{$date} {$time}");
            $parsedDT = $parsed ? $parsed->getTimestamp() : strtotime("{$date} {$r['reminder_time']}");
        }
        $time24 = date('H:i:s', $parsedDT);
        $alertAt = date('H:i:s', $parsedDT - ($alertBefore * 60));

        $this->model->update($id, [
            'title'          => trim($this->request->getPost('title') ?? $r['title']),
            'remarks'        => trim($this->request->getPost('remarks') ?? ''),
            'priority'       => $this->request->getPost('priority') ?? $r['priority'],
            'reminder_date'  => $date,
            'reminder_time'  => $time24,
            'alert_before'   => $alertBefore,
            'alert_at'       => $alertAt,
            'lead_id'        => ((int)$this->request->getPost('lead_id')) ?: null,
            'is_recurring'   => (int)($this->request->getPost('is_recurring') ?? 0),
            'recur_type'     => $this->request->getPost('recur_type') ?: null,
            'recur_until'    => $this->request->getPost('recur_until') ?: null,
            'browser_notified' => 0,
            'status'         => 'active',
        ]);

        return $this->json('No', 'Reminder updated.');
    }

    /**
     * POST /reminders/action — complete, dismiss, delete, snooze.
     */
    public function action()
    {
        $ctx    = $this->ctx();
        $id     = (int)$this->request->getPost('id');
        $action = $this->request->getPost('action');

        $r = $this->model->find($id);
        if (!$r) return $this->json('Yes', 'Not found.');

        switch ($action) {
            case 'complete':
                $this->model->update($id, ['status' => 'completed', 'completed_at' => date('Y-m-d H:i:s'), 'active' => 0]);
                // Process recurring
                if ((int)$r['is_recurring']) {
                    $this->model->processRecurring($id);
                }
                break;

            case 'dismiss':
                $this->model->update($id, ['status' => 'dismissed', 'active' => 0]);
                break;

            case 'delete':
                $this->model->delete($id);
                break;

            case 'snooze':
                $mins = (int)($this->request->getPost('minutes') ?? 5);
                if ($mins < 1) $mins = 5;
                $newAlertAt = date('H:i:s', strtotime("+{$mins} minutes"));
                $this->model->update($id, ['alert_at' => $newAlertAt, 'status' => 'snoozed', 'browser_notified' => 0, 'snoozed_until' => date('Y-m-d H:i:s', strtotime("+{$mins} minutes"))]);
                break;

            case 'mark_notified':
                $this->model->update($id, ['browser_notified' => 1]);
                break;

            default:
                return $this->json('Yes', 'Invalid action.');
        }

        return $this->json('No', ucfirst($action) . ' done.');
    }

    /**
     * GET /reminders/due — Reminders firing right now (polled every 60s).
     */
    public function dueNow()
    {
        $ctx = $this->ctx();
        $due = $this->model->dueNow($ctx['user_id']);
        return $this->response->setJSON(['reminders' => $due, 'count' => count($due)]);
    }

    /**
     * GET /reminders/today — Today's reminders.
     */
    public function today()
    {
        $ctx = $this->ctx();
        return $this->response->setJSON(['reminders' => $this->model->todayForUser($ctx['user_id'])]);
    }

    /**
     * GET /reminders/count — Badge count.
     */
    public function count()
    {
        $ctx = $this->ctx();
        return $this->response->setJSON(['count' => $this->model->todayCount($ctx['user_id'])]);
    }

    /**
     * GET /reminders/calendar-data — For calendar integration.
     */
    public function calendarData()
    {
        $ctx  = $this->ctx();
        $from = $this->request->getGet('from') ?? date('Y-m-01');
        $to   = $this->request->getGet('to') ?? date('Y-m-t');
        return $this->response->setJSON($this->model->calendarRange($ctx['user_id'], $from, $to));
    }

    /**
     * GET /reminders/search-lead
     */
    public function searchLead()
    {
        $q = trim($this->request->getGet('q') ?? '');
        if (strlen($q) < 2) return $this->response->setJSON([]);

        $results = db_connect()->query("
            SELECT l.id, CONCAT_WS(' ', l.first_name, l.last_name) AS name, l.phone_no
            FROM leads l
            WHERE l.first_name LIKE ? OR l.last_name LIKE ? OR l.phone_no LIKE ? OR l.id = ?
            LIMIT 10
        ", ["%{$q}%", "%{$q}%", "%{$q}%", (int)$q])->getResultArray();

        return $this->response->setJSON($results);
    }

    private function json(string $error, string $message, array $extra = []): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(array_merge([
            'error'            => $error,
            'message'          => $message,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ], $extra));
    }
}
