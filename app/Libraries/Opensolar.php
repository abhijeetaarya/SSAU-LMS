<?php

namespace App\Libraries;

use CpChart\Data;
use CpChart\Image;
use Aws\S3\S3Client;
use App\Libraries\S3Bucket;
use Aws\Exception\AwsException;

class Opensolar
{
	protected $data = [];
	protected $org_id;
	protected $token;
	
    public function __construct(){
		
		$this->org_id = session('selected_region_info')['opensolar_orgid'];
		$this->token = session('selected_region_info')['opensolar_token'];
		helper('date');
    } 
	
	private function single_line_diagram( $lead_id, $private_files_data ){
		
		$arSLD = [];
		
		if(!empty($private_files_data)){
			
			foreach ($private_files_data as $file) {
				if (isset($file['file_tags_data']) && is_array($file['file_tags_data'])) {
					foreach ($file['file_tags_data'] as $tag) {
						// Check if the title is "Single Line Diagram"
						if (isset($tag['title']) && $tag['title'] === 'Single Line Diagram') {
							// If found, assign the file_contents URL
							$arSLD[] = $file['file_contents'];
							break 2; // Exit both loops
						}
					}
				}
			}
		}
		
		$arSLDFiles = [];
		if(!empty($arSLD)){
			
			foreach( $arSLD as $sld){
				
				//Download file content
				$fileContent = file_get_contents($sld);
				
				$buckets 		= config('SiteConfig')->s3_bucket;
				$bucket_info 	= $buckets[session('selected_region_info')['db_name']][getenv('CI_ENVIRONMENT')];
				
				$s3 = new S3Client([
					'version' => $bucket_info['version'],
					'region'  => $bucket_info['region'],
					'credentials' => [
						'key'    => $bucket_info['key'],
						'secret' => $bucket_info['secret']
					]
				]);
			
				try {
					
					$filename = 'single-line-diagram_'.time().'.svg';
					
					$result = $s3->putObject([
						'Bucket' 		=> $bucket_info['bucket'],
						'Key'    		=> 'uploads/document/'.$lead_id.'/'.$filename,
						'Body'   		=> $fileContent,
						'ACL'    		=> 'public-read',
					]);
					
					$arSLDFiles[] = [
						'filename' 	=> $filename,
						'extension'	=> 'svg',
						'filepath'	=> 'uploads/document/'.$lead_id,
						'fileurl'	=> $result->get('ObjectURL')
					];
					
				}catch (Aws\S3\Exception\S3Exception $e) {
					
				}
			}
		}
		
		return $arSLDFiles;
		
	}
	
