<?php

namespace Modules\Email\Services;

use Modules\Master\Models\MailTemplate\MailTemplateModel;
use Modules\Master\Models\MailTemplate\MailTemplateGroupAccessModel;
use Modules\Master\Models\MailTemplate\MailTemplateAttachmentModel;

class EmailComposeService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Templates the user can pick: common shared with their role + own individual.
     */
    public function getFilteredTemplates(string $groupName, int $userId): array
    {
        $groupAccess = new MailTemplateGroupAccessModel();
        $tplModel    = new MailTemplateModel();

        // 1) Common templates shared with user's group (or no group restriction)
        $allCommon = $tplModel
            ->where('scope', 'common')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        $common = [];
        foreach ($allCommon as $t) {
            $groups = $groupAccess->groupsForTemplate((int)$t['id']);
            if (empty($groups) || in_array($groupName, $groups, true)) {
                $t['_source'] = 'common';
                $common[] = $t;
            }
        }

        // 2) User's own templates
        $own = $tplModel
            ->where('scope', 'individual')
            ->where('owner_id', $userId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        foreach ($own as &$t) {
            $t['_source'] = 'my';
        }

        return array_merge($common, $own);
    }

    /**
     * Lead documents (uploaded files).
     */
    public function getLeadFiles(int $leadId): array
    {
        return $this->db->table('tbl_leads_files')
            ->where('lead_id', $leadId)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Product documents from lead's systems.
     */
    public function getProductDocs(int $leadId): array
    {
        return $this->db->query("
            SELECT DISTINCT pd.id, pd.pmid, pd.doc_type, pd.fileurl, pd.document_name as file_name,
                   CONCAT(pb.brand,' ',pm.model) AS product_label
            FROM lead_product_detail lpd
            JOIN tbl_product_model pm ON pm.id = lpd.pmid
            JOIN tbl_product_brand pb ON pb.id = pm.pbid
            JOIN tbl_product_documents pd ON pd.pmid = lpd.pmid AND pd.status = 1
            WHERE lpd.lead_id = ?
        ", [$leadId])->getResultArray();
    }

    /**
     * Template default attachments.
     */
    public function getTemplateAttachments(int $templateId): array
    {
        return (new MailTemplateAttachmentModel())
            ->where('template_id', $templateId)
            ->findAll();
    }

    /**
     * Sales reps for send-on-behalf.
     */
    public function getSalesReps(): array
    {
        return $this->db->table('users_list')
            ->select('id, alias_name, email')
            ->where('status', 1)
            ->orderBy('alias_name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Lead basic info.
     */
    public function getLeadInfo(int $leadId): array
    {
        return $this->db->query("
            SELECT l.id, l.ref_no, l.first_name, l.last_name,
                   CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                   l.email, l.phone_no, l.mobile_no, l.address, l.suburb, l.state, l.postcode,
                   l.sales_rep_id, u.alias_name AS sales_rep, u.email AS rep_email
            FROM leads l
            LEFT JOIN users_list u ON u.id = l.sales_rep_id
            WHERE l.id = ?
        ", [$leadId])->getRowArray() ?? [];
    }

    /**
     * Build tracking pixel HTML.
     */
    public function buildTrackingPixel(int $leadId, int $logId): string
    {
        helper('security');
        $enc = encrypt_url($leadId);
        $url = site_url("track/mail-open/{$enc}/{$logId}");
        return '<img src="' . $url . '" width="1" height="1" alt="" style="display:none">';
    }
}
