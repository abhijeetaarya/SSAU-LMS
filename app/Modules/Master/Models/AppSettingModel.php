<?php

namespace Modules\Master\Models;

use CodeIgniter\Model;
use App\Models\BaseModel;
use App\Entities\AppSetting;

class AppSettingModel extends Model
{
    protected $table            = 'tbl_app_config';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    //protected $returnType       = 'array';
    protected $returnType       = AppSetting::class; // IMPORTANT: use Entity instead of 'array'
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [ 
		'company_name', 
		'name', 
		'address', 
		'phone_no', 
		'mobile_no', 
		'email', 
		'admin_email', 
		'account_email', 
		'installer_email', 
		'logo_url', 
		'website', 
		'abn', 
		'residential_gst', 
		'commercial_gst', 
		'currency', 
		'stc_rate', 
		'battery_stc_rate', 
		'finance_surcharge', 
		'bsb', 
		'acc_no', 
		'bank', 
		'acc_name', 
		'fb_link', 
		't_link', 
		'l_link', 
		'i_link', 
		'pno_length', 
		'mno_length', 
		'opensolar_integrated',
		'opensolar_orgid',
		'opensolar_token',
		'pylon_integrated',
		'design_panel_layout',
		'google_solar_api_enabled',
		'google_solar_api_key',
		'sms_api_url', 
		'sender_name', 
		'token', 
		's3_bucket', 
		's3_region', 
		's3_key', 
		's3_secret', 
		'smtp_username', 
		'smtp_password', 
		'smtp_port', 
		'smtp_host', 
		'allow_multiple_systems',
		'quote_valid_days',
		'salesform_lock_enabled'
	];
	
	protected function initialize(): void
    {
        parent::initialize();
		
    }
}
