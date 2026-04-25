<?php

namespace Modules\Master\Models\Product;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ProductModel extends Model
{
    protected $table            = 'tbl_product';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'before_sale', 'display_order', 'unit', 'status'];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
