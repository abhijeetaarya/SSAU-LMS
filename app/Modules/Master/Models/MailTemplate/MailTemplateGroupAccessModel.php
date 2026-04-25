<?php

namespace Modules\Master\Models\MailTemplate;

use CodeIgniter\Model;

class MailTemplateGroupAccessModel extends Model
{
    protected $table         = 'mail_template_group_access';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['template_id', 'group_name'];
    protected $useTimestamps = true;
    protected $updatedField  = '';
    protected $returnType    = 'array';

    /**
     * Get group names for a template.
     */
    public function groupsForTemplate(int $templateId): array
    {
        return $this->where('template_id', $templateId)
            ->findColumn('group_name') ?? [];
    }

    /**
     * Sync groups for a template (delete + re-insert).
     */
    public function syncGroups(int $templateId, array $groups): void
    {
        $this->where('template_id', $templateId)->delete();

        $groups = array_values(array_unique(array_filter(array_map('trim', $groups))));
        foreach ($groups as $g) {
            if ($g === '') continue;
            $this->insert(['template_id' => $templateId, 'group_name' => $g]);
        }
    }
}
