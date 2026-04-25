<?php

namespace App\Services;

/**
 * Manages active sessions stored in the ssau_session database table.
 *
 * CI4 DatabaseHandler stores sessions with columns:
 *   id (session ID), ip_address, timestamp, data (serialized blob)
 *
 * The serialized data contains Shield's user_id key when a user is logged in.
 */
class SessionManagerService
{
    protected string $table = 'ssau_session';

    /**
     * Get all active sessions for a given user ID.
     *
     * @return list<array{session_id: string, ip_address: string, last_active: string, user_agent: string, is_current: bool}>
     */
    public function getUserSessions(int $userId, ?string $currentSessionId = null): array
    {
        $db   = db_connect();
        $rows = $db->table($this->table)->get()->getResultArray();

        $sessions = [];

        foreach ($rows as $row) {
            $data = $this->unserializeSession($row['data'] ?? '');

            if (empty($data) || ((int) ($data['user_id'] ?? 0)) !== $userId) {
                continue;
            }

            $sessions[] = [
                'session_id'  => $row['id'],
                'ip_address'  => $row['ip_address'] ?? '',
                'last_active' => $row['timestamp'] ?? '',
                'user_agent'  => $data['__ci_last_regenerate_user_agent']
                                 ?? $data['user_agent']
                                 ?? '',
                'is_current'  => $currentSessionId !== null && $row['id'] === $currentSessionId,
            ];
        }

        // Sort: current session first, then most recent
        usort($sessions, function ($a, $b) {
            if ($a['is_current']) return -1;
            if ($b['is_current']) return 1;
            return strcmp($b['last_active'], $a['last_active']);
        });

        return $sessions;
    }

    /**
     * Destroy a specific session by ID.
     *
     * @return bool True if a row was deleted.
     */
    public function destroySession(string $sessionId): bool
    {
        return db_connect()->table($this->table)
            ->where('id', $sessionId)
            ->delete() && db_connect()->affectedRows() > 0;
    }

    /**
     * Destroy all sessions for a user except the given session ID.
     *
     * @return int Number of sessions destroyed.
     */
    public function destroyOtherSessions(int $userId, string $keepSessionId): int
    {
        $sessions = $this->getUserSessions($userId);
        $count    = 0;

        foreach ($sessions as $session) {
            if ($session['session_id'] === $keepSessionId) {
                continue;
            }

            if ($this->destroySession($session['session_id'])) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Destroy ALL sessions for a user (admin force-logout).
     *
     * @return int Number of sessions destroyed.
     */
    public function destroyAllUserSessions(int $userId): int
    {
        $sessions = $this->getUserSessions($userId);
        $count    = 0;

        foreach ($sessions as $session) {
            if ($this->destroySession($session['session_id'])) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Unserialize PHP session data.
     *
     * PHP session data uses a custom serialization format, not standard serialize().
     */
    protected function unserializeSession(string $data): array
    {
        if ($data === '') {
            return [];
        }

        $result = [];

        // Try PHP's session_decode via a temporary handler
        $backup = $_SESSION ?? [];
        $_SESSION = [];

        // session_decode writes to $_SESSION
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_decode($data);
            $result = $_SESSION;
            $_SESSION = $backup;
        } else {
            // Manual parse: key|serialized_value
            $offset = 0;
            $len    = strlen($data);

            while ($offset < $len) {
                $pipe = strpos($data, '|', $offset);
                if ($pipe === false) break;

                $key = substr($data, $offset, $pipe - $offset);
                $offset = $pipe + 1;

                $value = @unserialize(substr($data, $offset), ['allowed_classes' => false]);
                if ($value === false && substr($data, $offset, 2) !== 'b:0;') {
                    // Find next key boundary
                    $next = strpos($data, '|', $offset);
                    if ($next !== false) {
                        // Backtrack to find separator
                        $semi = strrpos(substr($data, $offset, $next - $offset), ';');
                        if ($semi !== false) {
                            $offset += $semi + 1;
                        } else {
                            $offset = $next + 1;
                        }
                    } else {
                        break;
                    }
                    continue;
                }

                $serialized = serialize($value);
                $offset += strlen($serialized);

                $result[$key] = $value;
            }

            $_SESSION = $backup;
        }

        return $result;
    }
}
