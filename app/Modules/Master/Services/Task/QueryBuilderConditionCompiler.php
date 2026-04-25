<?php

namespace Modules\Master\Services\Task;

use CodeIgniter\Database\BaseConnection;

class QueryBuilderConditionCompiler
{
    public function __construct(protected BaseConnection $db) {}

    public function leadMatches(int $leadId, string $rulesJson): bool
    {
        $rules = json_decode($rulesJson, true);
        if (!is_array($rules) || empty($rules['rules']) || !is_array($rules['rules'])) {
            return false;
        }

        $b = $this->db->table('leads')->select('id')->where('id', $leadId);

        $this->applyGroup($b, $rules);

        return $b->get(1)->getNumRows() > 0;
    }

    protected function applyGroup($b, array $group): void
    {
        $cond  = strtoupper((string)($group['condition'] ?? 'AND'));
        $rules = $group['rules'] ?? [];

        $b->groupStart();

        $first = true;
        foreach ($rules as $r) {

            // nested group
            if (isset($r['rules']) && is_array($r['rules'])) {
                if (!$first) {
                    ($cond === 'OR') ? $b->orGroupStart() : $b->groupStart();
                }
                $this->applyGroup($b, $r);
                if (!$first) $b->groupEnd();
                $first = false;
                continue;
            }

            $this->applyRule($b, $r, $cond, $first);
            $first = false;
        }

        $b->groupEnd();
    }

    protected function applyRule($b, array $r, string $groupCond, bool $isFirstInGroup): void
    {
        $field = (string)($r['field'] ?? '');
        $op    = (string)($r['operator'] ?? 'equal');
        $value = $r['value'] ?? null;

        $isOr = ($groupCond === 'OR' && !$isFirstInGroup);
        $w    = $isOr ? 'orWhere' : 'where';

        // -------------------------
        // product_applied rule
        // -------------------------
        if ($field === 'product_applied') {

            $type = strtolower((string)$value);
            if (!in_array($type, ['panel','inverter','battery'], true)) {
                $b->where('1=0', null, false);
                return;
            }

            // Robust matching: contains keyword in product name
            // eg: "Solar Panel", "Panel", "Battery Storage", etc.
            $kw = '%' . $this->db->escapeLikeString($type) . '%';

            $statusFilter = " AND pr.status = 1 ";
            $postFilter   = ""; // keep all (you said simple)

            if ($op === 'equal') {
                $sql = "EXISTS (
                    SELECT 1
                    FROM tbl_lead_product_detail p
                    JOIN tbl_product pr ON pr.id = p.pid
                    WHERE p.lead_id = leads.id
                      AND LOWER(pr.name) LIKE " . $this->db->escape(strtolower($kw)) . "
                      {$statusFilter}
                      {$postFilter}
                )";
                $b->$w($sql, null, false);
                return;
            }

            if ($op === 'not_equal') {
                $sql = "NOT EXISTS (
                    SELECT 1
                    FROM tbl_lead_product_detail p
                    JOIN tbl_product pr ON pr.id = p.pid
                    WHERE p.lead_id = leads.id
                      AND LOWER(pr.name) LIKE " . $this->db->escape(strtolower($kw)) . "
                      {$statusFilter}
                      {$postFilter}
                )";
                $b->$w($sql, null, false);
                return;
            }

            $b->where('1=0', null, false);
            return;
        }

        // -------------------------
        // lead fields allow-list
        // -------------------------
        $allowed = ['lead_cat', 'rebate_applied'];
        if (!in_array($field, $allowed, true)) {
            $b->where('1=0', null, false);
            return;
        }

        switch ($op) {
            case 'equal':
                $b->$w($field, (string)$value);
                return;

            case 'not_equal':
                $isOr ? $b->orWhere($field . ' !=', (string)$value) : $b->where($field . ' !=', (string)$value);
                return;

            default:
                $b->where('1=0', null, false);
                return;
        }
    }
}
