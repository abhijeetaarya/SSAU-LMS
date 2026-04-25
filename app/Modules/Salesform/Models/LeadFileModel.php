<?php

namespace Modules\Salesform\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class LeadFileModel extends BaseModel
{
	
	protected $table      = 'tbl_leads_files';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
		'lead_id',
        'invoice_id',
        'invoice_type',
        'doc_type',
        'title',
        'description',
        'filename',
        'filetype',
        'filepath',
        'fileurl',
        'mime_type',
        'source_type',
        'file_size',
        'uploaded_by',
        'uploaded_on',
        'status',
        'installer_id',
    ];

    protected $useTimestamps 		= false;
    protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
		helper('security_helper');
    }
	
	public function listForLead(int $leadId, array $allowedDocTypes = []): array
	{
		$builder = $this->db->table($this->table)
			->select("{$this->table}.*, dc.name as doc_type_label, u.username AS uploaded_by_name")
			->join('users u', "u.id = {$this->table}.uploaded_by", 'left')
			->join('tbl_doc_cat dc', "dc.id = {$this->table}.doc_type", 'left')
			->where("{$this->table}.lead_id", $leadId)
			->where("{$this->table}.status", 1);

		if (!empty($allowedDocTypes)) {
			$builder->groupStart()
				->whereIn("{$this->table}.doc_type", $allowedDocTypes)
				->orWhere("{$this->table}.doc_type", null)
			->groupEnd();
		}

		return $builder
			->orderBy("{$this->table}.id", 'DESC')
			->get()
			->getResultArray();
	}

    public function byIdsForLead(int $leadId, array $ids): array
    {
        if (empty($ids)) return [];
        return $this->where('lead_id', $leadId)
            ->where('status', 1)
            ->whereIn('id', $ids)
            ->findAll();
    }

}
