<?php

namespace Modules\Master\Models\Product;

use CodeIgniter\Model;
use App\Models\BaseModel;

class ProductDocumentModel extends Model
{
    protected $table            = 'tbl_product_documents';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['pmid', 'product', 'doc_type', 'document_name', 'fileurl', 'status'];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
