<?php 

namespace Modules\Leads\Services;

use Modules\Vendors\Models\VendorsModel;
use Modules\Users\Models\UserModelLite;
use Config\MasterMeta;

class LeadOptionsService
{
	
	protected $db;

    public function __construct( )
    {
        $this->db = db_connect();
    }
	
    public function vendors(array $ctx): array
    {
        // superadmin/manager can see all vendors
        // vendor/quality sees only own vendor
        $role = $ctx['group_name'];

        $m = new VendorsModel();
        if (in_array($role, ['vendor','quality'], true)) {
            $rows = $m->select('id, name')
                      ->where('id', (int)$ctx['vendor_id'])
                      ->orderBy('name', 'ASC')
                      ->findAll();
        } else {
            $rows = $m->select('id, name')
                      ->orderBy('name', 'ASC')
                      ->findAll();
        }

        return $rows;
    }

    public function agents(array $ctx, ?int $vendorId = null): array
    {
        $role = $ctx['group_name'];
        $u = new UserModelLite();

        $u->select('id, alias_name as name');

        // If vendor user: only agents under vendor
        if (in_array($role, ['vendor','quality'], true)) {
            $u->where('vendor_id', (int)$ctx['vendor_id']);
        } else {
            // for admin/manager - filter by vendorId if provided
            if ($vendorId) {
                $u->where('vendor_id', (int)$vendorId);
            }
        }

        // Restrict to agent-like roles if you store group_name
        $u->whereIn('group_name', ['agent','outdoor','appt_setter','teamleader','callcentermanager']);

        return $u->orderBy('alias_name', 'ASC')->findAll();
    }

    public function salesReps(): array
    {
        $u = new UserModelLite();
        $u->select('id, alias_name as name');
        $u->whereIn('group_name', ['salesrep','sales_rep_manager']);
        return $u->orderBy('alias_name','ASC')->findAll();
    }
	
	public function officeUsers(): array
    {
        $u = new UserModelLite();
        $u->select('id, alias_name as name');
        $u->whereIn('group_name', ['superadmin','manager', 'salesrep', 'admin', 'account', 'installer']);
        return $u->orderBy('alias_name','ASC')->findAll();
    }
	
	public function PITUsers(): array
    {
        $u = new UserModelLite();
        $u->select('id, alias_name as name');
        $u->whereIn('group_name', ['Post install team']);
        return $u->orderBy('alias_name','ASC')->findAll();
    }

    public function leadSources(): array
    {
		$meta = config(MasterMeta::class);
		$sourceMeta = $meta->get('lead_source');
		$leadSources = $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('name','ASC')->get()->getResultArray();
		return $leadSources;
    }

    public function leadSubSources(int $leadSourceId): array
    {
		$meta = config(MasterMeta::class);
		$subSourceMeta = $meta->get('lead_sub_source');
		$leadSubSources = $this->db->table($subSourceMeta['table'])
			->where('lead_source_id', $leadSourceId)
			->where('status', 1)
			->orderBy('name','ASC')
			->get()->getResultArray();
		return $leadSubSources;
    }

    public function states(): array
    {
        // replace with your state master table if you have one
        return [
            ['id'=>'VIC','name'=>'VIC'],
			['id'=>'NSW','name'=>'NSW'],
            ['id'=>'SA','name'=>'SA'],
			['id'=>'TAS','name'=>'TAS'],
			['id'=>'ACT','name'=>'ACT'],
			['id'=>'QLD','name'=>'QLD'],
            ['id'=>'WA','name'=>'WA'],
            ['id'=>'NT','name'=>'NT'],
        ];
    }

    public function titles(): array
    {
        return [
            ['id'=>'Mr','name'=>'Mr'],
            ['id'=>'Mrs','name'=>'Mrs'],
            ['id'=>'Ms','name'=>'Ms'],
            ['id'=>'Fr','name'=>'Fr'],
            ['id'=>'Dr','name'=>'Dr'],
        ];
    }
	
	public function lead_type(): array
    {
        return [
            ['id'=>'Residential','name'=>'Residential'],
            ['id'=>'Commercial','name'=>'Commercial']
        ];
    }
	
	public function lead_appt(): array
    {
        return [
            ['id'=>'Lead','name'=>'Lead'],
            ['id'=>'Appointment','name'=>'Appointment']
        ];
    }
	
	public function output_reason(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('output_reason');
		$reasons 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('reason','ASC')->get()->getResultArray();
		return $reasons;
    }
	
	public function business_type(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('business_type');
		$reasons 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('name','ASC')->get()->getResultArray();
		return $reasons;
    }
	
	public function products(): array
    {
		$products 	= $this->db->table('tbl_product')->where('status', 1)
						->orderBy('display_order','ASC')
						->get()->getResultArray();
		return $products;
    }
	
	public function product_brand(): array
    {
		$brands 	= $this->db->table('tbl_product_brand')->where('status', 1)
						->orderBy('brand','ASC')
						->get()->getResultArray();
		return $brands;
    }
	
	public function product_size(): array
    {
		$sizes 	= $this->db->table('tbl_product_size')->where('status', 1)
						->orderBy('size','ASC')
						->get()->getResultArray();
		return $sizes;
    }
	
	public function product_model(): array
    {
		$models 	= $this->db->table('tbl_product_model')->where('status', 1)
						->orderBy('model','ASC')
						->get()->getResultArray();
		return $models;
    }
	
	public function finance_company(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('finance-company');
		$result 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('name','ASC')->get()->getResultArray();
		return $result;
    }
	
	public function solar_rebate(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('rebate_type');
		$result 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('rebate_label','ASC')->get()->getResultArray();
		return $result;
    }
	
	public function solarvic_status(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('solarvic-status');
		$result 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('solarvic_status','ASC')->get()->getResultArray();
		return $result;
    }
	
	public function electricity_distributor(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('power_distributor');
		$result 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('name','ASC')->get()->getResultArray();
		return $result;
    }
	
	public function electricity_retailer(): array
    {
		$meta 		= config(MasterMeta::class);
		$sourceMeta = $meta->get('power_retailer');
		$result 	= $this->db->table($sourceMeta['table'])->where('status', 1)->orderBy('name','ASC')->get()->getResultArray();
		return $result;
    }
	
	public function consent_form(): array
    {
		$forms 	= $this->db->table('consent_forms')->where('status', 'published')
			->orderBy('title','ASC')
			->get()->getResultArray();
		return $forms;
		
    }
	
	public function payment_method(): array
    {
		$method 	= $this->db->table('tbl_payment_method')->where('status', 1)
			->orderBy('display_order','ASC')
			->get()->getResultArray();
		return $method;
		
    }
	
	public function payment_type(): array
    {
		$type 	= $this->db->table('tbl_payment_type')->where('status', 1)
			->orderBy('display_order','ASC')
			->get()->getResultArray();
		return $type;
		
    }
	
	public function getDocCategory(): array
    {
		$type 	= $this->db->table('tbl_doc_cat')->where('status', 1)
			->orderBy('name','ASC')
			->get()->getResultArray();
		return $type;
		
    }
	
	public function getCaseStatus(): array
    {
		$arResult 	= $this->db->table('tbl_case_status')->where('status', 1)
			->orderBy('case_status','ASC')
			->get()->getResultArray();
		return $arResult;
		
    }
	
	public function employeeDocType(): array
    {
		$arResult 	= $this->db->table('tbl_employee_doc_type')->where('status', 1)
			->orderBy('name','ASC')
			->get()->getResultArray();
		return $arResult;
		
    }
	
}
