<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class DocumentSharedModel extends BaseModel
{
	
	protected $table      = 'tbl_document_shared';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
		'lead_id',
        'doc_type',
        'fileurl',
        'shared_by',
        'shared_on',
        'is_revoked',
        'revoked_by',
        'revoked_on',
    ];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	public function forLead(int $leadId, bool $includeRevoked = true): array
    {
        $b = $this->asArray()->where('lead_id', $leadId);

        if (!$includeRevoked) {
            $b->where('is_revoked', 0);
        }

        return $b->orderBy('shared_on', 'DESC')->findAll();
    }

    public function activeForLead(int $leadId): array
    {
        return $this->forLead($leadId, false);
    }

    public function findByLeadTypeUrl(int $leadId, string $docType, string $fileUrl): ?array
    {
        $row = $this->asArray()
            ->where('lead_id', $leadId)
            ->where('doc_type', $docType)
            ->where('fileurl', $fileUrl)
            ->first();

        return $row ?: null;
    }

    public function revokeById(int $id, int $userId): bool
    {
        return (bool) $this->update($id, [
            'is_revoked' => 1,
            'revoked_by' => $userId,
            'revoked_on' => date('Y-m-d H:i:s'),
        ]);
    }

    public function unrevokeById(int $id): bool
    {
        return (bool) $this->update($id, [
            'is_revoked' => 0,
            'revoked_by' => null,
            'revoked_on' => null,
        ]);
    }

}
