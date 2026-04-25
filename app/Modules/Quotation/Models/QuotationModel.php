<?php

namespace Modules\Quotation\Models;

use App\Models\BaseModel;

class QuotationModel extends BaseModel
{
	protected function initialize(): void
	{
		parent::initialize();
		
		helper('date');
	}
	
	public function quotation_data( $lead_id ){
		
		$builder = $this->db->table('leads l');
		$builder->select("l.id as lead_id, l.first_name, l.last_name, CONCAT_WS(' ', l.title, l.first_name, l.last_name) as customer_name, l.phone_no, l.mobile_no, l.email, l.address, l.suburb, l.state, l.postcode, CONCAT_WS(' ', l.address, l.suburb, l.state, l.postcode) as customer_address, sr.alias_name as sales_rep, sr.email as sales_rep_email, sr.phone_no as sales_rep_no,
		sl.quotation_sent_on, sl.scheduled_install_date, sl.rebate_applied, sl.system_type, sl.quotation_approved, sl.quotation_status, sl.quotation_approved_date, sl.customer_signature, sl.name_to_printed");
		$builder->join('users_list sr', ' sr.id = l.sales_rep_id', 'LEFT');
		$builder->join('tbl_sale_lead sl', ' sl.lead_id = l.id', 'LEFT');
		$builder->where('l.id', $lead_id);
		$query = $builder->get();
		$data = $query->getRowArray();
		
		if(!empty($data)){
			
			$data['contact_no'] = merge_contact_no($data['phone_no'], $data['phone_no'], ' ,');
		}
		return $this->formated_data($data);
		
	}
	
	private function formated_data( $data ){

		$data['quotation_no'] 		= $data['lead_id']."/".sprintf('%02s', ($data['quotation_no'] ?? 1));
		$data['quotation_sent_on'] 	= (mysql_date($data['quotation_sent_on']) == "" ? date('d-M-Y', now()) : date_display($data['quotation_sent_on']));

		$data['pc_zone']			= pc_zone($data['postcode'], $data['scheduled_install_date']);

		$data['systems']			= $this->lead_system_data( $data['lead_id'] );

		// Site specific details from dynamic fields (installation_detail module)
		$data['site_details']		= $this->getSiteDetails($data['lead_id']);

		// Effective date: use sale_date from tbl_sale_lead, fallback to quotation_sent_on
		$saleRow = $this->db->table('tbl_sale_lead')->select('sale_date')->where('lead_id', $data['lead_id'])->get()->getRowArray();
		$data['effective_date'] = !empty($saleRow['sale_date']) ? $saleRow['sale_date'] : null;

		// Solar ROI — fetch from Google Solar API (cached)
		$data = $this->attachSolarRoi($data);

		return $data;

	}

	/**
	 * Get site-specific details using DynamicFormService.
	 * Uses the 'installation_detail' module key.
	 */
	private function getSiteDetails(int $leadId): array
	{
		$svc    = new \App\Services\DynamicFormService();

		// Get sale_date for effective date filtering
		$saleRow = $this->db->table('tbl_sale_lead')->select('sale_date')->where('lead_id', $leadId)->get()->getRowArray();
		$effectiveDate = !empty($saleRow['sale_date']) ? $saleRow['sale_date'] : null;

		$fields = $svc->getFields('installation_detail', null, $effectiveDate);
		$values = $svc->getValues($leadId);

		// Build a clean array: field_name => ['label' => ..., 'value' => ..., 'type' => ...]
		// Only include fields where show_in_customer_portal = 1
		$details = [];
		foreach ($fields as $f) {
			if (empty($f['show_in_customer_portal'])) continue;
			$rawValue = $values[$f['id']] ?? '';

			// Resolve display value for select/radio from options
			$displayValue = $rawValue;
			if (in_array($f['type'], ['select', 'radio']) && !empty($f['options'])) {
				foreach ($f['options'] as $opt) {
					if ((string)($opt['option_value'] ?? '') === (string)$rawValue) {
						$displayValue = $opt['option_label'] ?? $rawValue;
						break;
					}
				}
			}

			// Skip "other" fields that are empty
			if (str_ends_with($f['name'], '_other') && empty($rawValue)) {
				continue;
			}

			$details[$f['name']] = [
				'label' => $f['label'],
				'value' => $displayValue,
				'raw'   => $rawValue,
				'type'  => $f['type'],
			];
		}

		return $details;
	}
	
	private function lead_system_data( $lead_id ){

		$builder = $this->db->table('tbl_lead_system_detail lsd');
		$builder->select("*");
		$builder->where('lsd.lead_id', $lead_id);
		$query    = $builder->get();
		$arSystem = $query->getResultArray();

		// Load solar insights once for all systems
		$solarInsights = null;
		if (!empty($arSystem)) {
			$lid = (int)$arSystem[0]['lead_id'];
			$cached = $this->db->table('tbl_google_solar_insights')->where('lead_id', $lid)->get()->getRowArray();
			if ($cached && !empty($cached['raw_json'])) {
				$rawData = json_decode($cached['raw_json'], true);
				$sp = $rawData['solarPotential'] ?? [];
				$solarInsights = [
					'max_panels'       => (int)($sp['maxArrayPanelsCount'] ?? 0),
					'max_sunshine'     => round((float)($sp['maxSunshineHoursPerYear'] ?? 0)),
					'usable_area_m2'   => round((float)($sp['maxArrayAreaMeters2'] ?? 0), 1),
					'whole_roof_m2'    => round((float)($sp['wholeRoofStats']['areaMeters2'] ?? 0), 1),
					'panel_w'          => (int)($sp['panelCapacityWatts'] ?? 400),
					'panel_h_m'        => (float)($sp['panelHeightMeters'] ?? 1.65),
					'panel_w_m'        => (float)($sp['panelWidthMeters'] ?? 0.99),
					'roof_segments'    => [],
				];
				foreach ($sp['roofSegmentStats'] ?? [] as $seg) {
					$solarInsights['roof_segments'][] = [
						'pitch'   => round((float)($seg['pitchDegrees'] ?? 0), 1),
						'azimuth' => round((float)($seg['azimuthDegrees'] ?? 0), 1),
						'area'    => round((float)($seg['stats']['areaMeters2'] ?? 0), 1),
					];
				}
			}
		}

		if(!empty($arSystem)){
			foreach($arSystem as $key => $system ){
				$arSystem[$key]['products']        = $this->system_product_data( $system['lead_id'], $system['sid'] );
				$arSystem[$key]['otherCostData']    = $this->lead_cost_detail( $system['lead_id'], $system['sid'] );
				$arSystem[$key]['rebateCostData']   = $this->lead_rebate_detail( $system['lead_id'], $system['sid'] );
				$arSystem[$key]['panel_layouts']    = $this->getPanelLayouts( $system['lead_id'], $system['sid'] );
				$arSystem[$key]['solar_insights']   = $solarInsights;
			}
		}

		return $arSystem;
	}

	private function lead_cost_detail( $lead_id, $sid ){
		return $this->db->table('tbl_lead_cost_detail')
			->where(['lead_id' => $lead_id, 'sid' => $sid])
			->orderBy('type')
			->get()->getResultArray() ?? [];
	}

	private function lead_rebate_detail( $lead_id, $sid ){
		return $this->db->table('tbl_lead_applied_rebate ar')
			->select('ar.*, r.rebate_label')
			->join('tbl_rebate_type r', 'r.id = ar.rebate_type', 'left')
			->where(['ar.lead_id' => $lead_id, 'ar.sid' => $sid])
			->get()->getResultArray() ?? [];
	}
	
	private function system_product_data( $lead_id, $sid ){

		$builder = $this->db->table('lead_product_detail lpd');
		$builder->select("lpd.*, b.manufacturer_url, b.manufacturer_contact_no");
		$builder->join('tbl_product_brand b', 'b.id = lpd.pbid', 'left');
		$builder->where('lpd.lead_id', $lead_id);
		$builder->where('lpd.sid', $sid);
		$query = $builder->get();
		$arProducts = $query->getResultArray();

		if(!empty($arProducts)){
			foreach($arProducts as $key => $product ){
				$arProducts[$key]['docs']	 = $this->product_document( $product['pmid'] );
			}
		}

		return $arProducts ?? [];
		
	}
	
	private function getPanelLayouts(int $leadId, int $sid): array
	{
		return $this->db->table('tbl_lead_panel_layout')
			->where('lead_id', $leadId)
			->where('sid', $sid)
			->orderBy('id', 'DESC')
			->get()->getResultArray();
	}

	private function product_document( $pmid ){
		
		$builder = $this->db->table('tbl_product_documents pd');
		$builder->select("*");
		$builder->where('pd.pmid', $pmid);
		$builder->where('pd.status', 1);
		$query = $builder->get();
		$arProductDocs = $query->getResultArray();
			
		return $arProductDocs ?? [];

	}

	/**
	 * Attach Solar ROI to each system — uses ONLY cached data from tbl_google_solar_insights.
	 * Data must be fetched via "Fetch Solar Data" button on salesform first. No API calls here.
	 */
	private function attachSolarRoi(array $data): array
	{
		try {
			$leadId = (int)($data['lead_id'] ?? 0);
			if (!$leadId || empty($data['systems'])) return $data;

			// Only use cached data — no API calls during quotation viewing
			$config = $this->db->table('tbl_app_config')
				->select('google_solar_api_enabled, google_solar_api_key')
				->where('id', 1)
				->get()->getRowArray();
			$isGoogleSolarEnabled = (($config['google_solar_api_enabled'] ?? (!empty($config['google_solar_api_key']) ? 'Yes' : 'No')) === 'Yes');
			if (!$isGoogleSolarEnabled || empty($config['google_solar_api_key'])) return $data;

			$cached = $this->db->table('tbl_google_solar_insights')->where('lead_id', $leadId)->get()->getRowArray();
			if (!$cached || empty($cached['per_panel_kwh'])) return $data;

			$metrics = [
				'max_panels'         => (int)$cached['max_panels'],
				'max_sunshine_hours' => (float)$cached['max_sunshine_hours'],
				'max_roof_area_m2'   => (float)$cached['max_roof_area_m2'],
				'yearly_dc_kwh'      => (float)$cached['yearly_energy_dc_kwh'],
				'per_panel_kwh'      => (float)$cached['per_panel_kwh'],
				'panel_capacity_w'   => (int)$cached['panel_capacity_watts'],
			];

			$svc = new \App\Services\GoogleSolarService();
			foreach ($data['systems'] as &$system) {
				$panelCount = 0;
				$systemKw   = 0;
				foreach ($system['products'] ?? [] as $p) {
					if ((int)($p['pid'] ?? 0) === 1) {
						$panelCount = (int)($p['product_no'] ?? 0);
						$systemKw   = (float)($p['system_size'] ?? 0);
					}
				}
				// Net system cost: pocket_cost (after STC) > charged_to_customer > total_inc_gst
				$pocketCost  = (float)($system['pocket_cost'] ?? 0);
				$chargedCost = (float)($system['charged_to_customer'] ?? 0);
				$totalCost   = (float)($system['total_inc_gst_cost'] ?? 0);
				$systemCost  = ($pocketCost > 100) ? $pocketCost : (($chargedCost > 100) ? $chargedCost : $totalCost);

				if ($panelCount > 0 && $systemKw > 0) {
					$system['solar_roi'] = $svc->computeRoi($metrics, [
						'panel_count'          => $panelCount,
						'system_kw'            => $systemKw,
						'system_cost'          => $systemCost,
						'system_cost_fallback' => $totalCost,
						'import_rate'          => 0.38,
						'feed_in_rate'         => 0.10,
						'self_consumption_pct' => 0.50,
					]);
				}
			}
			unset($system);

		} catch (\Throwable $e) {
			log_message('error', 'Solar ROI attachment failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
		}


		return $data;
	}

}
