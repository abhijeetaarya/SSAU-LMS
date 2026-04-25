<?php

namespace Modules\Leads\Models\Traits;

use CodeIgniter\Events\Events;

trait LeadActivityTrait
{
    protected string $leadIdField = 'lead_id';
    protected string $activityModuleDefault = 'system';
    protected array  $activityOldRows = [];
    protected array  $activityIgnoreFields = [];

    /**
     * Call this from your Model::initialize()
     */
    protected function bootLeadActivityTrait(): void
    {
        $this->beforeUpdate[] = 'activityCaptureOld';
        $this->afterUpdate[]  = 'activityAfterUpdate';

        $this->afterInsert[]  = 'activityAfterInsert';

        $this->beforeDelete[] = 'activityCaptureOldForDelete';
        $this->afterDelete[]  = 'activityAfterDelete';
    }

    protected function activityModule(): string
    {
        if (property_exists($this, 'activityModuleName') && !empty($this->activityModuleName)) {
            return (string) $this->activityModuleName;
        }
        return $this->activityModuleDefault;
    }

    protected function getActivityIgnoreFields(): array
    {
        $fields = [];

        if (property_exists($this, 'activityIgnoreFields') && is_array($this->activityIgnoreFields)) {
            $fields = $this->activityIgnoreFields;
        }

        return $fields;
    }

    // ---------------- callbacks ----------------

    protected function activityCaptureOld(array $data): array
    {
        $ids = $data['id'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];
        if (!$ids) {
            return $data;
        }

        $rows = $this->whereIn($this->primaryKey, $ids)->findAll();
        foreach ($rows as $row) {
            $pk = is_array($row) ? ($row[$this->primaryKey] ?? null) : ($row->{$this->primaryKey} ?? null);
            if ($pk !== null) {
                $this->activityOldRows[$pk] = $row;
            }
        }

        return $data;
    }

    protected function activityAfterInsert(array $data): array
    {
        $id  = $data['id'] ?? null;
        $row = $data['data'] ?? [];

        if (!$id) {
            return $data;
        }

        $leadId = $row[$this->leadIdField] ?? null;

        // leads table special case: id itself is lead_id
        if (!$leadId && $this->activityModule() === 'leads') {
            $leadId = $id;
        }

        if (!$leadId) {
            return $data;
        }

        Events::trigger('lead.activity', [[
            'lead_id'   => (int) $leadId,
            'module'    => $this->activityModule(),
            'action'    => 'created',
            'ref_table' => $this->table,
            'ref_id'    => (int) $id,
            'new_data'  => $this->sanitize($row),
        ]]);

        return $data;
    }

    protected function activityAfterUpdate(array $data): array
    {
        $ids = $data['id'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];

        $newData = $data['data'] ?? [];

        foreach ($ids as $id) {
            $oldRow = $this->activityOldRows[$id] ?? null;

            $leadId = $newData[$this->leadIdField] ?? $this->readField($oldRow, $this->leadIdField);

            // leads table special case
            if (!$leadId && $this->activityModule() === 'leads') {
                $leadId = $id;
            }

            if (!$leadId) {
                continue;
            }

            $oldArr = $this->sanitize($this->rowToArray($oldRow) ?? []);
            $newFull = $oldArr;

            foreach (($newData ?? []) as $k => $v) {
                $newFull[$k] = $v;
            }

            $newArr = $this->sanitize($newFull);

            // Detect changes only for updated fields
            $meta = $this->detectChanges(
                $oldArr,
                $newArr,
                array_keys($newData ?? [])
            );

            // Skip no-op updates
            if (empty($meta['changed_fields'])) {
                continue;
            }

            Events::trigger('lead.activity', [[
                'lead_id'   => (int) $leadId,
                'module'    => $this->activityModule(),
                'action'    => 'updated',
                'ref_table' => $this->table,
                'ref_id'    => (int) $id,
                'old_data'  => $meta['old_subset'],
                'new_data'  => $meta['new_subset'],
                'meta'      => $meta,
            ]]);
        }

        $this->activityOldRows = [];
        return $data;
    }

