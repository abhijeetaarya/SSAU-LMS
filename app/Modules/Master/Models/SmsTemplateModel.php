<?php

namespace Modules\Master\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SmsTemplateModel extends BaseModel
{
    protected $table            	= 'sms_templates';
    protected $primaryKey       	= 'id';
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected $allowedFields = [
        'code',
        'name',
        'body',
        'meta_json',
        'template_type',
        'owner_user_id',
        'scope',
        'is_active',
        'created_at',
        'updated_at',
    ];

    protected $returnType = 'array';
	
	
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
	
	/**
     * Fetch template by code with Email-like priority:
     *  individual(user) > common > system
     */
    public function findByCode(string $code, ?int $userId = null): ?array
	{
		$builder = $this->builder();
		$builder->where('code', $code)->where('is_active', 1);

		$builder->groupStart()
			->where('template_type', 'system')
			->orWhere('template_type', 'common');

		if ($userId) {
			$builder->orGroupStart()
				->where('template_type', 'individual')
				->where('owner_user_id', $userId)
			->groupEnd();
		}

		$builder->groupEnd();

		return $builder
			->orderBy("FIELD(template_type,'individual','common','system')", 'ASC', false)
			->orderBy('id', 'DESC')
			->get()
			->getRowArray();
	}


    /**
     * Listing helper for admin UI.
     * - Shows system/common to everyone.
     * - Shows individual only for current user (if provided).
     */
    public function listForUser(?int $userId = null, ?string $type = null, ?string $q = null): array
    {
        $builder = $this;

        if ($type) {
            $builder = $builder->where('template_type', $type);
        }

        if ($q) {
            $builder = $builder->groupStart()
                ->like('code', $q)
                ->orLike('name', $q)
            ->groupEnd();
        }

        // If userId is present, include their individual templates, else exclude all individual
        if ($userId) {
            $builder = $builder->groupStart()
                ->whereIn('template_type', ['system', 'common'])
                ->orGroupStart()
                    ->where('template_type', 'individual')
                    ->where('owner_user_id', $userId)
                ->groupEnd()
            ->groupEnd();
        } else {
            $builder = $builder->whereIn('template_type', ['system', 'common']);
        }

        return $builder
            ->orderBy("FIELD(template_type,'individual','common','system')", 'ASC', false)
			->orderBy('id', 'DESC')
            ->findAll();
    }
	
}
