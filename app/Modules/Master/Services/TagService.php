<?php

namespace Modules\Master\Services;

class TagService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Get all tags visible to a given user/role.
     * global + matching role-scoped + personal (own)
     */
    public function visibleTags(int $userId, int $roleId): array
    {
        $sql = "
            SELECT t.*
            FROM tbl_tags t
            WHERE t.is_active = 1
            AND (
                t.scope = 'global'
                OR (t.scope = 'role' AND EXISTS (
                    SELECT 1 FROM tbl_tag_visibility tv WHERE tv.tag_id = t.id AND tv.group_id = ?
                ))
                OR (t.scope = 'personal' AND t.created_by = ?)
            )
            ORDER BY t.sort_order ASC, t.name ASC
        ";

        return $this->db->query($sql, [$roleId, $userId])->getResultArray();
    }

    /**
     * Get tags applied to a specific lead (only those visible to user).
     */
    public function leadTags(int $leadId, int $userId, int $roleId): array
    {
        $sql = "
            SELECT t.*, lt.tagged_by, lt.created_at as tagged_at, u.alias_name as tagged_by_name
            FROM tbl_lead_tags lt
            INNER JOIN tbl_tags t ON t.id = lt.tag_id AND t.is_active = 1
            LEFT JOIN users_list u ON u.id = lt.tagged_by
            WHERE lt.lead_id = ?
            AND (
                t.scope = 'global'
                OR (t.scope = 'role' AND EXISTS (
                    SELECT 1 FROM tbl_tag_visibility tv WHERE tv.tag_id = t.id AND tv.group_id = ?
                ))
                OR (t.scope = 'personal' AND t.created_by = ?)
            )
            ORDER BY t.sort_order ASC, t.name ASC
        ";

        return $this->db->query($sql, [$leadId, $roleId, $userId])->getResultArray();
    }

    /**
     * Get tag IDs for a lead (lightweight, for list views).
     */
    public function leadTagIds(int $leadId): array
    {
        return array_column(
            $this->db->table('tbl_lead_tags')->select('tag_id')->where('lead_id', $leadId)->get()->getResultArray(),
            'tag_id'
        );
    }

    /**
     * Bulk fetch tags for multiple leads (for list view performance).
     * Returns [lead_id => [tag_id => tagRow, ...], ...]
     */
    public function bulkLeadTags(array $leadIds, int $userId, int $roleId): array
    {
        if (empty($leadIds)) return [];

        $placeholders = implode(',', array_fill(0, count($leadIds), '?'));
        $params = array_merge($leadIds, [$roleId, $userId]);

        $sql = "
            SELECT lt.lead_id, t.id, t.name, t.color, t.icon, t.scope
            FROM tbl_lead_tags lt
            INNER JOIN tbl_tags t ON t.id = lt.tag_id AND t.is_active = 1
            WHERE lt.lead_id IN ({$placeholders})
            AND (
                t.scope = 'global'
                OR (t.scope = 'role' AND EXISTS (
                    SELECT 1 FROM tbl_tag_visibility tv WHERE tv.tag_id = t.id AND tv.group_id = ?
                ))
                OR (t.scope = 'personal' AND t.created_by = ?)
            )
            ORDER BY t.sort_order ASC, t.name ASC
        ";

        $rows = $this->db->query($sql, $params)->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['lead_id']][] = $r;
        }
        return $map;
    }

    /**
     * Apply tags to a lead. $tagIds is array of tag IDs.
     */
    public function applyTags(int $leadId, array $tagIds, int $userId): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($tagIds as $tagId) {
            $tagId = (int)$tagId;
            if (!$tagId) continue;

            $exists = $this->db->table('tbl_lead_tags')
                ->where('lead_id', $leadId)
                ->where('tag_id', $tagId)
                ->countAllResults();

            if (!$exists) {
                $this->db->table('tbl_lead_tags')->insert([
                    'lead_id'    => $leadId,
                    'tag_id'     => $tagId,
                    'tagged_by'  => $userId,
                    'created_at' => $now,
                ]);
            }
        }
    }

    /**
     * Remove a tag from a lead.
     */
    public function removeTag(int $leadId, int $tagId): void
    {
        $this->db->table('tbl_lead_tags')->where('lead_id', $leadId)->where('tag_id', $tagId)->delete();
    }

    /**
     * Sync lead tags — set exact tag list (remove old, add new).
     */
    public function syncLeadTags(int $leadId, array $tagIds, int $userId): void
    {
        $current = $this->leadTagIds($leadId);
        $tagIds  = array_map('intval', array_filter($tagIds));

        // Remove tags not in new list
        $toRemove = array_diff($current, $tagIds);
        if ($toRemove) {
            $this->db->table('tbl_lead_tags')
                ->where('lead_id', $leadId)
                ->whereIn('tag_id', $toRemove)
                ->delete();
        }

        // Add new tags
        $toAdd = array_diff($tagIds, $current);
        $this->applyTags($leadId, $toAdd, $userId);
    }

    /**
     * Create a new tag (freeform). Returns tag ID.
     */
    public function createTag(string $name, int $userId, string $scope = 'personal', string $color = '#6366f1', ?string $icon = null): int
    {
        $name = trim($name);

        // Check if same-name tag exists for this scope/user
        $builder = $this->db->table('tbl_tags')->where('name', $name);
        if ($scope === 'personal') {
            $builder->where('created_by', $userId)->where('scope', 'personal');
        } else {
            $builder->whereIn('scope', ['global', 'role']);
        }
        $existing = $builder->get()->getRowArray();

        if ($existing) {
            return (int)$existing['id'];
        }

        $this->db->table('tbl_tags')->insert([
            'name'       => $name,
            'color'      => $color,
            'icon'       => $icon,
            'scope'      => $scope,
            'created_by' => $userId,
            'is_active'  => 1,
            'sort_order' => 99,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return (int)$this->db->insertID();
    }

    /**
     * Get all tags for admin management (no scope filter).
     */
    public function allTags(): array
    {
        return $this->db->table('tbl_tags t')
            ->select('t.*, u.alias_name as created_by_name')
            ->join('users_list u', 'u.id = t.created_by', 'left')
            ->orderBy('t.sort_order', 'ASC')
            ->orderBy('t.name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get role visibility for a tag.
     */
    public function tagRoles(int $tagId): array
    {
        return array_column(
            $this->db->table('tbl_tag_visibility')->select('group_id')->where('tag_id', $tagId)->get()->getResultArray(),
            'group_id'
        );
    }

    /**
     * Set role visibility for a tag.
     */
    public function syncTagRoles(int $tagId, array $groupIds): void
    {
        $this->db->table('tbl_tag_visibility')->where('tag_id', $tagId)->delete();
        foreach ($groupIds as $gid) {
            $this->db->table('tbl_tag_visibility')->insert(['tag_id' => $tagId, 'group_id' => (int)$gid]);
        }
    }
}