    protected function activityCaptureOldForDelete(array $data): array
    {
        $ids = $data['id'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];
        if (!$ids) {
            return $data;
        }

        $rows = $this->whereIn($this->primaryKey, $ids)->findAll();
        foreach ($rows as $row) {
            $pk = is_array($row) ? ($row[$this->primaryKey] ?? null) : ($row->{$this->primaryKey} ?? null);
            if ($pk !== null) {
                $this->activityOldRows[$pk] = $row;
            }
        }

        return $data;
    }

    protected function activityAfterDelete(array $data): array
    {
        $ids = $data['id'] ?? [];
        $ids = is_array($ids) ? $ids : [$ids];

        foreach ($ids as $id) {
            $oldRow = $this->activityOldRows[$id] ?? null;

            $leadId = $this->readField($oldRow, $this->leadIdField);

            // Special case: leads table itself
            if (!$leadId && $this->activityModule() === 'leads') {
                $leadId = $id;
            }

            if (!$leadId) {
                continue;
            }

            Events::trigger('lead.activity', [[
                'lead_id'   => (int) $leadId,
                'module'    => $this->activityModule(),
                'action'    => 'deleted',
                'ref_table' => $this->table,
                'ref_id'    => (int) $id,
                'old_data'  => $this->sanitize($this->rowToArray($oldRow)),
            ]]);
        }

        $this->activityOldRows = [];
        return $data;
    }

    protected function getChangedFields(array $old, array $new): array
    {
        $changed = [];

        foreach ($new as $key => $newValue) {
            if (!array_key_exists($key, $old)) {
                $changed[] = $key;
                continue;
            }

            $oldValue = $old[$key];

            $oldValueStr = ($oldValue === null) ? null : (string) $oldValue;
            $newValueStr = ($newValue === null) ? null : (string) $newValue;

            if ($oldValueStr !== $newValueStr) {
                $changed[] = $key;
            }
        }

        return $changed;
    }

    protected function detectChanges(array $oldFull, array $newFull, ?array $onlyFields = null): array
    {
        $changes = [];
        $changedFields = [];
        $oldSubset = [];
        $newSubset = [];

        $fields = is_array($onlyFields) && !empty($onlyFields) ? $onlyFields : array_keys($newFull);
        $ignoreFields = $this->getActivityIgnoreFields();

        foreach ($fields as $field) {
            if (in_array($field, $ignoreFields, true)) {
                continue;
            }

            $oldValue = $oldFull[$field] ?? null;
            $newValue = $newFull[$field] ?? null;

            if ($this->valuesDiffer($oldValue, $newValue)) {
                $changedFields[] = $field;

                $oldSubset[$field] = $this->formatValue($oldValue);
                $newSubset[$field] = $this->formatValue($newValue);

                $changes[] = [
                    'field'     => $field,
                    'old_value' => $this->formatValue($oldValue),
                    'new_value' => $this->formatValue($newValue),
                ];
            }
        }

        return [
            'changed_fields' => $changedFields,
            'changes'        => $changes,
            'old_subset'     => !empty($oldSubset) ? $oldSubset : null,
            'new_subset'     => !empty($newSubset) ? $newSubset : null,
        ];
    }

    protected function valuesDiffer($old, $new): bool
    {
        $oldNorm = ($old === "" ? null : $old);
        $newNorm = ($new === "" ? null : $new);

        if (is_numeric($oldNorm) && is_numeric($newNorm)) {
            return (float) $oldNorm !== (float) $newNorm;
        }

        return $oldNorm !== $newNorm;
    }

    protected function formatValue($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        return $value;
    }

    protected function rowToArray($row): ?array
    {
        if (!$row) {
            return null;
        }
        return is_array($row) ? $row : (array) $row;
    }

    protected function readField($row, string $field)
    {
        if (!$row) {
            return null;
        }
        if (is_array($row)) {
            return $row[$field] ?? null;
        }
        return $row->{$field} ?? null;
    }

    protected function sanitize(?array $data): ?array
    {
        return $data;
    }
}