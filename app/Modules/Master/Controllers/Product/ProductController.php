<?php

namespace Modules\Master\Controllers\Product;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use \Hermawan\DataTables\DataTable;
use App\Services\OpenSolarService;
use Config\OpenSolarProducts as OpenSolarCfg;
use App\Libraries\Crud;
use App\Services\S3Service;
use Modules\Leads\Services\LeadOptionsService;

class ProductController extends BaseController
{
    protected $product_model;
    protected $document_model;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->product_model 	= model('\Modules\Master\Models\Product\ProductModel');
        $this->document_model 	= model('\Modules\Master\Models\Product\ProductDocumentModel');
		$this->crud				= new Crud();
    }

    public function index()
    {
        $this->data['title'] = "List of all product model";
        return view("\Modules\Master\Views\\product\list", $this->data);
    }

    public function import_product()
    {
        $cfg = new OpenSolarCfg();
        $this->data['types'] = $cfg->types;
        return view("\Modules\Master\Views\\product\import_product", $this->data);
    }

    /**
     * AJAX: returns HTML partial list
     */
    public function search_product()
    {
        $cfg = new OpenSolarCfg();

        $q    = (string)$this->request->getPost('search_keyword');
        $type = (string)($this->request->getPost('type') ?? 'modules');

        $endpoint = $cfg->endpoint($type);
        if (!$endpoint) {
            return $this->response->setStatusCode(400)->setBody('Invalid product type');
        }

        $page  = (int)($this->request->getGet('page') ?? 1);
        if ($page < 1) $page = 1;

        $limit = 20;

        $service = new OpenSolarService();
        $api     = $service->searchProducts($endpoint, $q, $page, $limit);

        $items = [];
        $error = null;

        if (!$api['ok']) {
            $error = "OpenSolar API error ({$api['status']}): " . esc($api['error']);
        } else {
            $items = $api['data']['results'] ?? ($api['data'] ?? []);
        }

        $this->data['q']     = $q;
        $this->data['type']  = $type;
        $this->data['page']  = $page;
        $this->data['items'] = $items;
        $this->data['error'] = $error;

        return view("\Modules\Master\Views\\product\opensolar_products_list", $this->data);
    }

    /**
     * POST: import selected product_ids[] into:
     * tbl_product -> tbl_product_brand -> tbl_product_size -> tbl_product_model
     */
    public function import_selected()
    {
        $cfg = new OpenSolarCfg();

        $type = (string)($this->request->getPost('type') ?? 'modules');
        $endpoint = $cfg->endpoint($type);
        if (!$endpoint) {
            return $this->response->setJSON(['error'=>'Yes','message'=>'Invalid product type']);
        }

        $ids = $this->request->getPost('product_ids') ?? [];
        if (!is_array($ids) || empty($ids)) {
            return $this->response->setJSON(['error'=>'Yes','message'=>'Please select at least 1 product']);
        }

        $service  = new OpenSolarService();

        $productM = model('\Modules\Master\Models\Product\ProductModel');
        $brandM   = model('\Modules\Master\Models\Product\ProductBrandModel');
        $sizeM    = model('\Modules\Master\Models\Product\ProductSizeModel');
        $modelM   = model('\Modules\Master\Models\Product\ProductModelModel');

        $db = db_connect();
        $db->transStart();

        $basePid = $this->ensureProductType($productM, $cfg, $type);

        $ok = 0; $fail = 0;

        foreach ($ids as $id) {
            $row = $service->getProductById($endpoint, (int)$id);
            if (!$row) { $fail++; continue; }

            [$brandName, $sizeValue, $modelValue, $extra] = $this->mapOpenSolarRow($type, $row);

            if (!$brandName || !$modelValue) { $fail++; continue; }

            // For others, create/use product name per item (title if present else description)
            $pid = ($type === 'others' && !empty($extra['product_name']))
                ? $this->ensureProductType($productM, $cfg, $type, (string)$extra['product_name'])
                : $basePid;

            $pbid = $this->ensureBrand($brandM, $pid, $brandName);

            // Ensure size exists (fallback to "0" if missing)
            $sizeStr = trim((string)($sizeValue ?? ''));
            if ($sizeStr === '') {
                $sizeStr = '0';
            }
            $psid = $this->ensureSize($sizeM, $pid, $pbid, $sizeStr);

            $saved = $this->upsertProductModel($modelM, [
                'pid' 					=> $pid,
                'pbid' 					=> $pbid,
                'psid' 					=> $psid,
                'model' 				=> $modelValue,
                'usable_capacity' 		=> $extra['usable_capacity'] ?? null,
				'open_solar_model' 		=> $extra['open_solar_model'] ?? null,
				'skus' 					=> $extra['skus'] ?? null,
				'warranty_statement'    => $extra['warranty_statement'] ?? null,
				'performance_statement' => $extra['performance_statement'] ?? null,
                'additional_attr' 		=> json_encode($extra),
                'status' => 1,
            ]);

            $saved ? $ok++ : $fail++;
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['error'=>'Yes','message'=>'DB transaction failed']);
        }

        return $this->response->setJSON(['error'=>'No','message'=>"Imported: {$ok}, Failed: {$fail}"]);
    }

    private function ensureProductType($productM, \Config\OpenSolarProducts $cfg, string $type, ?string $overrideName = null): int
	{
		$name = $overrideName ?: $cfg->label($type);

		// Decide unit per product category
		$unit = match ($type) {
			'modules'   => 'W',
			'inverters' => 'kW',
			'batteries' => 'kWh',
			'others'    => '',     // or NULL if you prefer
			default     => '',
		};

		$existing = $productM->where('name', $name)->first();
		if ($existing) {
			// if unit missing/changed, update once
			if (($existing['unit'] ?? '') !== $unit) {
				$productM->update($existing['id'], ['unit' => $unit]);
			}
			return (int)$existing['id'];
		}

		return (int)$productM->insert([
			'name' => $name,
			'unit' => $unit,     // ✅ NEW
			'status' => 1,
			'display_order' => 0,
			'before_sale' => 0,
		], true);
	}

    private function ensureBrand($brandM, int $pid, string $brand): int
    {
        $existing = $brandM->where('pid', $pid)->where('brand', $brand)->first();
        if ($existing) return (int)$existing['id'];

        return (int)$brandM->insert([
            'pid' => $pid,
            'brand' => $brand,
            'logo_url' => '',
            'status' => 1,
        ], true);
    }

    private function ensureSize($sizeM, int $pid, int $pbid, string $size): int
    {
        $existing = $sizeM->where('pid', $pid)->where('pbid', $pbid)->where('size', $size)->first();
        if ($existing) return (int)$existing['id'];

        return (int)$sizeM->insert([
            'pid' => $pid,
            'pbid' => $pbid,
            'size' => $size,
            'status' => 1,
        ], true);
    }

    private function upsertProductModel($modelM, array $data): bool
    {
        // prefer uniqueness by open_solar_model (code) within pid
        $where = [
            'pid' => $data['pid'],
            'open_solar_model' => $data['open_solar_model'] ?? '',
        ];

        // fallback if no code
        if (empty($where['open_solar_model'])) {
            $where = [
                'pid' => $data['pid'],
                'pbid' => $data['pbid'],
                'model' => $data['model'],
            ];
        }

        $existing = $modelM->where($where)->first();
        if ($existing) {
            return (bool)$modelM->update($existing['id'], $data);
        }
        return (bool)$modelM->insert($data);
    }
	
	private function normalizeNumericString($n): ?string
	{
		if ($n === null || $n === '' || !is_numeric($n)) return null;

		if ((float)$n == (int)$n) {
			return (string)((int)$n);
		}

		$s = number_format((float)$n, 4, '.', ''); 
		$s = rtrim($s, '0');                       
		$s = rtrim($s, '.');                 
		return $s;
	}

    /**
     * Mapping based on YOUR samples:
     * - Inverters: rating => kW
     * - Batteries: rating => kWh (or data.kwh_optimal)
     * - Others: try power (single_phase_max_output_power) else title/type
     * - Modules: keep your old behavior (rating*1000 => W) :contentReference[oaicite:7]{index=7}
     */
    private function mapOpenSolarRow(string $type, array $row): array
    {
        $brand = trim((string)($row['manufacturer_name'] ?? ''));
        $code  = trim((string)($row['code'] ?? ''));
        $name  = trim((string)($row['title'] ?? ($row['name'] ?? ($row['display_name'] ?? ''))));

        // decode nested JSON string in row['data']
        $data = [];
        if (!empty($row['data']) && is_string($row['data'])) {
            $tmp = json_decode($row['data'], true);
            if (is_array($tmp)) $data = $tmp;
        }

        $model = $code ?: $name;
        $size  = null;
        $productName = '';

        if ($type === 'modules') {
			$r = $row['rating'] ?? null;
			if ($r !== null && is_numeric($r)) {
				$r = (float)$r;
				// If <=5 assume kW, convert to W (0.32 => 320W)
				$watts = ($r <= 5) ? ($r * 1000) : $r;

				$size = $this->normalizeNumericString($watts); // ✅ "320"
			}
		}
		elseif ($type === 'inverters') {
			$kw = $row['rating'] ?? ($data['max_power_rating'] ?? null);
			$size = $this->normalizeNumericString($kw); // ✅ "10" / "7.4"
		}
		elseif ($type === 'batteries') {
			$kwh = $row['rating'] ?? ($data['kwh_optimal'] ?? null);
			$size = $this->normalizeNumericString($kwh); // ✅ "14"
		}
		else { // others
			// Some "other components" keep the readable name inside row['data'] JSON
			$innerTitle = trim((string)($data['title'] ?? ''));
			$innerDesc  = trim((string)($data['description'] ?? ''));
			$productName = $innerTitle !== '' ? $innerTitle : $innerDesc;

			// Keep existing behaviour for size if OpenSolar provides power fields
			$p1 = $data['single_phase_max_output_power'] ?? null;
			$p2 = $data['three_phase_max_output_power'] ?? null;
			$p  = is_numeric($p1) ? $p1 : (is_numeric($p2) ? $p2 : null);
			$size = $this->normalizeNumericString($p);   // may be null

			// For others: model should remain the code; product name will be used to create product row
			if ($productName !== '') {
				$model = $code ?: $productName;
			}
		}
		
		$productWarrantyYears     = $data['product_warranty'] ?? ($row['product_warranty'] ?? null);
		$performanceWarrantyYears = $data['performance_warranty'] ?? ($data['performance_warranty_years'] ?? null);

		// build statements like:
		// "30 years product warranty on panel"
		$wType = $this->warrantyLabelForType($type);

		$warranty_statement = null;
		if (($t = $this->yearsToText($productWarrantyYears)) !== null) {
			$warranty_statement = "{$t} product warranty on {$wType}";
		}

		$performance_statement = null;
		if (($t = $this->yearsToText($performanceWarrantyYears)) !== null) {
			$performance_statement = "{$t} performance warranty on {$wType}";
		}
		
		$skus = $data['skus'] ?? null;
		if (is_array($skus)) {
			$skus = json_encode($skus);
		} elseif ($skus !== null) {
			$skus = (string)$skus;
		}
		
        $extra = [
            'open_solar_id'    => $row['id'] ?? null,
            'open_solar_url'   => $row['url'] ?? null,
            'open_solar_model' => $code ?: null,
            'logo'             => $row['logo'] ?? null,
            'modified_date'    => $row['modified_date'] ?? null,
            'rating'           => $row['rating'] ?? null,
            'data'             => $data,
            'raw'              => $row,
			'warranty_statement'    => $warranty_statement,
			'performance_statement' => $performance_statement,
			'skus'                  => $skus,
        ];

        if ($type === 'others' && $productName !== '') {
            $extra['product_name'] = $productName;
        }

        if (isset($data['kwh_optimal'])) {
            $extra['usable_capacity'] = $data['kwh_optimal'];
        }
		
		$extra['unit'] = match ($type) {
			'modules' 		=> 'W',
			'inverters'		=> 'kW',
			'batteries' 	=> 'kWh',
			default 		=> '',
		};

        return [$brand, $size, $model, $extra];
    }
	
	private function yearsToText($years): ?string
	{
		if ($years === null || $years === '') return null;
		if (!is_numeric($years)) return null;

		$y = (float)$years;
		// keep integer if possible
		$y = (floor($y) == $y) ? (int)$y : $y;

		return $y . ' years';
	}

	private function warrantyLabelForType(string $type): string
	{
		return match ($type) {
			'modules'   => 'panel',
			'inverters' => 'inverter',
			'batteries' => 'battery',
			'others'    => 'component',
			default     => 'product',
		};
	}
	
	/**
	 * AJAX: Product list for custom table (like users list).
	 */
	public function productData()
	{
		if ($bad = $this->isAjaxCall()) return $bad;

		$f = $this->request->getPost();

		$b = $this->db->table('product_detail pd');
		$b->select('pd.*, b.manufacturer_url, b.manufacturer_contact_no', false);
		$b->join('tbl_product_brand b', 'b.id = pd.pbid', 'left');

		// Filters
		if (!empty($f['search'])) {
			$q = trim($f['search']);
			$b->groupStart()
				->like('pd.brand', $q)
				->orLike('pd.model', $q)
				->orLike('pd.open_solar_model', $q)
				->orLike('pd.size', $q)
			->groupEnd();
		}
		if (!empty($f['product'])) {
			$b->where('pd.product', $f['product']);
		}
		if (isset($f['status']) && $f['status'] !== '') {
			$b->where('pd.model_status', (int) $f['status']);
		}

		$b->orderBy('pd.product', 'ASC')->orderBy('pd.brand', 'ASC')->orderBy('pd.model', 'ASC');

		$rows = $b->get()->getResultArray();

		// Collect all pmids for batch queries
		$pmids = array_column($rows, 'pmid');

		// Batch: documents
		$allDocs = [];
		if ($pmids) {
			$docRows = $this->document_model->whereIn('pmid', $pmids)->where('status', 1)->findAll();
			foreach ($docRows as $d) {
				$allDocs[$d['pmid']][] = $d;
			}
		}

		// Batch: dependency counts + details
		$allDeps = [];
		if ($pmids) {
			$depRows = $this->db->table('tbl_product_model_dependency dep')
				->select('dep.parent_pmid, dep.child_pmid, dep.is_required, cp.product AS child_product, cp.brand AS child_brand, cp.model AS child_model, cp.size AS child_size')
				->join('product_detail cp', 'cp.pmid = dep.child_pmid', 'left')
				->whereIn('dep.parent_pmid', $pmids)
				->where('dep.status', 1)
				->get()->getResultArray();
			foreach ($depRows as $d) {
				$allDeps[$d['parent_pmid']][] = $d;
			}
		}

		foreach ($rows as &$row) {
			$row['docs'] = $allDocs[$row['pmid']] ?? [];
			$row['deps'] = $allDeps[$row['pmid']] ?? [];
			$row['dep_count'] = count($row['deps']);
		}
		unset($row);

		return $this->jsonResponse(['error' => 'No', 'rows' => $rows, 'total' => count($rows)]);
	}

	/**
	 * Legacy DataTable endpoint (kept for backward compat).
	 */
	public function product_list(){

		$builder = $this->db->table('product_detail');
		$builder->select('product, brand, size, model, usable_capacity, open_solar_model, warranty_statement, performance_statement, "" as documents, warranty_statement, performance_statement, pid, pbid, psid, pmid, product_status, brand_status, size_status, model_status');

		return DataTable::of($builder)
		->edit('product', function($row, $meta){

			if($row->product_status){
				return "<span class='change_status' data-parameter='product_status' data-status=".$row->product_status."><i class='btn btn-xs btn-success fa-toggle-on'></i> </span>".$row->product;
			}else{
				return "<span class='change_status' data-parameter='product_status' data-status=".$row->product_status."><i class='btn btn-xs btn-danger fa-toggle-off'></i> </span>".$row->product;
			}
		})
		->edit('brand', function($row, $meta){

			$html = '';
			if($row->product_status){
				if($row->brand_status){
					$html .= "<span class='change_status' data-parameter='brand_status' data-status=".$row->brand_status."><i class='btn btn-xs btn-success fas fa-toggle-on'></i> </span>";
				}else{
					$html .= "<span class='change_status' data-parameter='brand_status' data-status=".$row->brand_status."><i class='btn btn-xs btn-danger fas fa-toggle-off'></i> </span>";
				}
			}
			$html .= esc($row->brand);

			// Fetch manufacturer info from brand table
			$brandRow = db_connect()->table('tbl_product_brand')->select('manufacturer_url, manufacturer_contact_no')->where('id', $row->pbid)->get()->getRowArray();
			$url   = esc($brandRow['manufacturer_url'] ?? '');
			$phone = esc($brandRow['manufacturer_contact_no'] ?? '');
			$brand = esc($row->brand ?? '');
			$hasInfo = ($url || $phone) ? 'text-success' : 'text-muted';
			$html .= " <button class='btn btn-xs edit-manufacturer {$hasInfo}' data-pbid='{$row->pbid}' data-brand='{$brand}' data-url='{$url}' data-phone='{$phone}' title='Manufacturer details'><i class='fas fa-industry'></i></button>";
			return $html;

		})
		->edit('size', function($row, $meta){
			
			if($row->product_status){
				if($row->size_status){
					return "<span class='change_status' data-parameter='size_status' data-status=".$row->size_status."><i class='btn btn-xs btn-success waves-effect waves-light fas fa-toggle-on'></i> </span>".$row->size;
				}else{
					return "<span class='change_status' data-parameter='size_status' data-status=".$row->size_status."><i class='btn btn-xs btn-danger waves-effect waves-light fas fa-toggle-off'></i> </span>".$row->size;
				}
			}else{
				return $row->size;
			}
			
		})
		->edit('model', function($row, $meta){
			
			if($row->product_status){
				if($row->model_status){
					return "<span class='change_status' data-parameter='model_status' data-status=".$row->model_status."><i class='btn btn-xs btn-success waves-effect waves-light fas fa-toggle-on'></i> </span>".$row->model;
				}else{
					return "<span class='change_status' data-parameter='model_status' data-status=".$row->model_status."><i class='btn btn-xs btn-danger waves-effect waves-light fas fa-toggle-off'></i> </span>".$row->model;
				}
			}else{
				return $row->model;
			}
			
		})
		->edit('warranty_statement', function($row, $meta){
		
			return "<span class='change_statement' data-type='warranty' data-pmid=".$row->pmid."><i class='btn btn-xs btn-primary waves-effect waves-light fas fa-pencil-alt'></i> ".$row->warranty_statement."</span>";
			
		})
		->edit('performance_statement', function($row, $meta){
		
			return "<span class='change_statement' data-type='performance' data-pmid=".$row->pmid."><i class='btn btn-xs btn-primary waves-effect waves-light fas fa-pencil-alt'></i> ".$row->performance_statement."</span>";
			
		})
		->edit('usable_capacity', function($row, $meta){
		
			if( in_array($row->pid,[3])){
				return "<span class='usable_capacity' data-usable_capacity=".$row->usable_capacity." data-pmid=".$row->pmid."><i class='btn btn-sm btn-primary waves-effect waves-light fas fa-pencil-alt'></i> ".$row->usable_capacity."</span>";
			}else{
				return "";
			}
		})
		->edit('documents', function($row, $meta){
			
			$arDocs = $this->document_model->where(['status' => 1, 'pmid' => $row->pmid])->findAll();
			
			$documents = "";
			if( !empty($arDocs)){
				$documents.= "<ul class='list-group list-group-flush'>";
				foreach($arDocs as $doc){
					$documents.="<li class='list-group-item'><span class='btn btn-xs btn-danger fas fa-trash float-start delete_document' data-id=".$doc['id']."></span>&nbsp;<a href=".$doc['fileurl']." target='_blank'>".$doc['doc_type']."</a></li>";
				}
				$documents.= "</ul>";
			}
	
			return $documents;
		})
		->add('action', function($row){
			
			$action = '<div class="button-list" data-pid='.$row->pid.' data-pbid='.$row->pbid.' data-psid='.$row->psid.' data-pmid='.$row->pmid.'>';
			
			$action .= "<a class='btn btn-xs btn-warning manage_dependency' href='javascript:void(0)' title='Manage dependency rules'>
				<i class='fas fa-sitemap'></i>
			</a>&nbsp;";
			
			$action.="<a class='btn btn-xs btn-primary upload_document' data-id=".$row->pmid." data-type='warranty'><i class='fas fa-cloud-upload'></i></a>&nbsp;";
			
			$action.='</div>';
			
			return $action;
			
		},'first')
		->addNumbering()
		->setSearchableColumns(['product', 'brand', 'size', 'model', 'open_solar_model'])
		->toJson();
		
	}
	
	public function change_status(){
		
		$pid 		= (int)$this->request->getPost('pid');
		$pbid 		= (int)$this->request->getPost('pbid');
		$psid 		= (int)$this->request->getPost('psid');
		$pmid 		= (int)$this->request->getPost('pmid');
		$status		= (int)$this->request->getPost('status');
		$parameter	= $this->request->getPost('parameter');
		
		if( $parameter == "product_status" ){
			
			$updated  = $this->crud->update('product_detail', [
				$parameter => ($status == 1 ? 0 : 1)
			], [
				'pid' => $pid,
			]);
		}
		
		if( $parameter == "brand_status" ){
			
			$updated  = $this->crud->update('product_detail', [
				$parameter => ($status == 1 ? 0 : 1)
			], [
				'pid' 	=> $pid,
				'pbid' 	=> $pbid,
			]);
		}
		
		if( $parameter == "size_status" ){
			
			$updated  = $this->crud->update('product_detail',[
				$parameter => ($status == 1 ? 0 : 1)
			], [
				'pid' 	=> $pid,
				'pbid' 	=> $pbid,
				'psid' 	=> $psid,
			]);
		}
		
		if( $parameter == "model_status" ){
			
			$updated  = $this->crud->update('product_detail', [
				$parameter => ($status == 1 ? 0 : 1)
			], [
				'pid' 	=> $pid,
				'pbid' 	=> $pbid,
				'psid' 	=> $psid,
				'pmid' 	=> $pmid,
			]);
		}
		
		if($updated){
			
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> "",
				'message' 	=> "Status changed successfully"
			]);
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'errors'	=> "",
				'message' 	=> "Something went wrong"
			]);
		}
	}
	
	public function update_usable_capacity(){
		
		$pmid 				= (int)$this->request->getPost('pmid');
		$usable_capacity 	= $this->request->getPost('usable_capacity');
		
		$updated  = $this->crud->update( 'tbl_product_model', [
			'usable_capacity' => $usable_capacity
		], [
			'id' => $pmid
		]);
		
		if($updated){
			
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> "",
				'message' 	=> "Usable capacity updated successfully"
			]);
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'errors'	=> "",
				'message' 	=> "Something went wrong"
			]);
		}
	}
	
	public function change_warranty_statement(){
		
		$pmid 		= (int)$this->request->getPost('pmid');
		$type 		= $this->request->getPost('type');
		$statement 	= $this->request->getPost('statement');
		
		$updated  = $this->crud->update( 'tbl_product_model', [
			$type.'_statement' => $statement
		], [
			'id' => $pmid
		]);
		
		if($updated){
			
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> "",
				'message' 	=> $type." updated successfully"
			]);
			
		}else{
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'errors'	=> "",
				'message' 	=> "Something went wrong"
			]);
		}
	}
	
	public function upload_action(){
		
		$document_type 	= $this->request->getPost('document_type');
		$pmid 			= $this->request->getPost('pmid');
		
		if($document_type == ""){
			return $this->response->setJSON([
				'error' 	=> "Yes",
				'message'	=> "Please selected document type."
			]);
		}
		
		$final_result 	= [];
		$error			= "No";
		
        if ($this->request->getFileMultiple('fileuploads')) {
			
            foreach($this->request->getFileMultiple('fileuploads') as $file)
            {   
				if ($file->isValid() && !$file->hasMoved())
                {
					$upload_folder 	= 'uploads/product';
					$filePath 		= WRITEPATH.$upload_folder;
					if( ! is_dir($filePath)){
						mkdir($filePath, 0755, TRUE);
					}
					
					$file->move($filePath);
					
					$filename = $file->getName();
					
					
					$s3 = service('s3');
				
					$s3_uploaded = $s3->upload_file_aws_s3( [
						'filename' 		=> $filename,
						'filepath' 		=> $filePath,
						'upload_folder' => $upload_folder,
						'extension' 	=> $file->getClientExtension(),
						'file'			=> $filePath.'/'.$filename
					]);
					
					if( $s3_uploaded['error'] == 'No'){
						
						$this->db->transBegin();
						
						$is_exists = $this->document_model->where([
							'status' 	=> 1,
							'pmid'		=> $pmid,
							'doc_type'	=> $document_type
						])->findAll();
						
						if( !empty($is_exists)){
							
							$this->document_model->update->where([
								'pmid' 			 	=> $pmid,
								'doc_type'			=> $document_type,
							],[
								'status' => 0
							]);
						}
						
						$doc_id = $this->document_model->insert([
							'pmid' 			 	=> $pmid,
							'doc_type'			=> $document_type,
							'document_name'		=> $filename,
							'fileurl'	 		=> $s3_uploaded['file_url']
						]);
						
						$this->db->transComplete();
					
						if ($this->db->transStatus() === FALSE)
						{
							$this->db->transRollback();
							
							$final_result[] = "Something went wrong.";
							
						}else{
							
							$this->db->transCommit();
							$final_result[] = "Uploaded successfully";
						}
						
						gc_collect_cycles();
						unlink($filePath.'/'.$file->getName());
						
					}else{
						$final_result[] = $uploaded['message'];
					}
                }else{
					$error			= "Yes";
					$final_result[] = "Please select file to upload";
				}
            }
        }
					
		return $this->response->setJSON([
			'error' 	=> $error,
			'message'	=> $final_result
		]);
			
	}
	
	public function delete_document(){
		
		$doc_id = $this->request->getPost('id');
		
		$this->db->transBegin();
						
		$this->crud->update( 'tbl_product_documents', [
			'status' => 0
		], [
			'id' => $doc_id
		]);
		
		$this->db->transComplete();
					
		if ($this->db->transStatus() === FALSE)
		{
			$this->db->transRollback();
			
			return $this->response->setJSON([
				'error' 	=> 'Yes',
				'errors'	=> '',
				'msg' 	=> "Something went wrong."
			]);
		
		}else{
			
			$this->db->transCommit();
			
			return $this->response->setJSON([
				'error' 	=> 'No',
				'errors'	=> '',
				'msg' 		=> "Uploaded document deleted successfully"
			]);
		}
	}
	
	public function add_manually()
    {
        $cfg = new OpenSolarCfg();
        $this->data['types'] = $cfg->types;
        return view("\Modules\Master\Views\\product\manual_product", $this->data);
    }
	
	public function autosuggest()
	{
		$type  = (string)$this->request->getPost('type');
		$q     = trim((string)$this->request->getPost('q'));
		$field = (string)$this->request->getPost('field');
		$brand = trim((string)$this->request->getPost('brand'));
		$size  = trim((string)$this->request->getPost('size'));

		$cfg = new \Config\OpenSolarProducts();

		$productM = model('\Modules\Master\Models\Product\ProductModel');
		$brandM   = model('\Modules\Master\Models\Product\ProductBrandModel');
		$sizeM    = model('\Modules\Master\Models\Product\ProductSizeModel');
		$modelM   = model('\Modules\Master\Models\Product\ProductModelModel');

		$pidRow = $productM->where('name', $cfg->label($type))->first();
		$pid = (int)($pidRow['id'] ?? 0);

		// ✅ always respond with csrf hash
		if (!$pid) {
			return $this->response->setJSON([
				'data' => [],
				'csrf' => csrf_hash(),
			]);
		}

		$limit = 20;
		$out = [];

		if ($field === 'brand') {
			$builder = $brandM->select('brand')->where('pid', $pid);

			// ✅ if q empty, still show top brands (optional)
			if ($q !== '') $builder->like('brand', $q);

			$rows = $builder->orderBy('brand', 'ASC')->findAll($limit);
			$out  = array_values(array_unique(array_column($rows, 'brand')));
		}

		elseif ($field === 'size') {
			$pbid = 0;
			if ($brand !== '') {
				$b = $brandM->where('pid', $pid)->where('brand', $brand)->first();
				$pbid = (int)($b['id'] ?? 0);
			}

			$builder = $sizeM->select('size')->where('pid', $pid);
			if ($pbid) $builder->where('pbid', $pbid);
			if ($q !== '') $builder->like('size', $q);

			// ✅ correct raw SQL orderBy
			$rows = $builder->orderBy('CAST(size AS DECIMAL(10,2))', 'ASC', false)->findAll($limit);
			$out  = array_values(array_unique(array_column($rows, 'size')));
		}

		elseif ($field === 'model') {
			$pbid = 0; $psid = 0;

			if ($brand !== '') {
				$b = $brandM->where('pid', $pid)->where('brand', $brand)->first();
				$pbid = (int)($b['id'] ?? 0);
			}

			if ($pbid && $size !== '') {
				$s = $sizeM->where('pid', $pid)->where('pbid', $pbid)->where('size', $size)->first();
				$psid = (int)($s['id'] ?? 0);
			}

			$builder = $modelM->select('model')->where('pid', $pid);
			if ($pbid) $builder->where('pbid', $pbid);
			if ($psid) $builder->where('psid', $psid);
			if ($q !== '') $builder->like('model', $q);

			$rows = $builder->orderBy('model', 'ASC')->findAll($limit);
			$out  = array_values(array_unique(array_column($rows, 'model')));
		}

		return $this->response->setJSON([
			'data' => $out,
			'csrf' => csrf_hash(), // ✅ refresh token every request
		]);
	}
	
	/**
	 * Return all brands/sizes/models for cascading selects (one call per level).
	 */
	public function cascadeOptions()
	{
		$type  = (string)$this->request->getPost('type');
		$field = (string)$this->request->getPost('field');
		$brand = trim((string)$this->request->getPost('brand'));
		$size  = trim((string)$this->request->getPost('size'));

		$cfg = new \Config\OpenSolarProducts();

		$productM = model('\Modules\Master\Models\Product\ProductModel');
		$brandM   = model('\Modules\Master\Models\Product\ProductBrandModel');
		$sizeM    = model('\Modules\Master\Models\Product\ProductSizeModel');
		$modelM   = model('\Modules\Master\Models\Product\ProductModelModel');

		$pidRow = $productM->where('name', $cfg->label($type))->first();
		$pid = (int)($pidRow['id'] ?? 0);

		if (!$pid) {
			return $this->response->setJSON(['data' => [], 'csrf' => csrf_hash()]);
		}

		$out = [];

		if ($field === 'brand') {
			$rows = $brandM->select('brand')
				->where('pid', $pid)
				->orderBy('brand', 'ASC')
				->findAll();
			$out = array_values(array_unique(array_column($rows, 'brand')));
		}
		elseif ($field === 'size') {
			$pbid = 0;
			if ($brand !== '') {
				$b = $brandM->where('pid', $pid)->where('brand', $brand)->first();
				$pbid = (int)($b['id'] ?? 0);
			}

			$builder = $sizeM->select('size')->where('pid', $pid);
			if ($pbid) $builder->where('pbid', $pbid);

			$rows = $builder->orderBy('CAST(size AS DECIMAL(10,2))', 'ASC', false)->findAll();
			$out = array_values(array_unique(array_column($rows, 'size')));
		}
		elseif ($field === 'model') {
			$pbid = 0; $psid = 0;

			if ($brand !== '') {
				$b = $brandM->where('pid', $pid)->where('brand', $brand)->first();
				$pbid = (int)($b['id'] ?? 0);
			}
			if ($pbid && $size !== '') {
				$s = $sizeM->where('pid', $pid)->where('pbid', $pbid)->where('size', $size)->first();
				$psid = (int)($s['id'] ?? 0);
			}

			$builder = $modelM->select('model')->where('pid', $pid);
			if ($pbid) $builder->where('pbid', $pbid);
			if ($psid) $builder->where('psid', $psid);

			$rows = $builder->orderBy('model', 'ASC')->findAll();
			$out = array_values(array_unique(array_column($rows, 'model')));
		}
		elseif ($field === 'skus') {
			$pbid = 0; $psid = 0;

			if ($brand !== '') {
				$b = $brandM->where('pid', $pid)->where('brand', $brand)->first();
				$pbid = (int)($b['id'] ?? 0);
			}
			if ($pbid && $size !== '') {
				$s = $sizeM->where('pid', $pid)->where('pbid', $pbid)->where('size', $size)->first();
				$psid = (int)($s['id'] ?? 0);
			}

			$builder = $modelM->select('skus')->where('pid', $pid)->where('skus IS NOT NULL');
			if ($pbid) $builder->where('pbid', $pbid);
			if ($psid) $builder->where('psid', $psid);

			$rows = $builder->orderBy('skus', 'ASC')->findAll();
			$out = array_values(array_unique(array_filter(array_column($rows, 'skus'))));
		}

		return $this->response->setJSON([
			'data' => $out,
			'csrf' => csrf_hash(),
		]);
	}

	public function bulk_manual_save()
	{
		$type = (string)$this->request->getPost('type');
		$rows = $this->request->getPost('rows');

		if (!is_array($rows) || empty($rows)) {
			return $this->response->setJSON(['error'=>'Yes','message'=>'No rows to save']);
		}

		$cfg = new \Config\OpenSolarProducts();

		$productM = model('\Modules\Master\Models\Product\ProductModel');
		$brandM   = model('\Modules\Master\Models\Product\ProductBrandModel');
		$sizeM    = model('\Modules\Master\Models\Product\ProductSizeModel');
		$modelM   = model('\Modules\Master\Models\Product\ProductModelModel');

		$db = db_connect();
		$db->transStart();

		$pid = $this->ensureProductType($productM, $cfg, $type);

		$ok = 0; $fail = 0; $errors = [];

		foreach ($rows as $idx => $r) {
			$brand = trim((string)($r['brand'] ?? ''));
			$size  = $r['size'] ?? null;
			$model = trim((string)($r['model'] ?? ''));
			$skus  = trim((string)($r['skus'] ?? ''));

			$pw = $r['product_warranty'] ?? null;
			$fw = $r['performance_warranty'] ?? null;

			if ($brand === '' || $model === '') {
				$fail++; $errors[] = "Row ".($idx+1).": Brand & Model required";
				continue;
			}

			if ($size !== null && $size !== '' && !is_numeric($size)) {
				$fail++; $errors[] = "Row ".($idx+1).": Size must be numeric";
				continue;
			}

			$pbid = $this->ensureBrand($brandM, $pid, $brand);
			$psid = 0;

			if ($size !== null && $size !== '') {
				$size = $this->normalizeNumericString($size);
				$psid = $this->ensureSize($sizeM, $pid, $pbid, $size);
			}

			$wType = $this->warrantyLabelForType($type);

			$warranty_statement = null;
			if (($t = $this->yearsToText($pw)) !== null) {
				$warranty_statement = "{$t} product warranty on {$wType}";
			}

			$performance_statement = null;
			if (($t = $this->yearsToText($fw)) !== null) {
				$performance_statement = "{$t} performance warranty on {$wType}";
			}

			$saved = $this->upsertProductModel($modelM, [
				'pid' => $pid,
				'pbid' => $pbid,
				'psid' => $psid,
				'model' => $model,
				'open_solar_model' => null,
				'skus' => ($skus !== '' ? $skus : null),
				'warranty_statement' => $warranty_statement,
				'performance_statement' => $performance_statement,
				'additional_attr' => json_encode(['manual'=>true,'type'=>$type]),
				'status' => 1,
			]);

			$saved ? $ok++ : $fail++;
		}

		$db->transComplete();

		return $this->response->setJSON([
			'error' => 'No',
			'message' => "Saved {$ok}, Failed {$fail}",
			'row_errors' => $errors
		]);
	}
	
	public function product_dependency_form()
	{
		$pid  = (int)$this->request->getPost('pid');
		$pmid = (int)$this->request->getPost('pmid');

		if (!$pid || !$pmid) {
			return $this->response->setStatusCode(422)->setBody('Invalid request');
		}
		
		$arSelectedModel = $this->db->table('product_detail')->select('brand, size, model')->where('pmid',$pmid)->get()->getRowArray();
		
		// Existing rules grouped by child_pid
		$existing = $this->db->table('tbl_product_model_dependency')
			->select('child_pid, child_pbid, child_psid, child_pmid')
			->where('parent_pid', $pid)
			->where('parent_pmid', $pmid)
			->where('status', 1)
			->orderBy('child_pid', 'ASC')
			->get()->getResultArray();

		$grouped = [];
		foreach ($existing as $r) {
			$cPid  = (int)$r['child_pid'];
			$cPbid = (int)($r['child_pbid'] ?? 0);
			$cPsid = (int)($r['child_psid'] ?? 0);
			$key = $cPid.'|'.$cPbid.'|'.$cPsid;

			if (!isset($grouped[$key])) {
				$grouped[$key] = [
					'child_pid'   => $cPid,
					'child_pbid'  => $cPbid,
					'child_psid'  => $cPsid,
					'child_pmids' => [],
				];
			}
			$grouped[$key]['child_pmids'][] = (int)$r['child_pmid'];
		}

		// ensure unique pmids
		foreach ($grouped as $k => $g) {
			$grouped[$k]['child_pmids'] = array_values(array_unique($g['child_pmids']));
		}
		
		$opt 						= new LeadOptionsService();
		
		$this->data['phptojs'] = $this->phptojs->put(array(
			'arProduct' 	=> $opt->products(),
			'arBrands' 		=> $opt->product_brand(),
			'arSize' 		=> $opt->product_size(),
			'arModel' 		=> $opt->product_model(),
			'types'     	=> $opt->products(),
			'grouped' 		=> array_values($grouped)
		));
		
		$this->data['phptojs'] = $this->phptojs->getJsVars();
		
		return view('\Modules\Master\Views\product\product_dependency_form', array_merge( $this->data,[
			'pid'         		=> $pid,
			'pmid'        		=> $pmid,
			'arSelectedModel'	=> $arSelectedModel
		]));
	}

	public function product_dependency_save()
	{
		$pid  = (int) $this->request->getPost('pid');
		$pmid = (int) $this->request->getPost('pmid');

		$rules = $this->request->getPost('rules');
		if (!is_array($rules)) $rules = [];

		if (!$pid || !$pmid) {
			return $this->response->setJSON([
				'error'   => 'Yes',
				'message' => 'Invalid request (pid/pmid missing)',
				'csrf'    => csrf_hash(),
			]);
		}

		$db  = $this->db;
		$tbl = $db->table('tbl_product_model_dependency');

		$db->transBegin();

		try {
			$now = date('Y-m-d H:i:s');

			// ✅ SYNC MODE: remove everything first (so removed rows are deleted)
			$tbl->where('parent_pid', $pid)
				->where('parent_pmid', $pmid)
				->delete();

			$insert = [];

			foreach ($rules as $rule) {
				$childPid = (int) ($rule['child_pid'] ?? 0);
				if (!$childPid) continue;

				// ✅ NULL-safe (matches your table DEFAULT NULL)
				$childPbid = (int) ($rule['child_pbid'] ?? 0);
				$childPsid = (int) ($rule['child_psid'] ?? 0);

				$childPbid = $childPbid > 0 ? $childPbid : null;
				$childPsid = $childPsid > 0 ? $childPsid : null;

				$childPmids = $rule['child_pmids'] ?? [];
				if (!is_array($childPmids) || empty($childPmids)) continue;

				$childPmids = array_values(array_unique(array_map('intval', $childPmids)));

				foreach ($childPmids as $cp) {
					if (!$cp) continue;

					$insert[] = [
						'parent_pid'  => $pid,
						'parent_pmid' => $pmid,

						'child_pid'   => $childPid,
						'child_pbid'  => $childPbid, // NULL allowed ✅
						'child_psid'  => $childPsid, // NULL allowed ✅
						'child_pmid'  => (int) $cp,

						'is_required' => 1,
						'status'      => 1,
						'created_at'  => $now,
						'updated_at'  => $now,
					];
				}
			}

			// If user removed all rules, insert stays empty, DB remains cleared ✅
			if (!empty($insert)) {
				// Your UNIQUE key prevents duplicates; insertBatch is fine.
				$tbl->insertBatch($insert);
			}

			if ($db->transStatus() === false) {
				$db->transRollback();
				return $this->response->setJSON([
					'error'   => 'Yes',
					'message' => 'DB transaction failed',
					'csrf'    => csrf_hash(),
				]);
			}

			$db->transCommit();

			return $this->response->setJSON([
				'error'   => 'No',
				'message' => 'Dependency rules saved successfully',
				'csrf'    => csrf_hash(),
			]);

		} catch (\Throwable $e) {
			$db->transRollback();
			return $this->response->setJSON([
				'error'   => 'Yes',
				'message' => $e->getMessage(),
				'csrf'    => csrf_hash(),
			]);
		}
	}
	
	public function brands_by_pid()
	{
		$pid = (int)($this->request->getGet('pid') ?? 0);

		$rows = [];
		if ($pid) {
			$rows = $this->db->table('tbl_product_model pm')
				->select('pm.pbid, b.brand as brand_name')
				->join('tbl_product_brand b', 'b.id = pm.pbid', 'left')
				->where('pm.pid', $pid)
				->where('pm.status', 1)
				->groupBy(['pm.pbid', 'b.brand'])
				->orderBy('b.brand', 'ASC')
				->get()->getResultArray();
		}

		return $this->response->setJSON(['error'=>'No','data'=>$rows,'csrf'=>csrf_hash()]);
	}
	
	public function sizes_by_pid_brand()
	{
		$pid  = (int)($this->request->getGet('pid') ?? 0);
		$pbid = (int)($this->request->getGet('pbid') ?? 0);

		$rows = [];
		if ($pid && $pbid) {
			$rows = $this->db->table('tbl_product_model pm')
				->select('pm.psid, s.size as size_name')
				->join('tbl_product_size s', 's.id = pm.psid', 'left')
				->where('pm.pid', $pid)
				->where('pm.pbid', $pbid)
				->where('pm.status', 1)
				->groupBy(['pm.psid', 's.size'])
				->orderBy('s.size', 'ASC')
				->get()->getResultArray();
		}

		return $this->response->setJSON(['error'=>'No','data'=>$rows,'csrf'=>csrf_hash()]);
	}
	
	public function models_by_filter()
	{
		$pid  = (int)($this->request->getGet('pid') ?? 0);
		$pbid = (int)($this->request->getGet('pbid') ?? 0);
		$psid = (int)($this->request->getGet('psid') ?? 0);

		$b = $this->db->table('tbl_product_model')
			->select('id, model')
			->where('status', 1);

		if ($pid)  $b->where('pid', $pid);
		if ($pbid) $b->where('pbid', $pbid);

		// size is optional
		if ($psid) $b->where('psid', $psid);

		$rows = $b->orderBy('model', 'ASC')->get()->getResultArray();

		return $this->response->setJSON(['error'=>'No','data'=>$rows,'csrf'=>csrf_hash()]);
	}

	/* ============================================================
	   Brand Management
	============================================================ */

	public function brands()
	{
		$brands = $this->db->table('tbl_product_brand b')
			->select('b.*, p.name AS product_name')
			->join('tbl_product p', 'p.id = b.pid', 'left')
			->orderBy('p.name', 'ASC')
			->orderBy('b.brand', 'ASC')
			->get()->getResultArray();

		$products = $this->db->table('tbl_product')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();

		return view('Modules\Master\Views\product\brands', array_merge($this->data, [
			'title'    => 'Product Brands',
			'brands'   => $brands,
			'products' => $products,
		]));
	}

	public function brandSave()
	{
		if ($bad = $this->isAjaxCall()) return $bad;

		$brandM = model('\Modules\Master\Models\Product\ProductBrandModel');
		$id     = (int) ($this->request->getPost('id') ?? 0);
		$data   = [
			'brand'                    => trim($this->request->getPost('brand') ?? ''),
			'manufacturer_url'         => trim($this->request->getPost('manufacturer_url') ?? ''),
			'manufacturer_contact_no'  => trim($this->request->getPost('manufacturer_contact_no') ?? ''),
		];

		if (empty($data['brand'])) {
			return $this->jsonResponse(['error' => 'Yes', 'message' => 'Brand name is required']);
		}

		if ($id > 0) {
			$brandM->update($id, $data);
			$msg = 'Brand updated';
		} else {
			$data['pid']    = (int) $this->request->getPost('pid');
			$data['status'] = 1;
			$brandM->insert($data);
			$msg = 'Brand created';
		}

		return $this->jsonResponse(['error' => 'No', 'message' => $msg]);
	}

}
