<?php 

namespace Modules\Leads\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Leads\Models\SavedSearchViewModel;
use Modules\Leads\Services\LeadAdvancedSearchService;

class LeadAdvancedSearchController extends BaseController
{	
	
	protected LeadAdvancedSearchService $searchService;
    protected SavedSearchViewModel $savedViewModel;
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
		
		$this->searchService = new LeadAdvancedSearchService();
        $this->savedViewModel = new SavedSearchViewModel();
		
    }
	
	public function index()
    {
		
		$ctx = $this->ctx();
		
        $userId = (int) $ctx['user_id'];
        $roleId = (int) $ctx['user_group_id'];

        $groupedFields = $this->searchService->getGroupedFields($roleId, $userId);

        $savedViews = $this->savedViewModel
            ->where('user_id', $userId)
            ->orderBy('view_name', 'ASC')
            ->findAll();

        return view('Modules\Leads\Views\\partial\\advance_search', array_merge( $this->data, [
            'groupedFields' => $groupedFields,
            'savedViews'    => $savedViews,
        ]));
    }
	
	public function search()
	{
		$ctx = $this->ctx();
		
        $userId = (int) $ctx['user_id'];
        $roleId = (int) $ctx['user_group_id'];

		$rules = $this->request->getPost('rules') ?? [];
		$allowedMap = $this->searchService->getAllowedFieldMap($roleId, $userId);

		$builder = $this->db->table('leads l');

		$builder->select("
			l.id,
			l.first_name,
			l.last_name,
			l.email,
			l.mobile_no,
			l.state,
			l.vendor_id,
			l.sales_rep_id,
			l.created_at
		");

		$filters = [];

		if (!empty($rules) && is_array($rules)) {
			foreach ($rules as $rule) {
				$fieldKey = trim((string) ($rule['field_key'] ?? ''));

				if ($fieldKey === '') {
					continue;
				}

				$filters[$fieldKey] = [
					'operator' => $rule['operator'] ?? '',
					'value'    => $rule['value'] ?? '',
					'value_to' => $rule['value_to'] ?? '',
				];
			}
		}

		$builder = $this->searchService->applyJoins($builder, $allowedMap, $filters);
		$builder = $this->searchService->applyFilters($builder, $filters, $allowedMap);

		$builder->orderBy('l.id', 'DESC');

		$rows = $builder->get()->getResultArray();

		return $this->response->setJSON([
			'status' => true,
			'data'   => $rows,
		]);
	}
	
}