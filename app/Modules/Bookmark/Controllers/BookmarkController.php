<?php

namespace Modules\Bookmark\Controllers;

use App\Controllers\BaseController;
use Modules\Bookmark\Models\BookmarkModel;

class BookmarkController extends BaseController
{
    protected BookmarkModel $bookmarkModel;

    public function __construct()
    {
        $this->bookmarkModel = new BookmarkModel();
    }

    /**
     * AJAX: Get all bookmarks for the current user.
     */
    public function list()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $bookmarks = $this->bookmarkModel->getForUser($this->currentUser->id);

        return $this->jsonResponse([
            'error'     => 'No',
            'bookmarks' => $bookmarks,
        ]);
    }

    /**
     * AJAX: Check if the current URL is bookmarked.
     */
    public function check()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $url = $this->request->getGet('url') ?? '';
        $bookmark = $this->bookmarkModel->isBookmarked($this->currentUser->id, $url);

        return $this->jsonResponse([
            'error'        => 'No',
            'is_bookmarked' => $bookmark !== null,
            'bookmark_id'  => $bookmark['id'] ?? null,
        ]);
    }

    /**
     * AJAX: Toggle bookmark (add or remove).
     */
    public function toggle()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $url   = trim($this->request->getPost('url') ?? '');
        $title = trim($this->request->getPost('title') ?? '');
        $icon  = trim($this->request->getPost('icon') ?? '') ?: null;

        if (empty($url) || empty($title)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'URL and title are required'], 422);
        }

        $userId   = $this->currentUser->id;
        $existing = $this->bookmarkModel->isBookmarked($userId, $url);

        if ($existing) {
            // Remove
            $this->bookmarkModel->removeBookmark($userId, $existing['id']);
            return $this->jsonResponse([
                'error'        => 'No',
                'action'       => 'removed',
                'message'      => 'Bookmark removed',
                'is_bookmarked' => false,
            ]);
        }

        // Add
        $added = $this->bookmarkModel->addBookmark($userId, $title, $url, $icon);
        if (!$added) {
            return $this->jsonResponse([
                'error'   => 'Yes',
                'message' => 'Maximum bookmarks limit reached (15). Remove some to add new ones.',
            ], 422);
        }

        return $this->jsonResponse([
            'error'        => 'No',
            'action'       => 'added',
            'message'      => 'Page bookmarked',
            'is_bookmarked' => true,
        ]);
    }

    /**
     * AJAX: Remove a bookmark by ID.
     */
    public function remove()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id = (int) $this->request->getPost('id');
        if ($id > 0) {
            $this->bookmarkModel->removeBookmark($this->currentUser->id, $id);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Bookmark removed']);
    }

    /**
     * AJAX: Rename a bookmark.
     */
    public function rename()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $id    = (int) $this->request->getPost('id');
        $title = trim($this->request->getPost('title') ?? '');

        if ($id <= 0 || empty($title)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid data'], 422);
        }

        $this->bookmarkModel->renameBookmark($this->currentUser->id, $id, $title);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Bookmark renamed']);
    }

    /**
     * AJAX: Save drag-and-drop sort order.
     */
    public function saveSort()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $orderedIds = $this->request->getPost('order') ?? [];
        if (!empty($orderedIds)) {
            $this->bookmarkModel->saveSortOrder($this->currentUser->id, $orderedIds);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Order saved']);
    }
}
