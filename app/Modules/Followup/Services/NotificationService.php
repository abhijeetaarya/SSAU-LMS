<?php

namespace Modules\Followup\Services;

use Modules\Followup\Models\NotificationModel;

class NotificationService
{
    public function __construct(protected NotificationModel $noti) {}

    public function push(array $data): bool
    {
        $now = date('Y-m-d H:i:s');

        $row = [
            'user_id'    => (int)$data['user_id'],
            'type'       => (string)$data['type'],
            'title'      => (string)$data['title'],
            'message'    => (string)$data['message'],
            'ref_type'   => $data['ref_type'] ?? null,
            'ref_id'     => $data['ref_id'] ?? null,
            'dedupe_key' => $data['dedupe_key'] ?? null,
            'is_read'    => 0,
            'created_on' => $now,
        ];

        try {
            $this->noti->insert($row);
            return true;
        } catch (\Throwable $e) {
            // duplicate dedupe_key -> ignore
            return false;
        }
    }
}
