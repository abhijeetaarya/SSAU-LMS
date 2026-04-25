<?php

namespace App\Services\Automation;

class ConditionEvaluator
{
    /**
     * Evaluate a condition group against lead data.
     *
     * @param array $condGroup  {condition: "AND"|"OR", rules: [...]}
     * @param array $leadData   Flat key-value of lead fields
     * @param array $context    Extra context (old values, tags, etc.)
     * @return bool
     */
    public function evaluate(array $condGroup, array $leadData, array $context = []): bool
    {
        $rules = $condGroup['rules'] ?? [];
        if (empty($rules)) return true; // No conditions = always pass

        $condition = strtoupper($condGroup['condition'] ?? 'AND');
        $results = [];

        foreach ($rules as $rule) {
            // Nested group
            if (!empty($rule['rules'])) {
                $results[] = $this->evaluate($rule, $leadData, $context);
                continue;
            }

            $results[] = $this->evaluateRule($rule, $leadData, $context);
        }

        if ($condition === 'OR') {
            return in_array(true, $results, true);
        }

        // AND — all must be true
        return !in_array(false, $results, true);
    }

    protected function evaluateRule(array $rule, array $leadData, array $context): bool
    {
        $field    = $rule['field'] ?? '';
        $operator = strtolower(trim($rule['operator'] ?? ''));
        $expected = $rule['value'] ?? null;

        if ($field === '' || $operator === '') return true;

        // Special field: tags
        if ($field === 'tags') {
            return $this->evaluateTagRule($operator, $expected, $context['tags'] ?? []);
        }

        // Special field: trigger context (old_value, new_value)
        if (str_starts_with($field, 'trigger.')) {
            $ctxKey = str_replace('trigger.', '', $field);
            $current = $context[$ctxKey] ?? null;
        } else {
            $current = $leadData[$field] ?? null;
        }

        return $this->compare($current, $operator, $expected);
    }

    protected function evaluateTagRule(string $operator, $expected, array $leadTagNames): bool
    {
        $expectedTags = is_array($expected) ? $expected : [$expected];
        $expectedTags = array_map('strtolower', array_map('trim', $expectedTags));
        $leadTagNames = array_map('strtolower', $leadTagNames);

        return match($operator) {
            'has', 'contains', 'in' => !empty(array_intersect($expectedTags, $leadTagNames)),
            'not_has', 'not_contains', 'not_in' => empty(array_intersect($expectedTags, $leadTagNames)),
            'has_any' => !empty($leadTagNames),
            'has_none' => empty($leadTagNames),
            default => true,
        };
    }

    protected function compare($current, string $operator, $expected): bool
    {
        $curStr = $this->toString($current);
        $expStr = $this->toString($expected);

        return match($operator) {
            '=', 'equal', 'equals' => $curStr === $expStr,
            '!=', 'not_equal' => $curStr !== $expStr,
            'contains', 'like' => $curStr !== '' && $expStr !== '' && mb_stripos($curStr, $expStr) !== false,
            'not_contains' => $curStr === '' || $expStr === '' || mb_stripos($curStr, $expStr) === false,
            'starts_with' => str_starts_with(strtolower($curStr), strtolower($expStr)),
            'ends_with' => str_ends_with(strtolower($curStr), strtolower($expStr)),
            'in' => in_array($curStr, $this->toArray($expected), true),
            'not_in' => !in_array($curStr, $this->toArray($expected), true),
            '>', 'greater' => is_numeric($current) && is_numeric($expected) && (float)$current > (float)$expected,
            '<', 'less' => is_numeric($current) && is_numeric($expected) && (float)$current < (float)$expected,
            '>=', 'greater_equal' => is_numeric($current) && is_numeric($expected) && (float)$current >= (float)$expected,
            '<=', 'less_equal' => is_numeric($current) && is_numeric($expected) && (float)$current <= (float)$expected,
            'empty', 'is_empty' => $curStr === '' || $current === null,
            'not_empty', 'is_not_empty' => $curStr !== '' && $current !== null,
            default => true,
        };
    }

    protected function toString($v): string
    {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? '1' : '0';
        if (is_scalar($v)) return trim((string)$v);
        return '';
    }

    protected function toArray($v): array
    {
        if (is_array($v)) return array_map(fn($x) => trim((string)$x), $v);
        return array_map('trim', explode(',', (string)$v));
    }
}
