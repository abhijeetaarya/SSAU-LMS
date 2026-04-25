<?php

namespace Modules\Master\Models\MailTemplate;

use CodeIgniter\Model;
use App\Models\BaseModel;

class MailTemplateDocumentCategoryModel extends BaseModel
{
    protected $table            	= 'mail_template_document_categories';
    protected $primaryKey       	= 'id';
    protected $useSoftDeletes   	= false;
    protected $useTimestamps    	= true;
	protected bool $autoUserstamp 	= false;
	
	protected $allowedFields = [ 
		'template_id',
        'document_category_id',
    ];

    protected $returnType = 'array';
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
