<?php

namespace Modules\Master\Services;

use Modules\Master\Models\SalesformAccess\SalesformAccessConditionModel;

class SalesformAccessPolicy
{
    protected SalesformAccessConditionModel $conditionModel;

    public function __construct(
        protected SalesformAccessService $base,
        protected ?array $lead = null
    ) {
        $this->conditionModel = new SalesformAccessConditionModel();
    }

    /* =======================
     * SECTION ACCESS
     * ======================= */

    public function sectionLevel(string $sectionKey): int
    {
        $perm = $this->base->level('section', $sectionKey);

        $perm = $this->applyConditions('section', $sectionKey, $perm);

        return $perm;
    }

    public function canReadSection(string $sectionKey): bool
    {
        return $this->sectionLevel($sectionKey) >= 1;
    }

    public function canWriteSection(string $sectionKey): bool
    {
        if ($this->sectionLevel($sectionKey) !== 2) {
            return false;
        }

        // Once quotation is approved, lock these sections for most roles
        if ($this->isSectionLockedByApproval($sectionKey)) {
            return false;
        }

        return true;
    }

    /**
     * After quotation approval, certain sections become readonly.
     * Only superadmin can override this lock.
     */
    protected function isSectionLockedByApproval(string $sectionKey): bool
    {
        $lockedSections = [
            'customer_detail',
            'consent',
            'electricity_detail',
            'system_specification',
            'installation_detail',
        ];

        if (!in_array($sectionKey, $lockedSections, true)) {
            return false;
        }

        $quotStatus = $this->lead['quotation_status'] ?? '';
        if ($quotStatus !== 'approved') {
            return false;
        }

        // Only superadmin can still edit after approval
        $userGroup = $this->base->getUserGroup();
        if ($userGroup === 'superadmin') {
            return false;
        }

        return true;
    }

    /* =======================
     * ACTION ACCESS
     * ======================= */

    public function actionLevel(string $actionKey): int
	{
		$perm = $this->base->level('action', $actionKey);

		// ✅ allow upgrade/downgrade/deny
		$perm = $this->applyConditions('action', $actionKey, $perm);

		return $perm;
	}

    public function canDoAction(string $actionKey): bool
    {
        return $this->actionLevel($actionKey) === 2;
    }

    /* =======================
     * CONDITION ENGINE
     * ======================= */

    protected function applyConditions(string $type, string $key, int $perm): int
	{
		if (!$this->lead) return $perm;

		$resourceId = $this->base->resourceId($type, $key);
		if (!$resourceId) return $perm;

		$conditions = $this->conditionModel
			->where('resource_id', $resourceId)
			->where('is_enabled', 1)
			->orderBy('sort_order', 'ASC')
			->orderBy('id', 'ASC')
			->findAll();

		foreach ($conditions as $cond) {
			$effect = $this->evaluateCondition($cond); // allow|readonly|deny|force_allow

			if ($effect === 'deny') {
				return 0; // strongest
			}

			if ($effect === 'force_allow') {
				$perm = 2; // 🔥 upgrade to WRITE
			}

			if ($effect === 'readonly' && $perm === 2) {
				$perm = 1; // downgrade only if writable
			}
		}

		return $perm;
	}

    /**
     * Evaluate a single condition row
     * Returns allow|readonly|deny
     */
    protected function evaluateCondition(array $cond): string
    {
        // ✅ New column
        $field = $cond['condition_field'] ?? '';

        // ✅ Backward compatible: old rows used condition_key as field
        if (!$field) {
            $field = $cond['condition_key'] ?? '';
        }

        $operator = (string)($cond['condition_operator'] ?? '=');
        $expected = $cond['condition_value'] ?? null;

        if ($field === '') return 'allow';

        $current = $this->lead[$field] ?? null;

        $match = $this->compare($current, $operator, $expected);

        if (!$match) return 'allow';

        // Determine effect from config_json
        $effect = null;
        if (!empty($cond['config_json'])) {
            $cfg = json_decode($cond['config_json'], true);
            if (is_array($cfg) && !empty($cfg['effect'])) {
                $effect = strtolower((string)$cfg['effect']);
            }
        }

        // Validate effect
        if (in_array($effect, ['allow','readonly','deny','force_allow'], true)) {
			return $effect;
		}

        // Default: readonly when condition matches
        return 'readonly';
    }

    /**
     * Operator comparison engine
     */
    protected function compare($current, string $operator, $expected): bool
    {
        $op = strtolower(trim($operator));

        // Normalize for string comparisons
        $curStr = $this->toString($current);
        $expStr = $this->toString($expected);

        switch ($op) {
            case '=':
            case '==':
                return $curStr === $expStr;

            case '!=':
            case '<>':
                return $curStr !== $expStr;

            case 'in':
                $arr = $this->csvToArray($expected);
                return in_array($curStr, $arr, true);

            case 'not_in':
                $arr = $this->csvToArray($expected);
                return !in_array($curStr, $arr, true);

            case 'contains':
                if ($curStr === '' || $expStr === '') return false;
                return mb_stripos($curStr, $expStr) !== false;

            case 'starts_with':
                if ($curStr === '' || $expStr === '') return false;
                return mb_stripos($curStr, $expStr) === 0;

            case 'ends_with':
                if ($curStr === '' || $expStr === '') return false;
                $len = mb_strlen($expStr);
                if ($len === 0) return false;
                return mb_substr($curStr, -$len) === $expStr;

            case '>':
            case '<':
            case '>=':
            case '<=':
                // numeric compare if possible
                if (!is_numeric($current) || !is_numeric($expected)) return false;
                $c = (float)$current;
                $e = (float)$expected;

                return match ($op) {
                    '>'  => $c > $e,
                    '<'  => $c < $e,
                    '>=' => $c >= $e,
                    '<=' => $c <= $e,
                };

            case 'empty':
                return $this->isEmpty($current);

            case 'not_empty':
                return !$this->isEmpty($current);
        }

        return false;
    }

    protected function isEmpty($v): bool
    {
        if (is_array($v)) return count($v) === 0;
        return $v === null || (is_string($v) && trim($v) === '') || $v === false;
    }

    protected function toString($v): string
    {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? '1' : '0';
        if (is_scalar($v)) return trim((string)$v);
        return trim(json_encode($v));
    }

    /**
     * Convert "a, b, c" to ['a','b','c'] with trimming (string compare).
     */
    protected function csvToArray($v): array
    {
        if (is_array($v)) {
            return array_values(array_filter(array_map(fn($x) => $this->toString($x), $v), fn($x) => $x !== ''));
        }

        $s = $this->toString($v);
        if ($s === '') return [];

        $parts = array_map('trim', explode(',', $s));
        $parts = array_values(array_filter($parts, fn($x) => $x !== ''));

        return $parts;
    }
}
