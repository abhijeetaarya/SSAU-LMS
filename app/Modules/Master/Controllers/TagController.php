<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;
use Modules\Master\Services\TagService;

class TagController extends BaseController
{
    protected function tagService(): TagService
    {
        return new TagService();
    }

    /**
     * GET /master/tags — Tag management page
     */
    public function index()
    {
        $this->data['title'] = 'Tag Management';
        $this->data['tags']  = $this->tagService()->allTags();
        $this->data['roleList'] = db_connect()->table('groups')->select('id, name')->orderBy('name')->get()->getResultArray();

        // Tag visibility map
        $visMap = [];
        foreach ($this->data['tags'] as $t) {
            if ($t['scope'] === 'role') {
                $visMap[(int)$t['id']] = $this->tagService()->tagRoles((int)$t['id']);
            }
        }
        $this->data['visMap'] = $visMap;

        return view('\Modules\Master\Views\tags\index', $this->data);
    }

    /**
     * POST /master/tags/save — Create or update a tag
     */
    public function save()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $id    = (int)$this->request->getPost('id');
        $name  = trim($this->request->getPost('name') ?? '');
        $color = trim($this->request->getPost('color') ?? '#6366f1');
        $icon  = trim($this->request->getPost('icon') ?? '') ?: null;
        $scope = $this->request->getPost('scope') ?? 'global';
        $roles = $this->request->getPost('roles') ?? [];

        if (!$name) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Tag name is required.']);
        }
        if (!in_array($scope, ['global', 'role', 'personal'], true)) {
            $scope = 'global';
        }

        $db   = db_connect();
        $data = [
            'name'       => $name,
            'color'      => $color,
            'icon'       => $icon,
            'scope'      => $scope,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($id) {
            $db->table('tbl_tags')->where('id', $id)->update($data);
            $msg = 'Tag updated.';
        } else {
            $data['created_by'] = (int)user_id();
            $data['is_active']  = 1;
            $data['sort_order'] = 99;
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('tbl_tags')->insert($data);
            $id  = (int)$db->insertID();
            $msg = 'Tag created.';
        }

        // Sync role visibility
        if ($scope === 'role' && is_array($roles)) {
            $groupIds = [];
            foreach ($roles as $roleName) {
                $g = $db->table('groups')->where('name', $roleName)->get()->getRowArray();
                if ($g) $groupIds[] = (int)$g['id'];
            }
            $this->tagService()->syncTagRoles($id, $groupIds);
        } elseif ($scope !== 'role') {
            // Clear any role visibility if scope changed
            $db->table('tbl_tag_visibility')->where('tag_id', $id)->delete();
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg, 'id' => $id]);
    }

    /**
     * POST /master/tags/delete
     */
    public function delete()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        $db = db_connect();
        $db->table('tbl_lead_tags')->where('tag_id', $id)->delete();
        $db->table('tbl_tag_visibility')->where('tag_id', $id)->delete();
        $db->table('tbl_tags')->where('id', $id)->delete();
        return $this->jsonResponse(['error' => 'No', 'message' => 'Tag deleted.']);
    }

    /**
     * POST /master/tags/toggle-status
     */
    public function toggleStatus()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id  = (int)$this->request->getPost('id');
        $row = db_connect()->table('tbl_tags')->select('is_active')->where('id', $id)->get()->getRowArray();
        $new = ((int)($row['is_active'] ?? 0)) ? 0 : 1;
        db_connect()->table('tbl_tags')->where('id', $id)->update(['is_active' => $new]);
        return $this->jsonResponse(['error' => 'No', 'message' => $new ? 'Activated.' : 'Deactivated.']);
    }

    /**
     * POST /master/tags/update-sort
     */
    public function updateSort()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $order = $this->request->getPost('order') ?? [];
        $db = db_connect();
        foreach ($order as $i => $id) {
            $db->table('tbl_tags')->where('id', (int)$id)->update(['sort_order' => $i + 1]);
        }
        return $this->jsonResponse(['error' => 'No', 'message' => 'Sort updated.']);
    }

    // ─── API endpoints for salesform/leads ───

    /**
     * GET /master/tags/visible — tags visible to current user
     */
    public function visibleTags()
    {
        $userId = (int)user_id();
        $roleId = (int)user_group_id($this->userGroup);
        $tags   = $this->tagService()->visibleTags($userId, $roleId);
        return $this->response->setJSON($tags);
    }

    /**
     * GET /master/tags/lead-tags?lead_id=X
     */
    public function getLeadTags()
    {
        $leadId = (int)$this->request->getGet('lead_id');
        $userId = (int)user_id();
        $roleId = (int)user_group_id($this->userGroup);
        $tags   = $this->tagService()->leadTags($leadId, $userId, $roleId);
        return $this->response->setJSON($tags);
    }

    /**
     * POST /master/tags/apply — apply tags to a lead
     * Expects: lead_id, tag_ids[] (array of IDs)
     */
    public function applyTags()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $leadId = (int)$this->request->getPost('lead_id');
        $tagIds = $this->request->getPost('tag_ids') ?? [];
        $userId = (int)user_id();
        $this->tagService()->syncLeadTags($leadId, $tagIds, $userId);

        // Fire automation for newly added tags
        try {
            foreach ($tagIds as $tid) {
                \App\Services\Automation\AutomationEngine::trigger('tag.added', $leadId, ['tag_id' => (int)$tid, 'user_id' => $userId]);
            }
        } catch (\Throwable $e) { log_message('error', 'Automation tag error: ' . $e->getMessage()); }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Tags updated.']);
    }

    /**
     * POST /master/tags/remove — remove a single tag from lead
     */
    public function removeTag()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $leadId = (int)$this->request->getPost('lead_id');
        $tagId  = (int)$this->request->getPost('tag_id');
        $this->tagService()->removeTag($leadId, $tagId);

        try { \App\Services\Automation\AutomationEngine::trigger('tag.removed', $leadId, ['tag_id' => $tagId, 'user_id' => (int)user_id()]); } catch (\Throwable $e) {}

        return $this->jsonResponse(['error' => 'No', 'message' => 'Tag removed.']);
    }

    /**
     * POST /master/tags/create-quick — freeform tag creation from salesform
     * Expects: name, lead_id (optional, to auto-apply)
     */
    public function createQuick()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $name   = trim($this->request->getPost('name') ?? '');
        $leadId = (int)$this->request->getPost('lead_id');
        $userId = (int)user_id();

        if (!$name) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Tag name required.']);
        }

        $tagId = $this->tagService()->createTag($name, $userId, 'personal');

        // Auto-apply to lead if provided
        if ($leadId) {
            $this->tagService()->applyTags($leadId, [$tagId], $userId);
        }

        $tag = db_connect()->table('tbl_tags')->where('id', $tagId)->get()->getRowArray();
        return $this->jsonResponse(['error' => 'No', 'message' => 'Tag created.', 'tag' => $tag]);
    }
}
