<?php

namespace App\Services\Automation\Actions;

class UpdateFieldAction
{
    /**
     * Allowed tables and their writable fields for safety.
     */
    protected array $allowedFields = [
        'leads' => [
            'table' => 'leads',
            'key'   => 'id',
            'fields' => ['sales_rep_id', 'rep_id', 'feedback', 'output', 'reason', 'priority', 'lead_source'],
        ],
        'tbl_sale_lead' => [
            'table' => 'tbl_sale_lead',
            'key'   => 'lead_id',
            'fields' => ['status', 'dept_id', 'quotation_status'],
        ],
    ];

    public function run(array $config, int $leadId, array $leadData, array $context = []): array
    {
        $field = trim($config['field'] ?? '');
        $value = $config['value'] ?? null;
        $table = trim($config['table'] ?? 'leads');

        if (!$field) {
            return ['message' => 'No field specified.'];
        }

        $spec = $this->allowedFields[$table] ?? null;
        if (!$spec || !in_array($field, $spec['fields'], true)) {
            return ['message' => "Field '{$table}.{$field}' is not allowed for automation updates."];
        }

        $db = db_connect();
        $db->table($spec['table'])->where($spec['key'], $leadId)->update([$field => $value]);

        return ['message' => "Updated {$table}.{$field} = {$value}"];
    }
}
