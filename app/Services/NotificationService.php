<?php

namespace App\Services;

use Config\Firebase as FirebaseConfig;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\WebPushConfig;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Exception\MessagingException;
use Modules\Notification\Models\FcmTokenModel;
use Modules\Notification\Models\NotificationModel;

class NotificationService
{
    protected FirebaseConfig $config;
    protected FcmTokenModel $tokenModel;
    protected NotificationModel $notifModel;
    protected $messaging = null;

    public function __construct()
    {
        $this->config     = config('Firebase');
        $this->tokenModel = new FcmTokenModel();
        $this->notifModel = new NotificationModel();
    }

    /**
     * Get Firebase Messaging instance (lazy-loaded).
     */
    protected function messaging()
    {
        if ($this->messaging === null) {
            $factory = (new Factory)->withServiceAccount($this->config->serviceAccountPath);
            $this->messaging = $factory->createMessaging();
        }
        return $this->messaging;
    }

    /**
     * Send notification to a single user.
     */
    public function send(
        int     $userId,
        string  $title,
        string  $body,
        string  $type = 'general',
        ?int    $referenceId = null,
        ?string $referenceType = null,
        array   $extraData = []
    ): bool {
        // Store in DB (in-app notification)
        $this->storeNotification($userId, $title, $body, $type, $referenceId, $referenceType, $extraData);

        // Send push via FCM
        $tokens = $this->tokenModel->getActiveTokens($userId);
        if (empty($tokens)) {
            return false;
        }

        $clickUrl = $this->buildClickUrl($type, $referenceId, $referenceType, $extraData);
        $data = array_merge([
            'type'           => $type,
            'reference_id'   => (string) ($referenceId ?? ''),
            'reference_type' => (string) ($referenceType ?? ''),
            'click_url'      => $clickUrl,
        ], $extraData);

        return $this->sendToTokens($tokens, $title, $body, $data);
    }

    /**
     * Send notification to multiple users.
     */
    public function sendToMany(
        array   $userIds,
        string  $title,
        string  $body,
        string  $type = 'general',
        ?int    $referenceId = null,
        ?string $referenceType = null,
        array   $extraData = []
    ): bool {
        foreach ($userIds as $userId) {
            $this->send($userId, $title, $body, $type, $referenceId, $referenceType, $extraData);
        }
        return true;
    }

    /**
     * Send notification to all users in a group/role.
     */
    public function sendToGroup(
        string  $group,
        string  $title,
        string  $body,
        string  $type = 'general',
        ?int    $referenceId = null,
        ?string $referenceType = null,
        array   $extraData = []
    ): bool {
        $db = db_connect();
        $userIds = $db->table('auth_groups_users')
            ->select('user_id')
            ->where('group', $group)
            ->get()
            ->getResultArray();

        $ids = array_column($userIds, 'user_id');
        if (empty($ids)) {
            return false;
        }

        return $this->sendToMany($ids, $title, $body, $type, $referenceId, $referenceType, $extraData);
    }

    /**
     * Send push notification to FCM tokens.
     */
    protected function sendToTokens(array $tokens, string $title, string $body, array $data = []): bool
    {
        try {
            $notification = Notification::create($title, $body)
                ->withImageUrl(base_url($this->config->defaultIcon));

            $webPush = WebPushConfig::fromArray([
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                    'icon'  => base_url($this->config->defaultIcon),
                ],
                'fcm_options' => [
                    'link' => $data['click_url'] ?? base_url('dashboard'),
                ],
            ]);

            $message = CloudMessage::new()
                ->withNotification($notification)
                ->withWebPushConfig($webPush)
                ->withData(array_map('strval', $data));

            $report = $this->messaging()->sendMulticast($message, $tokens);

            // Remove invalid/unknown tokens
            foreach ($report->invalidTokens() as $token) {
                $this->tokenModel->deactivateToken($token);
            }
            foreach ($report->unknownTokens() as $token) {
                $this->tokenModel->deactivateToken($token);
            }

            return $report->successes()->count() > 0;
        } catch (\Throwable $e) {
            log_message('error', 'FCM send failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Store notification in database for in-app display.
     */
    protected function storeNotification(
        int     $userId,
        string  $title,
        string  $body,
        string  $type,
        ?int    $referenceId,
        ?string $referenceType,
        array   $extraData
    ): void {
        $this->notifModel->insert([
            'user_id'        => $userId,
            'title'          => $title,
            'body'           => $body,
            'type'           => $type,
            'reference_id'   => $referenceId,
            'reference_type' => $referenceType,
            'data_json'      => !empty($extraData) ? json_encode($extraData) : null,
            'is_read'        => 0,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Build click URL based on notification type.
     */
    protected function buildClickUrl(string $type, ?int $referenceId, ?string $referenceType, array $extra): string
    {
        $base = $this->config->clickBaseUrl;

        // Custom URL from extra data takes priority
        if (!empty($extra['url'])) {
            return $base . '/' . ltrim($extra['url'], '/');
        }

        // Auto-generate URL based on type
        return match ($type) {
            'lead_assigned', 'lead_status_changed' => $base . '/salesform/' . $referenceId,
            'follow_up'         => $base . '/follow-up',
            'task_assigned'     => $base . '/tasks',
            'stc_expiry'        => $base . '/dashboard?board=stc-expiry',
            'rebate_expiry'     => $base . '/dashboard?board=rebate-expiry',
            'complaint'         => $base . '/complaints/' . $referenceId,
            'payment_received'  => $base . '/salesform/' . $referenceId,
            'document_uploaded' => $base . '/salesform/image-gallery/' . $referenceId,
            'quotation'         => $base . '/salesform/' . $referenceId,
            default             => $base . '/dashboard',
        };
    }
}
