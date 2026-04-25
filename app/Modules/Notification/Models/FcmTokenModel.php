<?php

namespace Modules\Notification\Models;

use CodeIgniter\Model;

class FcmTokenModel extends Model
{
    protected $table         = 'fcm_tokens';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'token', 'device_info', 'is_active'];
    protected $useTimestamps = true;

    /**
     * Save or update a user's FCM token.
     */
    public function saveToken(int $userId, string $token, ?string $deviceInfo = null): void
    {
        $existing = $this->where('token', $token)->first();

        if ($existing) {
            $this->update($existing['id'], [
                'user_id'     => $userId,
                'device_info' => $deviceInfo,
                'is_active'   => 1,
            ]);
        } else {
            $this->insert([
                'user_id'     => $userId,
                'token'       => $token,
                'device_info' => $deviceInfo,
                'is_active'   => 1,
            ]);
        }
    }

    /**
     * Get all active FCM tokens for a user.
     */
    public function getActiveTokens(int $userId): array
    {
        $rows = $this->where('user_id', $userId)
            ->where('is_active', 1)
            ->findAll();

        return array_column($rows, 'token');
    }

    /**
     * Deactivate an invalid token.
     */
    public function deactivateToken(string $token): void
    {
        $this->where('token', $token)->set(['is_active' => 0])->update();
    }

    /**
     * Remove all tokens for a user (on logout).
     */
    public function removeUserTokens(int $userId): void
    {
        $this->where('user_id', $userId)->delete();
    }
}
