<?php 

namespace Modules\Leads\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Leads\Models\LeadModel;
use Modules\Leads\Services\LeadOptionsService;
use Modules\Leads\Models\SavedSearchViewModel;
use Modules\Leads\Services\LeadAdvancedSearchService;

class LeadsController extends BaseController
{
	
	protected LeadAdvancedSearchService $searchService;
    protected SavedSearchViewModel $savedViewModel;
    protected $leadModel;
    protected $opt;
	
	protected array $aclMap = [
		'index'  => 'leads.view',
		'create' => 'leads.create',
		'edit'   => 'leads.edit',
		'delete' => 'leads.delete',
	];
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		
		parent::initController($request, $response, $logger);
		
		$this->searchService 	= new LeadAdvancedSearchService();
        $this->savedViewModel 	= new SavedSearchViewModel();
        $this->leadModel 		= new LeadModel();
		$this->opt 				= new LeadOptionsService();
		
    }
	
    public function index( $segment=null ){
		
		$ctx 			= $this->ctx();
		$svc     		= new \Modules\Leads\Services\LeadActionService();
		$segment        = is_string($segment) ? trim($segment) : '';
		
        $userId 		= (int) $ctx['user_id'];
        $roleId 		= (int) $ctx['user_group_id'];

		if ($segment !== '' && auth()->user()->can('leads.vendor_only_access')) {
			return redirect()->to(base_url('leads'));
		}

        $this->data['groupedFields'] 	= $this->searchService->getGroupedFields($roleId, $userId);
		
		$this->data['savedViews'] 		= $this->savedViewModel->where('user_id', $userId)->orderBy('view_name', 'ASC')->findAll();
		$this->data['arCaseStatus'] 	= $this->opt->getCaseStatus();
		$this->data['salesRepUsers'] 	= $this->opt->salesReps();
		
		$phptojs['arReasons'] 			= array_group_by($this->opt->output_reason(), ['output']);
		
		
		if( $segment != "" ){
			
			$actionsCfg 					= $svc->getAllowedActions($ctx, 'sales_leads');
			$this->data['toolbarAction']  	= $actionsCfg['toolbar'] ?? [];
			$this->data['toolbarKeys']  	= array_column($this->data['toolbarAction'], 'key');
			$this->data['list_key'] 		= 'sales_leads';
			$phptojs['list_key'] 			= 'sales_leads';

			// Load active installers for sales lead quick actions / scheduling view
			$this->data['installerSchedule'] = $this->db->query("
				SELECT i.id, i.alias_name, i.unique_url,
					COUNT(sl.lead_id) as pending_count
				FROM tbl_installer i
				LEFT JOIN tbl_sale_lead sl ON sl.installer_id = i.id
					AND sl.install_date IS NULL
					AND sl.status NOT IN (2,3)
				WHERE i.status = 1
				GROUP BY i.id, i.alias_name, i.unique_url
				ORDER BY i.alias_name ASC
			")->getResultArray();
			$this->data['pitUsers'] = $this->opt->PITUsers();
			$expiryCounter = function (string $column) use ($ctx): int {
				$builder = $this->db->table('leads l')
					->select('COUNT(DISTINCT l.id) AS cnt', false)
					->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'inner');
				(new \Modules\Leads\Services\LeadVisibilityService())->apply($builder, $ctx);
				$builder->where("sl.{$column} IS NOT NULL", null, false)
					->where("sl.{$column} <> ''", null, false)
					->where("DATE(sl.{$column}) >=", date('Y-m-d'))
					->where("DATE(sl.{$column}) <=", date('Y-m-d', strtotime('+30 days')));
				return (int) ($builder->get()->getRow('cnt') ?? 0);
			};
			$quotePendingBuilder = $this->db->table('leads l')
				->select('COUNT(DISTINCT l.id) AS cnt', false)
				->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'inner');
			(new \Modules\Leads\Services\LeadVisibilityService())->apply($quotePendingBuilder, $ctx);
			$quotePendingBuilder->where('sl.quotation_approved', 'Yes')
				->where('sl.rebate_applied', 'Yes');
			$quotePendingBuilder->groupStart()
				->where('sl.date_uploaded IS NULL', null, false)
				->orWhere("sl.date_uploaded = ''", null, false)
				->orWhere("sl.date_uploaded = '0000-00-00'", null, false)
			->groupEnd()
			->groupStart()
				->groupStart()
					->where('l.feedback', 'Close')
					->where('l.reason', 15)
					->whereNotIn('sl.status', [2, 3, 5])
				->groupEnd()
				->orWhere('l.feedback', 'Open')
			->groupEnd();
			$appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
			$quoteValidDays = max(1, (int) ($appConfig->quote_valid_days ?? 14));
			$quotationExpiringBuilder = $this->db->table('leads l')
				->select('COUNT(DISTINCT l.id) AS cnt', false)
				->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'inner');
			(new \Modules\Leads\Services\LeadVisibilityService())->apply($quotationExpiringBuilder, $ctx);
			$quotationExpiringBuilder->where('sl.quotation_sent_on IS NOT NULL', null, false)
				->where("sl.quotation_sent_on <> ''", null, false)
				->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
				->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
				->whereIn('sl.quotation_status', ['sent', 'viewed'])
				->where("DATE_ADD(DATE(sl.quotation_sent_on), INTERVAL {$quoteValidDays} DAY) >=", date('Y-m-d'), false)
				->where("DATE_ADD(DATE(sl.quotation_sent_on), INTERVAL {$quoteValidDays} DAY) <=", date('Y-m-d', strtotime('+2 days')), false);
			$this->data['salesExpiryAlerts'] = [
				'rebate' => $expiryCounter('rebate_expiry_date'),
				'pre_approval' => $expiryCounter('pre_approval_expiry_date'),
				'quote_pending_upload' => (int) ($quotePendingBuilder->get()->getRow('cnt') ?? 0),
				'quotation_expiring' => (int) ($quotationExpiringBuilder->get()->getRow('cnt') ?? 0),
			];

			$this->data['phptojs'] = $this->phptojs->put($phptojs);
			$this->data['phptojs'] = $this->phptojs->getJsVars();

			return view('Modules\Leads\Views\\leads_list', $this->data);
			
		}else{
			
			$actionsCfg 					= $svc->getAllowedActions($ctx, 'all_leads');
			$this->data['toolbarAction']  	= $actionsCfg['toolbar'] ?? [];
			$this->data['toolbarKeys']  	= array_column($this->data['toolbarAction'], 'key');
			$this->data['list_key'] 		= 'all_leads';
			$phptojs['list_key'] 			= 'all_leads';
			$appConfig = model('\Modules\Master\Models\AppSettingModel')->find(1);
			$quoteValidDays = max(1, (int) ($appConfig->quote_valid_days ?? 14));
			$quotationExpiringBuilder = $this->db->table('leads l')
				->select('COUNT(DISTINCT l.id) AS cnt', false)
				->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'inner');
			(new \Modules\Leads\Services\LeadVisibilityService())->apply($quotationExpiringBuilder, $ctx);
			$quotationExpiringBuilder->where('sl.quotation_sent_on IS NOT NULL', null, false)
				->where("sl.quotation_sent_on <> ''", null, false)
				->where("sl.quotation_sent_on <> '0000-00-00'", null, false)
				->where("IFNULL(sl.quotation_approved, '') <> 'Yes'", null, false)
				->whereIn('sl.quotation_status', ['sent', 'viewed'])
				->where("DATE_ADD(DATE(sl.quotation_sent_on), INTERVAL {$quoteValidDays} DAY) >=", date('Y-m-d'), false)
				->where("DATE_ADD(DATE(sl.quotation_sent_on), INTERVAL {$quoteValidDays} DAY) <=", date('Y-m-d', strtotime('+2 days')), false);
			$this->data['salesExpiryAlerts'] = [
				'quotation_expiring' => (int) ($quotationExpiringBuilder->get()->getRow('cnt') ?? 0),
			];
			
			$this->data['phptojs'] = $this->phptojs->put($phptojs);
			$this->data['phptojs'] = $this->phptojs->getJsVars();
			
			return view('Modules\Leads\Views\leads_list', $this->data);
		}
		
    }
	
	public function open_gmap($lead_id = null)
	{
		if (empty($lead_id) || !is_numeric($lead_id)) {
			return redirect()->back()->with('error', 'Invalid lead ID.');
		}

		$arInfo = $this->leadModel->find($lead_id);

		if (empty($arInfo)) {
			return redirect()->back()->with('error', 'Lead not found.');
		}

		$completeAddress = trim(implode(' ', array_filter([
			$arInfo['address']  ?? '',
			$arInfo['suburb']   ?? '',
			$arInfo['state']    ?? '',
			$arInfo['postcode'] ?? '',
		])));

		if ($completeAddress === '') {
			return redirect()->back()->with('error', 'Address not available.');
		}

		$url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($completeAddress). '&zoom=20z&size=800x600&maptype=satellite';

		return redirect()->to($url);
	}
	
	public function save_view()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(400)->setJSON([
				'status'  => false,
				'message' => 'Invalid request.',
			]);
		}

		$ctx    = $this->ctx();
		$userId = (int) ($ctx['user_id'] ?? 0);

		if ($userId <= 0) {
			return $this->response->setStatusCode(401)->setJSON([
				'status'  => false,
				'message' => 'User not found.',
			]);
		}

		$id       = (int) $this->request->getPost('id');
		$viewName = trim((string) $this->request->getPost('view_name'));
		$filters  = $this->request->getPost('filters') ?? [];
		$listKey  = trim((string) $this->request->getPost('list_key'));

		$filters = $this->sanitizeFilters(is_array($filters) ? $filters : []);

		if ($viewName === '') {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Please enter filter name.',
			]);
		}

		if (empty($filters)) {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Please select at least one filter before saving.',
			]);
		}

		$duplicateBuilder = $this->savedViewModel
			->where('user_id', $userId)
			->where('view_type', 'filter')
			->where('view_name', $viewName);

		if ($id > 0) {
			$duplicateBuilder->where('id !=', $id);
		}

		$exists = $duplicateBuilder->first();

		if ($exists) {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Filter name already exists. Please use another name.',
			]);
		}

		$data = [
			'view_name'    => $viewName,
			'view_type'    => 'filter',
			'filters_json' => json_encode($filters, JSON_UNESCAPED_UNICODE),
			'list_key'     => $listKey !== '' ? $listKey : null,
			'updated_at'   => date('Y-m-d H:i:s'),
		];

		$advRules = $this->buildAdvRulesFromSavedFilters($filters);

		if ($id > 0) {
			$row = $this->savedViewModel
				->where('id', $id)
				->where('user_id', $userId)
				->where('view_type', 'filter')
				->first();

			if (!$row) {
				return $this->response->setJSON([
					'status'  => false,
					'message' => 'Saved filter not found.',
				]);
			}

			$ok = $this->savedViewModel->update($id, $data);

			if (!$ok) {
				return $this->response->setJSON([
					'status'  => false,
					'message' => 'Unable to update filter.',
					'errors'  => $this->savedViewModel->errors(),
				]);
			}

			return $this->response->setJSON([
				'status'         => true,
				'message'        => 'Filter updated successfully.',
				'id'             => $id,
				'view_name'      => $viewName,
				'filters'        => $filters,
				'adv_rules_json' => json_encode($advRules, JSON_UNESCAPED_UNICODE),
			]);
		}

		$data['user_id']    = $userId;
		$data['is_default'] = 0;
		$data['is_shared']  = 0;
		$data['created_at'] = date('Y-m-d H:i:s');

		$insert = $this->savedViewModel->insert($data);

		if (!$insert) {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Unable to save filter.',
				'errors'  => $this->savedViewModel->errors(),
			]);
		}

		$newId = (int) $this->savedViewModel->getInsertID();

		return $this->response->setJSON([
			'status'         => true,
			'message'        => 'Filter saved successfully.',
			'id'             => $newId,
			'view_name'      => $viewName,
			'filters'        => $filters,
			'adv_rules_json' => json_encode($advRules, JSON_UNESCAPED_UNICODE),
		]);
	}
	
	public function delete_view($id = null)
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(400)->setJSON([
				'status'  => false,
				'message' => 'Invalid request.',
			]);
		}

		$ctx    = $this->ctx();
		$userId = (int) ($ctx['user_id'] ?? 0);
		$id     = (int) $id;

		if ($userId <= 0) {
			return $this->response->setStatusCode(401)->setJSON([
				'status'  => false,
				'message' => 'User not found.',
			]);
		}

		if ($id <= 0) {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Invalid filter ID.',
			]);
		}

		$row = $this->savedViewModel
			->where('id', $id)
			->where('user_id', $userId)
			->where('view_type', 'filter')
			->first();

		if (!$row) {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Saved filter not found.',
			]);
		}

		$ok = $this->savedViewModel->delete($id);

		if (!$ok) {
			return $this->response->setJSON([
				'status'  => false,
				'message' => 'Unable to delete filter.',
			]);
		}

		return $this->response->setJSON([
			'status'  => true,
			'message' => 'Filter deleted successfully.',
		]);
	}
	
	/**
     * Load one saved filter
     */
    public function load_view($id = null)
    {
        $ctx = $this->ctx();
        $userId = (int) ($ctx['user_id'] ?? 0);
        $id     = (int) $id;

        if ($id <= 0) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Invalid filter ID.',
            ]);
        }

        $row = $this->savedViewModel
            ->where('id', $id)
            ->where('user_id', $userId)
            ->where('view_type', 'filter')
            ->first();

        if (!$row) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Saved filter not found.',
            ]);
        }

        $filters = [];
        if (!empty($row['filters_json'])) {
            $filters = json_decode($row['filters_json'], true);
            if (!is_array($filters)) {
                $filters = [];
            }
        }

        return $this->response->setJSON([
            'status'         => true,
            'id'             => (int) $row['id'],
            'view_name'      => $row['view_name'],
            'filters'        => $filters,
            'adv_rules_json' => json_encode($filters, JSON_UNESCAPED_UNICODE),
        ]);
    }
	
	/**
     * List all saved filters for dropdown
     */
    public function saved_filters()
    {
        $ctx = $this->ctx();
        $userId  = (int) ($ctx['user_id'] ?? 0);
        $listKey = trim((string) $this->request->getGet('list_key'));

        $builder = $this->savedViewModel
            ->where('user_id', $userId)
            ->where('view_type', 'filter');

        if ($listKey !== '') {
            $builder->groupStart()
                ->where('list_key', $listKey)
                ->orWhere('list_key', '')
                ->orWhere('list_key', null)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('view_name', 'ASC')
            ->findAll();

        $filters = array_map(static function ($row) {
            return [
                'id'        => (int) $row['id'],
                'view_name' => $row['view_name'],
            ];
        }, $rows);

        return $this->response->setJSON([
            'status'  => true,
            'filters' => $filters,
        ]);
    }
	
	protected function sanitizeFilters(array $filters): array
	{
		$clean = [];

		$noValueOperators = [
			'today',
			'yesterday',
			'this_week',
			'last_week',
			'this_month',
			'last_month',
			'this_year',
			'last_year',
			'is_null',
			'is_not_null',
		];

		foreach ($filters as $fieldKey => $row) {
			if (!is_array($row)) {
				continue;
			}

			$operator = strtolower(trim((string) ($row['operator'] ?? '')));
			$value    = $row['value'] ?? null;
			$valueTo  = $row['value_to'] ?? null;

			if ($operator === '') {
				continue;
			}

			// Operators that do not require value
			if (in_array($operator, $noValueOperators, true)) {
				$clean[$fieldKey] = [
					'operator' => $operator,
				];
				continue;
			}

			// Between operator requires both values
			if ($operator === 'between') {
				$from = is_array($value) ? ($value[0] ?? '') : $value;
				$to   = $valueTo;

				if (is_string($from)) {
					$from = trim($from);
				}
				if (is_string($to)) {
					$to = trim($to);
				}

				if ($from !== '' && $to !== '') {
					$clean[$fieldKey] = [
						'operator' => $operator,
						'value'    => $from,
						'value_to' => $to,
					];
				}
				continue;
			}

			// Multi-value filters
			if (is_array($value)) {
				$vals = array_values(array_filter($value, static function ($v) {
					return !($v === null || trim((string) $v) === '');
				}));

				if (!empty($vals)) {
					$clean[$fieldKey] = [
						'operator' => $operator,
						'value'    => $vals,
					];
				}
				continue;
			}

			// Single-value filters
			if (is_string($value)) {
				$value = trim($value);
			}

			if ($value !== null && $value !== '') {
				$clean[$fieldKey] = [
					'operator' => $operator,
					'value'    => $value,
				];
			}
		}

		return $clean;
	}
		
	protected function buildAdvRulesFromSavedFilters(array $filters): array
	{
		$rules = [];

		$noValueOperators = [
			'today',
			'yesterday',
			'this_week',
			'last_week',
			'this_month',
			'last_month',
			'this_year',
			'last_year',
			'is_null',
			'is_not_null',
		];

		foreach ($filters as $fieldKey => $row) {
			if (!is_array($row)) {
				continue;
			}

			$operator = strtolower(trim((string) ($row['operator'] ?? '')));
			$value    = $row['value'] ?? null;
			$valueTo  = $row['value_to'] ?? null;

			if ($operator === '') {
				continue;
			}

			if (in_array($operator, $noValueOperators, true)) {
				$rules[] = [
					'field'    => $fieldKey,
					'id'       => $fieldKey,
					'operator' => $operator,
				];
				continue;
			}

			if ($operator === 'between') {
				if ($value !== null && $value !== '' && $valueTo !== null && $valueTo !== '') {
					$rules[] = [
						'field'    => $fieldKey,
						'id'       => $fieldKey,
						'operator' => $operator,
						'value'    => $value,
						'value_to' => $valueTo,
					];
				}
				continue;
			}

			if (is_array($value)) {
				if (!empty($value)) {
					$rules[] = [
						'field'    => $fieldKey,
						'id'       => $fieldKey,
						'operator' => $operator,
						'value'    => array_values($value),
					];
				}
				continue;
			}

			if ($value !== null && $value !== '') {
				$rules[] = [
					'field'    => $fieldKey,
					'id'       => $fieldKey,
					'operator' => $operator,
					'value'    => $value,
				];
			}
		}

		return [
			'condition' => 'AND',
			'rules'     => $rules,
		];
	}	
	
}
