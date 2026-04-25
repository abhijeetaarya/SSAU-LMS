<?php

namespace Modules\Reminders\Models;

use CodeIgniter\Model;

class ReminderModel extends Model
{
    protected $table         = 'tbl_reminders';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'lead_id', 'user_id', 'created_by', 'title', 'remarks', 'priority',
        'reminder_date', 'reminder_time', 'alert_before', 'alert_at',
        'is_recurring', 'recur_type', 'recur_until',
        'status', 'completed_at', 'snoozed_until', 'browser_notified', 'active',
    ];
    protected $returnType = 'array';

    /**
     * Reminders due right now for a user (for polling).
     */
    public function dueNow(int $userId): array
    {
        return $this->db->query("
            SELECT r.*, l.first_name, l.last_name, CONCAT_WS(' ', l.first_name, l.last_name) AS lead_name
            FROM tbl_reminders r
            LEFT JOIN leads l ON l.id = r.lead_id
            WHERE r.user_id = ?
              AND r.active = 1
              AND r.status IN ('active','snoozed')
              AND r.reminder_date = CURDATE()
              AND TIME_FORMAT(CURTIME(),'%H:%i') >= TIME_FORMAT(r.alert_at,'%H:%i')
              AND r.browser_notified = 0
            ORDER BY r.alert_at ASC
        ", [$userId])->getResultArray();
    }

    /**
     * Today's reminders for a user.
     */
    public function todayForUser(int $userId): array
    {
        return $this->db->query("
            SELECT r.*, l.first_name, l.last_name, CONCAT_WS(' ', l.first_name, l.last_name) AS lead_name,
                   u.alias_name AS created_by_name
            FROM tbl_reminders r
            LEFT JOIN leads l ON l.id = r.lead_id
            LEFT JOIN users_list u ON u.id = r.created_by
            WHERE r.user_id = ? AND r.reminder_date = CURDATE()
            ORDER BY r.reminder_time ASC
        ", [$userId])->getResultArray();
    }

    /**
     * All reminders for list page.
     */
    public function allForUser(int $userId): array
    {
        return $this->db->query("
            SELECT r.*, l.first_name, l.last_name, CONCAT_WS(' ', l.first_name, l.last_name) AS lead_name,
                   u.alias_name AS created_by_name, uu.alias_name AS user_name
            FROM tbl_reminders r
            LEFT JOIN leads l ON l.id = r.lead_id
            LEFT JOIN users_list u ON u.id = r.created_by
            LEFT JOIN users_list uu ON uu.id = r.user_id
            WHERE r.user_id = ?
            ORDER BY r.reminder_date DESC, r.reminder_time DESC
            LIMIT 200
        ", [$userId])->getResultArray();
    }

    /**
     * Reminders in date range for calendar.
     */
    public function calendarRange(int $userId, string $from, string $to): array
    {
        return $this->db->query("
            SELECT r.id, r.title, r.remarks, r.priority, r.reminder_date, r.reminder_time, r.status, r.lead_id,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS lead_name
            FROM tbl_reminders r
            LEFT JOIN leads l ON l.id = r.lead_id
            WHERE r.user_id = ? AND r.reminder_date BETWEEN ? AND ?
            ORDER BY r.reminder_date, r.reminder_time
        ", [$userId, $from, $to])->getResultArray();
    }

    /**
     * Count active today for badge.
     */
    public function todayCount(int $userId): int
    {
        return (int)$this->where('user_id', $userId)
            ->where('reminder_date', date('Y-m-d'))
            ->where('active', 1)
            ->whereIn('status', ['active', 'snoozed'])
            ->countAllResults();
    }

    /**
     * Process recurring: create next occurrence.
     */
    public function processRecurring(int $id): void
    {
        $r = $this->find($id);
        if (!$r || !(int)$r['is_recurring'] || empty($r['recur_type'])) return;

        $nextDate = match ($r['recur_type']) {
            'daily'   => date('Y-m-d', strtotime($r['reminder_date'] . ' +1 day')),
            'weekly'  => date('Y-m-d', strtotime($r['reminder_date'] . ' +1 week')),
            'monthly' => date('Y-m-d', strtotime($r['reminder_date'] . ' +1 month')),
            default   => null,
        };

        if (!$nextDate) return;
        if (!empty($r['recur_until']) && $nextDate > $r['recur_until']) return;

        $newData = $r;
        unset($newData['id'], $newData['completed_at'], $newData['snoozed_until']);
        $newData['reminder_date']    = $nextDate;
        $newData['status']           = 'active';
        $newData['browser_notified'] = 0;
        $newData['active']           = 1;
        $newData['added_on']         = date('Y-m-d H:i:s');

        // Recalculate alert_at
        $alertBefore = (int)($r['alert_before'] ?? 0);
        $reminderDateTime = $nextDate . ' ' . $r['reminder_time'];
        $alertAt = date('H:i:s', strtotime($reminderDateTime . " -{$alertBefore} minutes"));
        $newData['alert_at'] = $alertAt;

        $this->insert($newData);
    }
}
