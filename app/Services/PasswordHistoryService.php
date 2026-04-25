<?php

namespace App\Services;

/**
 * Tracks password history and prevents reuse of recent passwords.
 */
class PasswordHistoryService
{
    /** Number of past passwords to check against. */
    protected int $historyDepth = 5;

    /**
     * Check if a plaintext password matches any of the user's recent passwords.
     *
     * @return bool True if the password was recently used (should be rejected).
     */
    public function wasRecentlyUsed(int $userId, string $newPassword): bool
    {
        $rows = db_connect()->table('password_history')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit($this->historyDepth)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            if (password_verify($newPassword, $row['password_hash'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Store the current password hash in history before changing it.
     */
    public function record(int $userId, string $passwordHash): void
    {
        $db = db_connect();

        $db->table('password_history')->insert([
            'user_id'       => $userId,
            'password_hash' => $passwordHash,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        // Prune old entries beyond the history depth
        $count = (int) $db->table('password_history')
            ->where('user_id', $userId)
            ->countAllResults();

        if ($count > $this->historyDepth) {
            $keep = $db->table('password_history')
                ->select('id')
                ->where('user_id', $userId)
                ->orderBy('created_at', 'DESC')
                ->limit($this->historyDepth)
                ->get()
                ->getResultArray();

            $keepIds = array_column($keep, 'id');

            $db->table('password_history')
                ->where('user_id', $userId)
                ->whereNotIn('id', $keepIds)
                ->delete();
        }
    }
}