	public function project_data( $lead_id, $project_id ){
		
		$arProductData = [];
		
		$project_detail = $this->getProjectDetail( $project_id );
		
		if( !array_key_exists("error", $project_detail)){
			
			$arProductData['lat'] = $project_detail['lat'];
			$arProductData['lon'] = $project_detail['lon'];
			$arProductData['sld'] = $this->single_line_diagram( $lead_id, $project_detail['private_files_data'] );
			// $arProductData['utility_tariff_current_guess'] = [
				// 'bill_frequency' 	=> $project_detail['utility_tariff_current_guess']['data']['bill_frequency'],
				// 'energy_charges'	=> [
					// 'value'	=> $project_detail['utility_tariff_current_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['value'],
					// 'units'	=> $project_detail['utility_tariff_current_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['units']
				// ],
				// 'fixed_charges' => (array_key_exists(0,$project_detail['utility_tariff_current_guess']['data']['fixed_charges']) ? $project_detail['utility_tariff_current_guess']['data']['fixed_charges'][0] : 0),
				// 'export_credits' => [
					// 'value'	=> (!empty($project_detail['utility_tariff_current_guess']['data']['export_credits']) ? $project_detail['utility_tariff_current_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['value'] : ""),
					// 'units'	=> (!empty($project_detail['utility_tariff_current_guess']['data']['export_credits']) ? $project_detail['utility_tariff_current_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['units'] : "")
				// ]
			// ];
			// $arProductData['utility_tariff_or_guess'] = [
				// 'bill_frequency' 	=> $project_detail['utility_tariff_or_guess']['data']['bill_frequency'],
				// 'energy_charges'	=> [
					// 'value'	=> $project_detail['utility_tariff_or_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['value'],
					// 'units'	=> $project_detail['utility_tariff_or_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['units']
				// ],
				// 'fixed_charges' => (array_key_exists(0,$project_detail['utility_tariff_or_guess']['data']['fixed_charges']) ? $project_detail['utility_tariff_or_guess']['data']['fixed_charges'][0] : 0),
				// 'export_credits' => [
					// 'value'	=> (!empty($project_detail['utility_tariff_or_guess']['data']['export_credits']) ? $project_detail['utility_tariff_or_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['value'] : ""),
					// 'units'	=> (!empty($project_detail['utility_tariff_or_guess']['data']['export_credits']) ? $project_detail['utility_tariff_or_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['units'] : "")
				// ]
			// ];
			// $arProductData['utility_tariff_proposed_or_guess'] = [
				// 'bill_frequency' 	=> $project_detail['utility_tariff_proposed_or_guess']['data']['bill_frequency'],
				// 'energy_charges'	=> [
					// 'value'	=> $project_detail['utility_tariff_proposed_or_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['value'],
					// 'units'	=> $project_detail['utility_tariff_proposed_or_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['units']
				// ],
				// 'fixed_charges' => (array_key_exists(0,$project_detail['utility_tariff_proposed_or_guess']['data']['fixed_charges']) ? $project_detail['utility_tariff_proposed_or_guess']['data']['fixed_charges'][0] : 0),
				// 'export_credits' => [
					// 'value'	=> (!empty($project_detail['utility_tariff_proposed_or_guess']['data']['export_credits']) ? $project_detail['utility_tariff_proposed_or_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['value'] : ""),
					// 'units'	=> (!empty($project_detail['utility_tariff_proposed_or_guess']['data']['export_credits']) ? $project_detail['utility_tariff_proposed_or_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['units'] : "")
				// ]
			// ];
			
			$arSystems 	= $this->getProjectSystemDetail( $project_id );
			
			$system_data = [];
			foreach($arSystems['systems'] as $key => $system){
				
				$this->data['info']['pricing']['solarsystemcost'] = $system['data']['pricing']['system_price_including_tax'];
				
				$current_bill_data 	= $this->current_bill_data( $system['data']['bills']['current'] );
				$proposed_bill_data = $this->proposed_bill_data( $system['data']['bills']['proposed'] )[0];
				
				$system_data[$key] = [
					'uuid' 					=> $system['uuid'],
					'kw_stc' 			 	=> $system['kw_stc'],
					'pricing'				=> $system['data']['pricing'],
					'panels' 				=> $system['modules'],
					'panels_quantity' 		=> $system['total_module_quantity'],
					'inverters' 			=> $system['inverters'],
					'batteries' 			=> $system['batteries'],
					'others' 				=> $system['other_components'],
					'annual_output'			=> ceil($system['data']['output']['annual']),
					'monthly_output'		=> $system['data']['output']['monthly'],
					'consumption'			=> $system['data']['consumption'],
					'environmentals'		=> $system['data']['environmentals'],
					'bills'					=> [
						'current' 	=> $current_bill_data,
						'proposed'	=> $proposed_bill_data
					],
					'installation_data' 	=> [
						'pv_system_size'		=> $system['kw_stc'],
						'mcsSystemPanelAzimuth' => ( !empty($system['data']['mcs']) ? $system['data']['mcs']['mcsSystemPanelAzimuth'] : ""),
						'mcsSystemPanelTilt' 	=> ( !empty($system['data']['mcs']) ? $system['data']['mcs']['mcsSystemPanelTilt'] : ""),
						'mcsPostCodeRegion' 	=> ( !empty($system['data']['mcs']) ? $system['data']['mcs']['mcsPostCodeRegion'] : ""),
					],
					'performance_calculations'	=> [
						'mcsSpecificYieldBeforeShading' => ( !empty($system['data']['mcs']) ? $system['data']['mcs']['mcsSpecificYieldBeforeShading'] : ""),
						'shadingFactor'				=> ( !empty($system['data']['mcs']) ? $system['data']['mcs']['shadingFactor'] : ""),
						'estimated_annual_output'	=> ceil($system['data']['output']['annual'])
					],
					'estimated_self_consumption' => [
						'mcsOccupancyArchetype'			=> ( !empty($system['data']['mcs']) ? $system['data']['mcs']['mcsOccupancyArchetype'] : ""),
						'annual_consumption'			=> $system['data']['consumption']['usage_annual'],
						'annual_electricity_generation'	=> $system['kw_stc'],
						'self_consumption_kwh'			=> round($system['data']['consumption']['self_consumption_kwh_no_battery'],2),
						'grid_independence'				=> $system['data']['consumption']['grid_independence_percentage_no_battery'],
					],
					'system_performance_assumptions' => [
						'system_losses' 	=> ROUND(($system['data']['output']['system_losses']*100),2),
						'inverter_losses' 	=> ROUND(($system['data']['output']['inverter_losses']*100),2),
						'optimizer_losses' 	=> ROUND(($system['data']['output']['optimizer_losses']*100),2),
						'shading_losses' 	=> ROUND(($system['data']['output']['shading_losses']*100),2),
						'performance_ratio'	=> ROUND(($system['data']['output']['performance_ratio']*100),2),
						'calculator'		=> $system['data']['output']['calculator'],
					]
				];
				
				
				$current_monthly_data 			 = $system_data[$key]['bills']['current'][0]['annual']['monthly'];
				$proposed_monthly_bill 			 = $system_data[$key]['bills']['proposed'][0]['annual']['monthly'];
				
				$proposed_monthly_data = array();
				foreach($proposed_monthly_bill as $key1 => $monthly_bill){
					$proposed_monthly_data[] = array(
						'total_kwh_generated' 				=> ceil($monthly_bill['total_kwh_generated']),
						'total_kwh_usage' 					=> ceil($monthly_bill['total_kwh_usage']),
						'total_kwh_drawn_from_grid' 		=> ceil($monthly_bill['total_kwh_drawn_from_grid']),
						'total_kwh_export_to_grid'  		=> ceil($monthly_bill['total_kwh_export_to_grid']),
						'feed_in_tariff'  					=> ceil($monthly_bill['feed_in_tariff']),
						'total_utility_bill_before_solar' 	=> ceil($current_monthly_data[$key1]['total_utility_bill_only']),
						'total_utility_bill_after_solar'	=> ceil($monthly_bill['total_utility_bill_only']),
						'estimated_savings'					=> ceil($current_monthly_data[$key1]['total_utility_bill_only'] -$monthly_bill['total_utility_bill_only'])
					);
				}
				
				$system_data[$key]['proposed_monthly_data'] 	= $proposed_monthly_data;
				$system_data[$key]['proposed_yearly_saving'] 	= $this->proposed_yearly_saving($current_bill_data, $proposed_bill_data);
				
				$system_data[$key]['system_image'] 				= $this->getSystemImage( $project_id, $system['uuid'])['msg'];
				
				$proposed_bill 			 = $system['data']['bills']['proposed'];
				$annual_electricity_generation	= 0;
				foreach($proposed_bill as $bill){
				
					$annual_electricity_generation = $bill['bills_yearly'][0]['annual']['solar_generation_kwh'];
						
					$system_data[$key]['estimated_pv_self_consumption_EESS']['expected_solar_PV_self_consumption'] = $bill['bills_yearly'][0]['annual']['self_consumption_kwh'];
					$system_data[$key]['estimated_pv_self_consumption_EESS']['grid_electricity_independence'] 		= ($bill['bills_yearly'][0]['annual']['grid_independence_fraction']*100);
					
					$system_data[$key]['estimated_pv_self_consumption_EESS']['assumed_usable_storage_capacity']		= ( !empty($system['batteries']) ? ($system['data']['batteries'][0]['kwh_optimal'] * $system['data']['batteries'][0]['efficiency_factor']) : "");
				}
				
				$system_data[$key]['annual_electricity_generation'] = $annual_electricity_generation;
				
				$system_data[$key]['monthly_generated_graph'] 	= $this->monthly_generated_graph( $proposed_monthly_data );
				$system_data[$key]['first_year_saving_graph'] 	= $this->first_year_saving_graph( $proposed_monthly_data );
				$system_data[$key]['annual_cumulative_graph'] 	= $this->annual_cumulative_graph( $system_data[$key]['proposed_yearly_saving'] );
				
			
				$system_data[$key]['first_year_saving_data']	= $this->first_year_saving_graph( $proposed_monthly_data, $is_chartjs="Yes" );
				$system_data[$key]['monthly_generated_data']	= $this->monthly_generated_graph( $proposed_monthly_data, $is_chartjs="Yes" );
				$system_data[$key]['annual_cumulative_data']	= $this->annual_cumulative_graph( $system_data[$key]['proposed_yearly_saving'], $is_chartjs="Yes"  );
				
				
			}
			//echo "<pre>";print_r($system_data);die;
			$arProductData['systems'] = $system_data;
			
		}
		
		return $arProductData;
	}
	
	
	public function getSystemDetail( $project_id )
    {
		try {
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => 'https://api.opensolar.com/api/orgs/'.$this->org_id.'/projects/'.$project_id.'/systems/details/?include_parts=pricing',
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FAILONERROR	=> true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'GET',
				CURLOPT_HTTPHEADER => array(
					'Authorization: Bearer '.$this->token,
				),
			));

