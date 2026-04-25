<?php

namespace App\Services\Automation\Actions;

class CreateNotificationAction
{
    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $title   = trim($config['title'] ?? 'Automation Notification');
        $message = trim($config['message'] ?? '');
        $userId  = (int)($config['notify_user_id'] ?? $context['user_id'] ?? 0);

        if (!$message) {
            return ['message' => 'No notification message.'];
        }

        // Replace simple placeholders in message
        $replacements = [
            '{lead_id}'   => $leadId,
            '{name}'      => trim(($leadData['first_name'] ?? '') . ' ' . ($leadData['last_name'] ?? '')),
            '{phone}'     => $leadData['phone_no'] ?? '',
            '{email}'     => $leadData['email'] ?? '',
        ];
        $message = str_replace(array_keys($replacements), array_values($replacements), $message);
        $title   = str_replace(array_keys($replacements), array_values($replacements), $title);

        $db = db_connect();

        // Determine recipients
        $recipients = [];
        $notifyType = $config['notify'] ?? 'user'; // user, role, sales_rep, creator

        if ($notifyType === 'sales_rep') {
            $recipients[] = (int)($leadData['sales_rep_id'] ?? 0);
        } elseif ($notifyType === 'creator') {
            $recipients[] = (int)($leadData['created_by'] ?? 0);
        } elseif ($notifyType === 'user' && $userId) {
            $recipients[] = $userId;
        }

        $recipients = array_filter($recipients);
        if (empty($recipients)) {
            return ['message' => 'No recipients for notification.'];
        }

        $now = date('Y-m-d H:i:s');
        foreach ($recipients as $uid) {
            $db->table('tbl_notifications')->insert([
                'user_id'    => $uid,
                'lead_id'    => $leadId,
                'title'      => $title,
                'message'    => $message,
                'is_read'    => 0,
                'created_at' => $now,
            ]);
        }

        return ['message' => 'Notification sent to ' . count($recipients) . ' user(s).'];
    }
}
