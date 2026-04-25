<?php

namespace Modules\Master\Models\Product;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ProductSizeModel extends Model
{
    protected $table            = 'tbl_product_size';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['pid', 'pbid', 'size', 'status'];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