			$response 	= curl_exec($curl);
			$err 		= curl_error($curl);
			curl_close($curl);
			
			if ( !$err) {
				$response = json_decode($response, TRUE);
			}else{
				$response = array('error' => 'Yes', "msg" => $err);
			}
			
			return $response;
			
		} catch(Exception $e) {
			echo $e->getMessage();
		}
    }
	
	private function getProjectDetail( $project_id )
    {
		try {
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => 'https://api.opensolar.com/api/orgs/'.$this->org_id.'/projects/'.$project_id,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FAILONERROR	=> true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'GET',
				CURLOPT_HTTPHEADER => array(
					'Authorization: Bearer '.$this->token,
				),
			));

			$response 	= curl_exec($curl);
			$err 		= curl_error($curl);
			curl_close($curl);
			
			if ( !$err) {
				$response = json_decode($response, TRUE);
			}else{
				$response = array('error' => 'Yes', "msg" => $err);
			}
			
			return $response;
			
		} catch(Exception $e) {
			echo $e->getMessage();
		}
    }
	
	private function getProjectSystemDetail( $project_id )
    {
		try {
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => 'https://api.opensolar.com/api/orgs/'.$this->org_id.'/projects/'.$project_id.'/systems/details/',
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FAILONERROR	=> true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'GET',
				CURLOPT_HTTPHEADER => array(
					'Authorization: Bearer '.$this->token,
				),
			));

			$response 	= curl_exec($curl);
			$err 		= curl_error($curl);
			curl_close($curl);
			
			if ( !$err) {
				$response = json_decode($response, TRUE);
			}else{
				$response = array('error' => 'Yes', "msg" => $err);
			}
			
			return $response;
			
		} catch(Exception $e) {
			echo $e->getMessage();
		}
    }
	
	private function getSystemImage( $project_id, $system_uid )
    {
		try {
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => 'https://api.opensolar.com/api/orgs/'.$this->org_id.'/projects/'.$project_id.'/systems/'.$system_uid.'/image/?width=500&height=500',
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'GET',
				CURLOPT_BINARYTRANSFER => true,
				CURLOPT_HTTPHEADER => array(
					'Authorization: Bearer '.$this->token,
					'Content-Type : image/jpeg'
				),
			));

			$response = curl_exec($curl);
			$err 		= curl_error($curl);
			if ( !$err) {
				
				$response = array(
					'error' => 'No',
					'msg'	=> base64_encode($response)
				);
				
			}else{
				$response = array('error' => 'Yes', "msg" => $err);
			}
			
			//$img=base64_encode($response);
			//echo '<img alt="105x105" class="img-responsive" src="data:image/jpg;charset=utf8;base64,'.$img.'"/>';die;
			
			curl_close($curl);
			return $response;
			
		} catch(Exception $e) {
			echo $e->getMessage();
		}
    }
	
	private function smart_ease_request( $parameter ){
		
		try {
			
			$url_string="";
			foreach($parameter as $key => $value){
				$url_string.="&".$key."=".$value;
			}
			
			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => 'https://webapi.energyease.com.au/payment?token=cjaZ1AQXcFwb&applicantName=paul&internalRef=&financeType=RENT&equipmentCode=SOL&source=2&billBeforeSolar=&billTypeBeforeSolar=&billAfterSolar=&billTypeAfterSolar=&inflationIndex=1'.$url_string,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'GET',
			));

			$response = curl_exec($curl);
			$err 		= curl_error($curl);
			
			if ( !$err) {
				$response = json_decode($response, TRUE);
				
			}else{
				$response = array('error' => 'Yes', "msg" => $err);
			}
			return $response;
			
		} catch(Exception $e) {
			echo $e->getMessage();
		}
	}
	
	public function residential_project_data( $project_id=null ){
		
		$project_detail = $this->getProjectDetail( $project_id );
		
		if( !array_key_exists("error", $project_detail)){
			
			$system_detail 	= $this->getProjectSystemDetail( $project_id );
			$system_detail	= $system_detail['systems'][0];
			
			$system_uid 	= $system_detail['uuid'];
			
			$project_data = array(
				'installation_data' => array(
					'pv_system_size'		=> $project_detail['systems'][0]['kw_stc'],
					'mcsSystemPanelAzimuth' => ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsSystemPanelAzimuth'] : ""),
					'mcsSystemPanelTilt' 	=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsSystemPanelTilt'] : ""),
					'mcsPostCodeRegion' 	=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsPostCodeRegion'] : "" ),
				),
				'performance_calculations'	=> array(
					'mcsSpecificYieldBeforeShading' => ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsSpecificYieldBeforeShading'] : ""),
					'shadingFactor'				=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['shadingFactor'] : ""),
					'estimated_annual_output'	=> ROUND($system_detail['data']['output']['annual'])
				),
				'estimated_self_consumption' => array(
					'mcsOccupancyArchetype'			=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsOccupancyArchetype'] : ""),
					'annual_consumption'			=> $system_detail['data']['consumption']['usage_annual'],
					'annual_electricity_generation'	=> ROUND($system_detail['data']['output']['annual']),
					'self_consumption_kwh'			=> ROUND($system_detail['data']['consumption']['self_consumption_kwh_no_battery'],2),
					'grid_independence'				=> $system_detail['data']['consumption']['grid_independence_percentage_no_battery'],
				)
			);
			
			$proposed_bill 			 = $system_detail['data']['bills']['proposed'];
			$annual_electricity_generation	= 0;
			foreach($proposed_bill as $bill){
				$annual_electricity_generation = $bill['bills_yearly'][0]['annual']['solar_generation_kwh'];
				$project_data['estimated_pv_self_consumption_EESS']['expected_solar_PV_self_consumption'] = $bill['bills_yearly'][0]['annual']['self_consumption_kwh'];
				$project_data['estimated_pv_self_consumption_EESS']['grid_electricity_independence'] 		= ($bill['bills_yearly'][0]['annual']['grid_independence_fraction']*100);
				
				$project_data['estimated_pv_self_consumption_EESS']['assumed_usable_storage_capacity']		= ( !empty($project_detail['systems'][0]['batteries']) ? ($system_detail['data']['batteries'][0]['kwh_optimal'] * $system_detail['data']['batteries'][0]['efficiency_factor']) : "");
			}
			
			$project_data['system_image'] = $this->getSystemImage( $project_id, $system_uid)['msg'];
			$project_data['annual_electricity_generation'] = $annual_electricity_generation;
			
			return array(
				'error' 		=> "No",
				'project_data'	=> $project_data,
				'message'		=> "",
			);
			
		}else{
			
			return array(
				'error' 		=> "Yes",
				'project_data'	=> [],
				'message'		=> "Something went wrong while fetching data from Opensolar"
			);
		}
	}
	
	
	public function commercial_project_data( $project_id, $solarsystemcost ){
		
		$this->data['info']['pricing']['solarsystemcost'] = $solarsystemcost;
		
		$project_detail = $this->getProjectDetail( $project_id );
		
		if( ! array_key_exists("error", $project_detail)){
			
			$system_detail 	= $this->getProjectSystemDetail( $project_id );
			$system_detail	= $system_detail['systems'][0];
			
			$project_data = array(
				'lat'					=> $project_detail['lat'],
				'lon'					=> $project_detail['lon'],
				'kw_stc' 			 	=> $project_detail['systems'][0]['kw_stc'],
				'price_including_tax' 	=> $project_detail['systems'][0]['price_including_tax'],
				'price_excluding_tax' 	=> $project_detail['systems'][0]['price_excluding_tax'],
				'net_profit' 			=> $project_detail['systems'][0]['net_profit'],
				'module_quantity' 		=> $project_detail['systems'][0]['module_quantity'],
				'co2_tons_lifetime' 	=> ceil($project_detail['systems'][0]['co2_tons_lifetime']),
				'output_annual_kwh' 	=> ceil($project_detail['systems'][0]['output_annual_kwh']),
				'panels' 				=> $project_detail['systems'][0]['modules'],
				'inverters' 			=> $project_detail['systems'][0]['inverters'],
				'batteries' 			=> $project_detail['systems'][0]['batteries'],
				'others' 				=> $project_detail['systems'][0]['others'],
				'utility_tariff_or_guess' => array(
					'bill_frequency' 	=> $project_detail['utility_tariff_or_guess']['data']['bill_frequency'],
					'energy_charges'	=> array(
						'value'	=> $project_detail['utility_tariff_or_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['value'],
						'units'	=> $project_detail['utility_tariff_or_guess']['data']['energy_charges'][0]['tou_periods'][0]['blocks'][0]['units']
					),
					'fixed_charges' => (array_key_exists(0,$project_detail['utility_tariff_or_guess']['data']['fixed_charges']) ? $project_detail['utility_tariff_or_guess']['data']['fixed_charges'][0] : 0),
					'export_credits' => array(
						'value'	=> (!empty($project_detail['utility_tariff_or_guess']['data']['export_credits']) ? $project_detail['utility_tariff_or_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['value'] : ""),
						'units'	=> (!empty($project_detail['utility_tariff_or_guess']['data']['export_credits']) ? $project_detail['utility_tariff_or_guess']['data']['export_credits'][0]['tou_periods'][0]['blocks'][0]['units'] : "")
					)
				),
				'system' => array(
					'uuid' 				=> $system_detail['uuid'],
					'annual_output'		=> ceil($system_detail['data']['output']['annual']),
					'monthly_output'	=> $system_detail['data']['output']['monthly'],
					'environmentals'	=> $system_detail['data']['environmentals'],
					'pricing'			=> array(
						'system_price_excluding_tax' 	=> $system_detail['data']['pricing']['system_price_excluding_tax'],
						'system_price_including_tax' 	=> $system_detail['data']['pricing']['system_price_including_tax'],
						'system_price_payable' 			=> $system_detail['data']['pricing']['system_price_payable'],
					),
					'consumption'		=> $system_detail['data']['consumption']
				),
				'bills'	=> array(
					'current' 		=> $this->current_bill_data( $system_detail['data']['bills']['current'] ),
					'proposed'		=> $this->proposed_bill_data( $system_detail['data']['bills']['proposed'] )[0]
				),
				'installation_data' => array(
					'pv_system_size'		=> $project_detail['systems'][0]['kw_stc'],
					'mcsSystemPanelAzimuth' => ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsSystemPanelAzimuth'] : ""),
					'mcsSystemPanelTilt' 	=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsSystemPanelTilt'] : ""),
					'mcsPostCodeRegion' 	=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['mcsPostCodeRegion'] : ""),
				),
				'performance_calculations'	=> array(
					'shadingFactor'				=> ( !empty($system_detail['data']['mcs']) ? $system_detail['data']['mcs']['shadingFactor'] : ""),
					'estimated_annual_output'	=> ceil($system_detail['data']['output']['annual'])
				),
				'estimated_self_consumption' => array(
					'annual_consumption'			=> $system_detail['data']['consumption']['usage_annual'],
					'annual_electricity_generation'	=> $project_detail['systems'][0]['kw_stc'],
					'self_consumption_kwh'			=> round($system_detail['data']['consumption']['self_consumption_kwh_no_battery'],2),
					'grid_independence'				=> $system_detail['data']['consumption']['grid_independence_percentage_no_battery'],
				)
				
			);
			
			$current_monthly_data 			 = $project_data['bills']['current'][0]['annual']['monthly'];
			$proposed_monthly_bill 			 = $project_data['bills']['proposed'][0]['annual']['monthly'];
			
			$proposed_monthly_data = array();
			foreach($proposed_monthly_bill as $key => $monthly_bill){
				$proposed_monthly_data[] = array(
					'total_kwh_generated' 				=> ceil($monthly_bill['total_kwh_generated']),
					'total_kwh_usage' 					=> ceil($monthly_bill['total_kwh_usage']),
					'total_kwh_drawn_from_grid' 		=> ceil($monthly_bill['total_kwh_drawn_from_grid']),
					'total_kwh_export_to_grid'  		=> ceil($monthly_bill['total_kwh_export_to_grid']),
					'feed_in_tariff'  					=> ceil($monthly_bill['feed_in_tariff']),
					'total_utility_bill_before_solar' 	=> ceil($current_monthly_data[$key]['total_utility_bill_only']),
					'total_utility_bill_after_solar'	=> ceil($monthly_bill['total_utility_bill_only']),
					'estimated_savings'					=> ceil($current_monthly_data[$key]['total_utility_bill_only'] -$monthly_bill['total_utility_bill_only'])
				);
			}
			
			$project_data['proposed_monthly_data'] = $proposed_monthly_data;
			$project_data['proposed_yearly_saving'] = $this->proposed_yearly_saving($project_data['bills']['current'], $project_data['bills']['proposed']);
			
			$system_uid = $project_data['system']['uuid'];
			$project_data['system_image'] = $this->getSystemImage( $project_id, $system_uid)['msg'];
			
			$project_data['environmentals'] = $project_data['system']['environmentals'];
			
			$project_data['monthly_generated_graph'] = $this->monthly_generated_graph( $proposed_monthly_data );
			
			$project_data['first_year_saving_graph'] = $this->first_year_saving_graph( $proposed_monthly_data );
			$project_data['annual_cumulative_graph'] = $this->annual_cumulative_graph( $project_data['proposed_yearly_saving'] );
			
			
			
			
			$finance_terms = array(36,48,60,72);
			$finance_data = array();
			foreach($finance_terms as $terms){
				
				$data = array(
					'homeBasedBusiness' => false,
					'amount'			=> $this->data['info']['pricing']['solarsystemcost'],
					'term'				=> $terms,
					'includeChart'		=> false
				);
				
				$finance_data[$terms] = $this->smart_ease_request( $data );
			}
			
			$project_data['finance_detail'] = $finance_data;
			$project_data['first_year_saving_graph'] = $this->first_year_saving_graph( $proposed_monthly_data );
			$project_data['monthly_generated_graph'] = $this->monthly_generated_graph( $proposed_monthly_data );
			$project_data['annual_cumulative_graph'] = $this->annual_cumulative_graph( $project_data['proposed_yearly_saving'] );
			
			$project_data['first_year_saving_data']	= $this->first_year_saving_graph( $proposed_monthly_data, $is_chartjs="Yes" );
			$project_data['monthly_generated_data']	= $this->monthly_generated_graph( $proposed_monthly_data, $is_chartjs="Yes" );
			$project_data['annual_cumulative_data']	= $this->annual_cumulative_graph( $project_data['proposed_yearly_saving'], $is_chartjs="Yes"  );
			
		}
		
		return $project_data;
	}
	
	private function monthly_bill( $yearly_data ){
		
		$monthwise_data = array();
		if(array_key_exists("monthly", $yearly_data)){
		
			foreach($yearly_data['monthly'] as $data){
				
				$monthwise_data[] = array(
					'feed_in_tariff_components' => array(
						'total'				=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['feed_in_tariff_components'][0]['total'] : 0),
						'units_billed'		=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['feed_in_tariff_components'][0]['units_billed'] : 0),
						'inflation_factor' 	=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['feed_in_tariff_components'][0]['inflation_factor'] : 0),
						'value'				=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['feed_in_tariff_components'][0]['tier_breakdown'][0]['value'] : 0),
						'units'				=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['feed_in_tariff_components'][0]['tier_breakdown'][0]['units'] : 0),
					),
					'usage_charge_components' => array(
						'total'				=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['usage_charge_components'][0]['total'] : 0 ),
						'units_billed'		=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['usage_charge_components'][0]['units_billed'] : 0 ),
						'inflation_factor' 	=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['usage_charge_components'][0]['inflation_factor'] : 0 ),
						'value'				=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['usage_charge_components'][0]['tier_breakdown'][0]['value'] : 0 ),
						'units'				=> ( array_key_exists('feed_in_tariff_components', $data) ? $data['breakdown']['usage_charge_components'][0]['tier_breakdown'][0]['units'] : 0 ),
					),
					'fixed_charge_components' => array(
						'total'			=> ( array_key_exists('fixed_charge_components', $data) ? $data['breakdown']['fixed_charge_components'][0]['total'] : 0 ),
						'units_billed'	=> ( array_key_exists('fixed_charge_components', $data) ? $data['breakdown']['fixed_charge_components'][0]['units_billed'] : 0 ),
						'inflation_factor' => ( array_key_exists('fixed_charge_components', $data) ? $data['breakdown']['fixed_charge_components'][0]['inflation_factor'] : 0 ),
						'value'	=> ( array_key_exists('fixed_charge_components', $data) ? $data['breakdown']['fixed_charge_components'][0]['value'] : 0),
						'units'	=> ( array_key_exists('fixed_charge_components', $data) ? $data['breakdown']['fixed_charge_components'][0]['units'] : 0 ),
					),
					'net_kwh_usage' 			=> ceil($data['net_kwh_usage']),
					'total_kwh_usage' 			=> ceil($data['total_kwh_usage']),
					'total_kwh_generated' 		=> ceil($data['total_kwh_generated']),
					'total_kwh_drawn_from_grid' => ceil($data['total_kwh_drawn_from_grid']),
					'total_kwh_export_to_grid' 	=> ceil($data['total_kwh_export_to_grid']),
					'usage_charges' 			=> ceil($data['usage_charges']),
					'feed_in_tariff' 			=> ceil($data['feed_in_tariff']),
					'fixed_charges' 			=> ceil($data['fixed_charges']),
					'total_excluding_tax' 		=> ceil($data['total_excluding_tax']),
					'total_utility_bill_only' 	=> ceil($data['total_utility_bill_only']),
				);
			}
		}
			
		return $monthwise_data;
	}
	
	private function current_bill_data( $yearly_current_bill ){
		
		$current_bill_data = array();
		foreach($yearly_current_bill['bills_yearly'] as $yearly_bill){
			
			$current_bill_data[] = array(
				'bill_frequency' 		=> $yearly_current_bill['bill_frequency'],
				'utility_tariff_code' 	=> $yearly_current_bill['utility_tariff_code'],
				'annual' => array(
					'total' 					=> ($yearly_bill['annual']['total']),
					'total_utility_bill_only' 	=> ($yearly_bill['annual']['total_utility_bill_only']),
					'total_kwh_drawn_from_grid' => ($yearly_bill['annual']['total_kwh_drawn_from_grid']),
					'total_kwh_export_to_grid'  => ($yearly_bill['annual']['total_kwh_export_to_grid']),
					'usage_charges'  			=> ($yearly_bill['annual']['usage_charges']),
					'fixed_charges'  			=> ($yearly_bill['annual']['fixed_charges']),
					'feed_in_tariff'  			=> ($yearly_bill['annual']['feed_in_tariff']),
					'solar_generation_kwh'  	=> ($yearly_bill['annual']['solar_generation_kwh']),
					'self_consumption_kwh'  	=> ($yearly_bill['annual']['self_consumption_kwh']),
					'utility_tariff_code'		=> ($yearly_bill['annual']['self_consumption_kwh']),
					'feed_in_tariff_components' => array(
						'total'			=> (array_key_exists('feed_in_tariff_components', $yearly_bill['annual']['breakdown']) ?$yearly_bill['annual']['breakdown']['feed_in_tariff_components'][0]['total'] : ""),
						'units_billed'	=> (array_key_exists('feed_in_tariff_components', $yearly_bill['annual']['breakdown']) ?$yearly_bill['annual']['breakdown']['feed_in_tariff_components'][0]['units_billed'] : ""),
						'inflation_factor' => (array_key_exists('feed_in_tariff_components', $yearly_bill['annual']['breakdown']) ?$yearly_bill['annual']['breakdown']['feed_in_tariff_components'][0]['inflation_factor'] : ""),
						'value'			=> (array_key_exists('feed_in_tariff_components', $yearly_bill['annual']['breakdown']) ?$yearly_bill['annual']['breakdown']['feed_in_tariff_components'][0]['tier_breakdown'][0]['value'] : ""),
						'units'			=> (array_key_exists('feed_in_tariff_components', $yearly_bill['annual']['breakdown']) ?$yearly_bill['annual']['breakdown']['feed_in_tariff_components'][0]['tier_breakdown'][0]['units'] : ""),
					),
					'usage_charge_components'	=> array(
						'total'			=> $yearly_bill['annual']['breakdown']['usage_charge_components'][0]['total'],
						'units_billed'	=> $yearly_bill['annual']['breakdown']['usage_charge_components'][0]['units_billed'],
						'inflation_factor' => $yearly_bill['annual']['breakdown']['usage_charge_components'][0]['inflation_factor'],
						'value'	=> $yearly_bill['annual']['breakdown']['usage_charge_components'][0]['tier_breakdown'][0]['value'],
						'units'	=> $yearly_bill['annual']['breakdown']['usage_charge_components'][0]['tier_breakdown'][0]['units'],
					),
					'fixed_charge_components'	=> array(
						'total'			=> ( array_key_exists('fixed_charge_components', $yearly_bill['annual']['breakdown']) ? $yearly_bill['annual']['breakdown']['fixed_charge_components'][0]['total'] : 0 ),
						'units_billed'	=> ( array_key_exists('fixed_charge_components', $yearly_bill['annual']['breakdown']) ? $yearly_bill['annual']['breakdown']['fixed_charge_components'][0]['units_billed'] : 0 ),
						'inflation_factor' => ( array_key_exists('fixed_charge_components', $yearly_bill['annual']['breakdown']) ? $yearly_bill['annual']['breakdown']['fixed_charge_components'][0]['inflation_factor'] : 0),
						'value'	=> ( array_key_exists('fixed_charge_components', $yearly_bill['annual']['breakdown']) ? $yearly_bill['annual']['breakdown']['fixed_charge_components'][0]['value'] : 0 ),
						'units'	=> ( array_key_exists('fixed_charge_components', $yearly_bill['annual']['breakdown']) ? $yearly_bill['annual']['breakdown']['fixed_charge_components'][0]['units'] : 0 ),
					),
					'monthly' => $this->monthly_bill( $yearly_bill )
				),
			);
		}
		return $current_bill_data;
		
	}
	
	private function proposed_bill_data( $yearly_current_bill ){
		
		$proposed_bill_data = array();
		foreach($yearly_current_bill as $yearly_bill){
			$current_bill_data[] = $this->current_bill_data( $yearly_bill );
		}
		return $current_bill_data;
	}
	
	private function proposed_yearly_saving( $current_data, $proposed_data ){
		
		$yearly_saving_data = array();
		if(!empty($proposed_data)){
			
			$cumulativeSum = 0;
			
			foreach($proposed_data as $key => $data){
				
				$cumulativeSum+=( ( $current_data[$key]['annual']['total_utility_bill_only'] - $data['annual']['total_utility_bill_only']) - ($key == 0 ? $this->data['info']['pricing']['solarsystemcost'] : 0)); 
				
				$yearly_saving_data[] = array(
					'electricity_consumption'			=> $current_data[$key]['annual']['total_kwh_drawn_from_grid'],
					'solar_generation_kwh' 				=> $data['annual']['solar_generation_kwh'],
					'current_total_utility_bill_only' 	=> $current_data[$key]['annual']['total_utility_bill_only'],
					'proposed_total_utility_bill_only' 	=> $data['annual']['total_utility_bill_only'],
					'annual_saving'						=> ($current_data[$key]['annual']['total_utility_bill_only'] - $data['annual']['total_utility_bill_only']),
					'system_cost'						=> ($key == 0 ? $this->data['info']['pricing']['solarsystemcost'] : 0),
					'net_saving'						=> ( ( $current_data[$key]['annual']['total_utility_bill_only'] - $data['annual']['total_utility_bill_only']) - ($key == 0 ? $this->data['info']['pricing']['solarsystemcost'] : 0)),
					'cumulative_impacts'				=> $cumulativeSum
				);
				
			}
		}
		return $yearly_saving_data;
	}
	
	private function first_year_saving_graph( $monthly_data, $is_chartjs="No" ){
		
		$monthly_old_bill = array();
		$monthly_new_bill = array();
		
		/*
		 * Chart data
		 */
		
		if( !empty($monthly_data)){
			foreach($monthly_data as $key => $data){
				$monthly_old_bill[] = $data['total_utility_bill_before_solar'];
				$monthly_new_bill[] = $data['total_utility_bill_after_solar'];
			}
		}
		
		$data = array(
			'Old bill' =>  ceil(array_sum($monthly_old_bill) / count($monthly_old_bill)),
			'New bill' =>  ceil(array_sum($monthly_new_bill) / count($monthly_new_bill)),
		);
		
		if($is_chartjs == "Yes"){
			return $data;
		}
		
		/*
		 * Chart settings and create image
		 */

		// Image dimensions
		$imageWidth = 700;
		$imageHeight = 400;

		// Grid dimensions and placement within image
		$gridTop = 40;
		$gridLeft = 50;
		$gridBottom = 340;
		$gridRight = 650;
		$gridHeight = $gridBottom - $gridTop;
		$gridWidth = $gridRight - $gridLeft;

		// Bar and line width
		$lineWidth = 1;
		$barWidth = 20;

		// Font settings
		$font = FCPATH.'vendor'.DIRECTORY_SEPARATOR.'mpdf'.DIRECTORY_SEPARATOR.'mpdf'.DIRECTORY_SEPARATOR.'ttfonts'.DIRECTORY_SEPARATOR.'Poppins-Regular.ttf';
		$fontSize = 10;

		// Margin between label and axis
		$labelMargin = 8;

		// Max value on y-axis
		$yMaxValue = max($data)+100;

		// Distance between grid lines on y-axis
		$yLabelSpan = 40;

		// Init image
		$chart = imagecreate($imageWidth, $imageHeight);

		// Setup colors
		$backgroundColor = imagecolorallocate($chart, 255, 255, 255);
		$axisColor = imagecolorallocate($chart, 85, 85, 85);
		$labelColor = $axisColor;
		$gridColor = imagecolorallocate($chart, 212, 212, 212);
		$barColor = imagecolorallocate($chart, 47, 133, 217);

		imagefill($chart, 0, 0, $backgroundColor);

		imagesetthickness($chart, $lineWidth);

		/*
		 * Print grid lines bottom up
		 */

		for($i = 0; $i <= $yMaxValue; $i += $yLabelSpan) {
			$y = $gridBottom - $i * $gridHeight / $yMaxValue;

			// draw the line
			imageline($chart, $gridLeft, $y, $gridRight, $y, $gridColor);

			// draw right aligned label
			$labelBox = imagettfbbox($fontSize, 0, $font, strval($i));
			$labelWidth = $labelBox[4] - $labelBox[0];

			$labelX = $gridLeft - $labelWidth - $labelMargin;
			$labelY = $y + $fontSize / 2;

			imagettftext($chart, $fontSize, 0, $labelX, $labelY, $labelColor, $font, strval($i));
		}

		/*
		 * Draw x- and y-axis
		 */

		imageline($chart, $gridLeft, $gridTop, $gridLeft, $gridBottom, $axisColor);
		imageline($chart, $gridLeft, $gridBottom, $gridRight, $gridBottom, $axisColor);

		/*
		 * Draw the bars with labels
		 */

		$barSpacing = $gridWidth / count($data);
		$itemX = $gridLeft + $barSpacing / 2;

		foreach($data as $key => $value) {
			// Draw the bar
			$x1 = $itemX - $barWidth / 2;
			$y1 = $gridBottom - $value / $yMaxValue * $gridHeight;
			$x2 = $itemX + $barWidth / 2;
			$y2 = $gridBottom - 1;

			imagefilledrectangle($chart, $x1, $y1, $x2, $y2, $barColor);

			// Draw the label
			$labelBox = imagettfbbox($fontSize, 0, $font, $key);
			$labelWidth = $labelBox[4] - $labelBox[0];

			$labelX = $itemX - $labelWidth / 2;
			$labelY = $gridBottom + $labelMargin + $fontSize;

			imagettftext($chart, $fontSize, 0, $labelX, $labelY, $labelColor, $font, $key);

			$itemX += $barSpacing;
		}
		
		ob_start();
		imagepng($chart);
		$imageData = ob_get_clean();
		return base64_encode($imageData);
	}
	
	private function monthly_generated_graph( $monthly_data, $is_chartjs="No" ){
		
		$months = array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
		
		/*
		 * Chart data
		 */
		$graph_data = array();
		
		if($is_chartjs == "Yes"){
			
			$generated_data = [];
			$consumption_data = [];
			
			if( !empty($monthly_data)){
				foreach($monthly_data as $key => $data){
					$generated_data[] = ROUND($data['total_kwh_generated']/days_in_month(($key+1),date('Y')));
					$consumption_data[] = ROUND($data['total_kwh_usage']/days_in_month(($key+1),date('Y')));
				}
			}
			
			return array(
				'months' 			=> $months,
				'generated_data' 	=> $generated_data,
				'consumption_data' 	=> $consumption_data,
			);
			
			
		}else{
			
			if( !empty($monthly_data)){
				foreach($monthly_data as $key => $data){
					$graph_data['months'][]			= $months[$key];
					$graph_data['genetaed'][] 		= ROUND($data['total_kwh_generated']/days_in_month(($key+1),date('Y')));
					$graph_data['consumption'][] 	= ROUND($data['total_kwh_usage']/days_in_month(($key+1),date('Y')));
				}
			}
			
			$months 	= $graph_data['months'];
			$generated 	= $graph_data['genetaed'];
			$consumed 	= $graph_data['consumption'];
			
			$totalBars = count($months);
			$barWidth = 30;
			$spacing = 20;
			$margin = 50;
			$height = 400;

			// ­ЪДа Calculate optimal width
			$chartWidth = $totalBars * ($barWidth + $spacing) - $spacing;
			$width = $margin * 2 + $chartWidth;

			$maxValue = max(max($generated), max($consumed));

			// Create image
			$image = imagecreatetruecolor($width, $height);

			// Colors
			$white     = imagecolorallocate($image, 255, 255, 255);
			$black     = imagecolorallocate($image, 0, 0, 0);
			$barColor  = imagecolorallocate($image, 0, 102, 204);
			$areaColor = imagecolorallocatealpha($image, 200, 200, 200, 60);
			$lineColor = imagecolorallocate($image, 100, 100, 100);
			$gray      = imagecolorallocate($image, 220, 220, 220);

			// Fill background
			imagefill($image, 0, 0, $white);

			// Horizontal grid
			$step = 5;
			for ($i = 0; $i <= $maxValue; $i += $step) {
				$y = $height - $margin - ($i / $maxValue) * ($height - 2 * $margin);
				imageline($image, $margin, $y, $width - $margin, $y, $gray);
				imagestring($image, 2, 10, $y - 7, $i, $black);
			}

			// Bars
			for ($i = 0; $i < $totalBars; $i++) {
				$x = $margin + $i * ($barWidth + $spacing);
				$barHeight = ($generated[$i] / $maxValue) * ($height - 2 * $margin);
				$y1 = $height - $margin;
				$y2 = $y1 - $barHeight;
				imagefilledrectangle($image, $x, $y2, $x + $barWidth, $y1, $barColor);
				imagestring($image, 2, $x, $y1 + 5, $months[$i], $black);
			}

			// Area points
			$points = [];
			for ($i = 0; $i < $totalBars; $i++) {
				$x = $margin + $i * ($barWidth + $spacing) + ($barWidth / 2);
				$y = $height - $margin - ($consumed[$i] / $maxValue) * ($height - 2 * $margin);
				$points[] = $x;
				$points[] = $y;
			}
			$points[] = $margin + ($totalBars - 1) * ($barWidth + $spacing) + ($barWidth / 2);
			$points[] = $height - $margin;
			$points[] = $margin + ($barWidth / 2);
			$points[] = $height - $margin;

			imagefilledpolygon($image, $points, count($points) / 2, $areaColor);

			// Area line
			for ($i = 0; $i < $totalBars - 1; $i++) {
				$x1 = $margin + $i * ($barWidth + $spacing) + ($barWidth / 2);
				$y1 = $height - $margin - ($consumed[$i] / $maxValue) * ($height - 2 * $margin);
				$x2 = $margin + ($i + 1) * ($barWidth + $spacing) + ($barWidth / 2);
				$y2 = $height - $margin - ($consumed[$i + 1] / $maxValue) * ($height - 2 * $margin);
				imageline($image, $x1, $y1, $x2, $y2, $lineColor);
			}

			// LEGEND - centered at top
			$legendY = 10;
			$legendXStart = ($width / 2) - 150;

			// Generation
			imagefilledrectangle($image, $legendXStart, $legendY, $legendXStart + 15, $legendY + 10, $barColor);
			imagestring($image, 3, $legendXStart + 20, $legendY, 'GENERATION (kWh/day)', $black);

			// Consumption
			$legendX2 = $legendXStart + 200;
			imagefilledrectangle($image, $legendX2, $legendY, $legendX2 + 15, $legendY + 10, imagecolorallocate($image, 200, 200, 200));
			imagestring($image, 3, $legendX2 + 20, $legendY, 'CONSUMPTION (kWh/day)', $black);

			
			ob_start();
			imagepng($image);
			
			$imageData = ob_get_clean();
			$base64Image = base64_encode($imageData);
			return $base64Image;
		}	
		
	}
	
	private function annual_cumulative_graph( $yearly_saving, $is_chartjs="No" ){
		
		/*
		 * Chart data
		 */
		$graph_data = array();
		if($is_chartjs == "Yes"){
			
			$years 	= array();
			$saving = array();
			
			if( !empty($yearly_saving)){
				$i=1;
				foreach($yearly_saving as $key => $data){
					
					$year = date('y',now());
					$years[] = $year + $i;
					$saving[] = round($data['cumulative_impacts'],2);
					$i++;
				}
			}
			
			return array(
				'years'  => $years,
				'saving' => $saving
			);
			
		}else{
			
			if( !empty($yearly_saving)){
				$i=1;
				foreach($yearly_saving as $key => $data){
					
					$year = date('y',now());
					$years[] = $year + $i;
					$saving[] = round($data['cumulative_impacts'],2);
					$i++;
				}
			}
			
			$data = array(
				'years'  => $years,
				'saving' => $saving
			);
			
		}
		
		// Data setup
		$years = $data["years"];
		$savings = $data["saving"];
		$totalBars = count($years);

		// Chart config
		$barWidth = 20;
		$spacing = 15;
		$margin = 60;
		$height = 400;
		$chartWidth = $totalBars * ($barWidth + $spacing) - $spacing;
		$width = $margin * 2 + $chartWidth;

		// Create image
		$image = imagecreatetruecolor($width, $height);

		// Colors
		$white = imagecolorallocate($image, 255, 255, 255);
		$black = imagecolorallocate($image, 0, 0, 0);
		$barPositive = imagecolorallocate($image, 0, 153, 0);   // Green
		$barNegative = imagecolorallocate($image, 204, 0, 0);   // Red
		$gray = imagecolorallocate($image, 200, 200, 200);

		// Fill background
		imagefill($image, 0, 0, $white);

		// Determine scale
		$minVal = min($savings);
		$maxVal = max($savings);
		$range = $maxVal - $minVal;

		$scale = ($height - 2 * $margin) / $range;
		$zeroY = $height - $margin + $minVal * $scale; // Y-position of 0-value line

		// Draw Y-axis grid & labels
		$steps = 6;
		for ($i = 0; $i <= $steps; $i++) {
			$val = $minVal + ($range / $steps) * $i;
			$y = $height - $margin - ($val - $minVal) * $scale;
			imageline($image, $margin, $y, $width - $margin, $y, $gray);
			imagestring($image, 2, 5, $y - 7, number_format($val, 0), $black);
		}

		// Draw bars
		for ($i = 0; $i < $totalBars; $i++) {
			$x = $margin + $i * ($barWidth + $spacing);
			$value = $savings[$i];
			$barHeight = abs($value) * $scale;
			$y1 = $zeroY;
			$y2 = ($value >= 0) ? $zeroY - $barHeight : $zeroY + $barHeight;

			imagefilledrectangle($image, $x, $y1, $x + $barWidth, $y2, $value >= 0 ? $barPositive : $barNegative);
			imagestringup($image, 2, $x + 3, $zeroY + 15, $years[$i], $black); // vertical year labels
		}

		// Draw X-axis zero line
		imageline($image, $margin, $zeroY, $width - $margin, $zeroY, $black);

		// Add axis labels
		imagestring($image, 4, $width / 2 - 50, 10, 'Annual Cumulative Savings', $black);
		imagestring($image, 3, 10, $margin - 40, '(kWh Savings)', $black);
		
		
		ob_start();
		imagepng($image);
		
		$imageData = ob_get_clean();
		$base64Image = base64_encode($imageData);
		
		return $base64Image;
		
	}
}
