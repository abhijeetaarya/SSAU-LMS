<?php

namespace Modules\Salesform\Services;

class SalesformService
{
    /**
     * Single source of truth: section -> fields
     * You can keep expanding this.
     */
    protected array $sectionFields = [
		'customer_detail' => [
			'title', 'first_name', 'last_name', 'email', 'mobile_no', 'phone_no', 'name_to_printed',
			'address', 'suburb', 'state', 'postcode', 'install_address', 'install_suburb', 'install_state', 'install_postcode',
			'system_type', 'business_name', 'trading_as', 'abn', 'business_type', 
			'rebate_applied', 'rebate_type', 'solar_vic_id', 'date_uploaded', 'rebate_approved_date', ''
		],
		'system_specification' => [
			'roof_type','storeys','phase','meter_type',
		],
		'electricity_detail' => [
			'nmi_no', 'meter_no', 'meter_phase', 'ele_retailer', 'ele_distributor'
		],
		'installation_detail' => [
			'install_date','installer_id','install_notes',
		],
    ];
	
	
	
}