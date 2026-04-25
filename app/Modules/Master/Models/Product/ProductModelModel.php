<?php

namespace Modules\Master\Models\Product;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ProductModelModel extends Model
{
    protected $table            = 'tbl_product_model';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['pid', 'pbid', 'psid', 'model', 'skus', 'usable_capacity', 'open_solar_model', 'warranty_statement', 'performance_statement', 'additional_attr', 'status'];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
