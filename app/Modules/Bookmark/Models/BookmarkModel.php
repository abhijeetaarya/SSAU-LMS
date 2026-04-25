<?php

namespace Modules\Bookmark\Models;

use CodeIgniter\Model;

class BookmarkModel extends Model
{
    protected $table         = 'user_bookmarks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'title', 'url', 'icon', 'sort_order', 'created_at'];
    protected $useTimestamps = false;

    private const MAX_BOOKMARKS = 15;

    /**
     * Get all bookmarks for a user, sorted by sort_order.
     */
    public function getForUser(int $userId): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    /**
     * Check if a URL is already bookmarked by the user.
     */
    public function isBookmarked(int $userId, string $url): ?array
    {
        return $this->where('user_id', $userId)
            ->where('url', $url)
            ->first();
    }

    /**
     * Add a bookmark. Returns false if max limit reached.
     */
    public function addBookmark(int $userId, string $title, string $url, ?string $icon = null): bool
    {
        // Check max limit
        $count = $this->where('user_id', $userId)->countAllResults();
        if ($count >= self::MAX_BOOKMARKS) {
            return false;
        }

        // Check duplicate
        if ($this->isBookmarked($userId, $url)) {
            return true; // Already bookmarked
        }

        $maxOrder = $this->where('user_id', $userId)->selectMax('sort_order')->first();
        $nextOrder = ($maxOrder['sort_order'] ?? 0) + 1;

        $this->insert([
            'user_id'    => $userId,
            'title'      => $title,
            'url'        => $url,
            'icon'       => $icon ?? 'fas fa-star',
            'sort_order' => $nextOrder,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    /**
     * Remove a bookmark.
     */
    public function removeBookmark(int $userId, int $bookmarkId): bool
    {
        return $this->where('id', $bookmarkId)
            ->where('user_id', $userId)
            ->delete() > 0;
    }

    /**
     * Remove bookmark by URL.
     */
    public function removeByUrl(int $userId, string $url): bool
    {
        return $this->where('user_id', $userId)
            ->where('url', $url)
            ->delete() > 0;
    }

    /**
     * Update bookmark title.
     */
    public function renameBookmark(int $userId, int $bookmarkId, string $title): bool
    {
        return $this->where('id', $bookmarkId)
            ->where('user_id', $userId)
            ->set(['title' => $title])
            ->update();
    }

    /**
     * Save sort order.
     */
    public function saveSortOrder(int $userId, array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            $this->where('id', (int) $id)
                ->where('user_id', $userId)
                ->set(['sort_order' => $index])
                ->update();
        }
    }
}
