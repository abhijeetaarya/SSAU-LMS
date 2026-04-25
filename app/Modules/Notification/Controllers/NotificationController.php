<?php

namespace Modules\Notification\Controllers;

use App\Controllers\BaseController;
use Modules\Notification\Models\FcmTokenModel;
use Modules\Notification\Models\NotificationModel;

class NotificationController extends BaseController
{
    protected FcmTokenModel $tokenModel;
    protected NotificationModel $notifModel;

    public function __construct()
    {
        $this->tokenModel = new FcmTokenModel();
        $this->notifModel = new NotificationModel();
    }

    /**
     * AJAX: Register FCM token for the current user.
     */
    public function registerToken()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $token      = $this->request->getPost('token');
        $deviceInfo = $this->request->getPost('device_info') ?? $this->request->getUserAgent()->getAgentString();

        if (empty($token)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Token is required'], 422);
        }

        $this->tokenModel->saveToken($this->currentUser->id, $token, $deviceInfo);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Token registered']);
    }

    /**
     * AJAX: Unregister FCM token (on logout or permission revoke).
     */
    public function unregisterToken()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $token = $this->request->getPost('token');

        if (!empty($token)) {
            $this->tokenModel->deactivateToken($token);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Token removed']);
    }

    /**
     * AJAX: Get notifications for the current user.
     */
    public function list()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $limit  = (int) ($this->request->getGet('limit') ?? 20);
        $offset = (int) ($this->request->getGet('offset') ?? 0);

        $notifications = $this->notifModel->getForUser($this->currentUser->id, $limit, $offset);
        $unreadCount   = $this->notifModel->unreadCount($this->currentUser->id);

        return $this->jsonResponse([
            'error'        => 'No',
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * AJAX: Get unread count only (for badge updates).
     */
    public function unreadCount()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $count = $this->notifModel->unreadCount($this->currentUser->id);

        return $this->jsonResponse([
            'error'        => 'No',
            'unread_count' => $count,
        ]);
    }

    /**
     * AJAX: Mark a single notification as read.
     */
    public function markRead()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');
        if ($id > 0) {
            $this->notifModel->markRead($id, $this->currentUser->id);
        }

        return $this->jsonResponse(['error' => 'No']);
    }

    /**
     * AJAX: Mark all notifications as read.
     */
    public function markAllRead()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $this->notifModel->markAllRead($this->currentUser->id);

        return $this->jsonResponse(['error' => 'No']);
    }
}
