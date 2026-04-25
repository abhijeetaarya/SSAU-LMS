<?php

namespace Modules\Leads\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;

class SavedSearchViewModel  extends BaseModel
{
    protected $table         = 'saved_search_views';
    protected $primaryKey    = 'id';
	protected $returnType 	 = 'array';
	
    protected $allowedFields = [
        'user_id',
        'view_name',
        'view_type',
        'filters_json',
        'list_key',
        'is_default',
        'is_shared',
        'created_at',
        'updated_at',
    ];
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
	
	
}
