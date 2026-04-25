<?php

namespace Modules\Master\Models\Product;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ProductBrandModel extends Model
{
    protected $table            = 'tbl_product_brand';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['pid', 'brand', 'logo_url', 'manufacturer_url', 'manufacturer_contact_no', 'status'];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
