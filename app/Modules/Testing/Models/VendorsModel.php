<?php

namespace Modules\Vendors\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use \Hermawan\DataTables\DataTable;

class VendorsModel extends BaseModel
{
    protected $table            = 'vendor';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $insertID         = 0;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
	protected $allowedFields    = ['name', 'city', 'lead_type', 'api_access','allowed_to_export','export_days_limit','status'];
	
	// Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';
	
	protected function initialize(): void
    {
		parent::initialize();
		
    }
	
	public function vendors_list(){
		
		$builder = $this->db->table('vendor')
			->select('name, city, lead_type, api_access, allowed_to_export, id, status');

		return DataTable::of($builder)
		->add('action', function($row){
			
			$action = '<div class="demo-inline-spacing" data-id='.$row->id.' data-status='.$row->status.'>';
			if($row->status == 1){
				
				$action.=anchor('vendors/edit-vendor/'.$row->id, '<i class="icon-base ri ri-edit-2-fill"></i>','class="badge bg-warning action_btn" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-custom-class="tooltip-secondary" data-bs-original-title="Edit vendor" data-action="Edit" data-id="'.$row->id.'"');
			}
			$action.='<button type="button" class="change_status badge bg-danger"><i class="icon-base ri ri-delete-bin-2-fill"></i></button>';
			
			$action.='</div>';
			
			return $action;
			
		}, 'first')
		->addNumbering()
		->toJson();
		
	}
	
}
