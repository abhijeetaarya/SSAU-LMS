<?php 

namespace Modules\Leads\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Modules\Leads\Services\LeadOptionsService;

class LeadsImportController extends BaseController
{	
	
	public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
		parent::initController($request, $response, $logger);
    }
	
    public function index(){
		
		if ( !auth()->user()->can('leads.import')) {
			return redirect()->route('no-access');
		}
		
        return view('Modules\Leads\Views\import\index', $this->data);
    }
	
    /**
	 * Dropdown options used by preview UI (role/vendor scoped via LeadOptionsService)
	 */
	public function options(): ResponseInterface
	{
		$ctx = $this->ctx();
		$opt = new LeadOptionsService();

        return $this->response->setJSON([
            'status' 			=> 'success',
            'agents' 			=> $opt->agents($ctx, $ctx['vendor_id'] ?: null),
            'titles'    		=> $opt->titles(),
            'states'    		=> $opt->states(),
            'lead_types'    	=> $opt->lead_type(),
            'lead_appointment'  => $opt->lead_appt(),
        ]);
    }
	
    public function upload(): ResponseInterface
    {
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid file upload']);
        }

        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Only xlsx/xls/csv allowed']);
        }

        $path = WRITEPATH . 'uploads/leads_import/';
        if (!is_dir($path)) mkdir($path, 0775, true);

        $newName = $file->getRandomName();
        $file->move($path, $newName);
        $fullPath = $path . $newName;

        $rows = $this->readSheet($fullPath);
        if (!$rows) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'No data found in sheet']);
        }

        $lookups = $this->buildLookups();

        $preview = [];
        $invalid = 0;

        foreach ($rows as $i => $row) {

            $mapped = $this->mapRow($row, $lookups);

            [$ok, $errors] = $this->validateRow($mapped);
            if (!$ok) $invalid++;

            $preview[] = [
                'row_no' => $i + 2,
                'data'   => $mapped,
                'valid'  => $ok,
                'errors' => $errors,
                'raw'    => [
                    'agent'            => $row['agent'] ?? '',
                    'lead_type'        => $row['lead_type'] ?? ($row['lead_cat'] ?? ''),
                    'lead_appointment' => $row['lead_appt'] ?? ($row['lead_appointment'] ?? ''),
                    'state'            => $row['state'] ?? '',
                ]
            ];
        }

        $token = bin2hex(random_bytes(16));
        session()->set('leads_import_' . $token, [
            'path' => $fullPath,
            'ts'   => time(),
        ]);

        return $this->response->setJSON([
            'status'      => 'success',
            'token'       => $token,
            'total'       => count($preview),
            'invalid'     => $invalid,
            'previewRows' => $preview,
        ]);
    }

    public function commit(): ResponseInterface
	{
		// FormData / normal POST
		$token    = (string) $this->request->getPost('token');
		$rowsJson = (string) $this->request->getPost('rows');

		if ($token === '' || $rowsJson === '') {
			return $this->response->setJSON([
				'status'  => 'error',
				'message' => 'Token/rows missing',
			]);
		}

		// Clean invalid bytes/control chars (Excel sometimes brings these)
		$rowsJson = mb_convert_encoding($rowsJson, 'UTF-8', 'UTF-8');
		$rowsJson = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $rowsJson);

		$rows = json_decode($rowsJson, true);

		if (!is_array($rows) || empty($rows)) {
			return $this->response->setJSON([
				'status'  => 'error',
				'message' => 'Rows JSON invalid',
				'debug'   => [
					'json_error' => json_last_error_msg(),
					'rows_head'  => substr($rowsJson, 0, 200),
				]
			]);
		}

		$db = db_connect();
		$t  = $db->table('leads');

		$inserted = 0;
		$skippedDuplicates = 0;
		$failed = [];

		$db->transStart();

		foreach ($rows as $r) {
			
			$data = $r['data'] ?? [];

			$data['create_date']      = mysql_date($data['create_date']);
			$data['interaction_date'] = mysql_date($data['interaction_date']);
			$data['interaction_time'] = mysql_time($data['interaction_time']);

			[$ok, $errors] = $this->validateRow($data);

			if (!$ok) {
				$failed[] = ['row_no' => $r['row_no'] ?? null, 'errors' => $errors, 'data' => $data];
				continue;
			}

			// Duplicate check (phone_no based)
			// if (!empty($data['phone_no'])) {
				// $exists = $db->table('leads')
					// ->select('id')
					// ->where('phone_no', $data['phone_no'])
					// ->get()->getRowArray();

				// if ($exists) {
					// $skippedDuplicates++;
					// continue;
				// }
			// }
			
			if ( ! auth()->user()->inGroup('vendor', 'agent')) {
				$data['vendor_id'] 		= $this->ctx()['vendor_id'];
				$data['lead_source'] 	= 1;
				$data['qc_status'] 		= "QC";
			}else{
				$data['vendor_id'] 		= $this->ctx()['vendor_id'];
				$data['lead_source'] 	= 1;
				$data['qc_status'] 		= "QC";
			}
		
			if ($t->insert($data)) {
				$inserted++;
			} else {
				$failed[] = [
					'row_no' => $r['row_no'] ?? null,
					'errors' => ['db' => 'Insert failed'],
					'data'   => $data
				];
			}
		}

		$db->transComplete();

		if ($db->transStatus() === false) {
			return $this->response->setJSON([
				'status'  => 'error',
				'message' => 'Transaction failed. Rollback executed.'
			]);
		}

		return $this->response->setJSON([
			'status'            => 'success',
			'inserted'          => $inserted,
			'skippedDuplicates' => $skippedDuplicates,
			'failedCount'       => count($failed),
			'failed'            => $failed,
			'csrfHash'          => csrf_hash(),
		]);
	}

    /* ============================================================
       Helpers
    ============================================================ */

    private function readSheet(string $fullPath): array
    {
        $spreadsheet = IOFactory::load($fullPath);
        $sheet = $spreadsheet->getActiveSheet();
        $raw = $sheet->toArray(null, true, true, true);

        if (count($raw) < 2) return [];

        $headerRow = array_shift($raw);
        $headers = [];

        foreach ($headerRow as $col => $val) {
            $key = $this->normalizeHeader((string)$val);
            if ($key !== '') $headers[$col] = $key;
        }

        $rows = [];
        foreach ($raw as $r) {
            $rowAssoc = [];
            foreach ($headers as $col => $key) {
                $rowAssoc[$key] = isset($r[$col]) ? trim((string)$r[$col]) : '';
            }
            if (implode('', $rowAssoc) === '') continue;
            $rows[] = $rowAssoc;
        }
        return $rows;
    }

    private function normalizeHeader(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9]+/', '_', $s);
        return trim($s, '_');
    }

    private function buildLookups(): array
    {
		$ctx = $this->ctx();
		$opt = new LeadOptionsService();

        // Agents map: "abhijeet singh" => 123
        $agents = $opt->agents($ctx, $ctx['vendor_id'] ?: null);
        $agentMap = [];
        foreach ($agents as $a) {
            $agentMap[$this->normKey($a['name'])] = (int)$a['id'];
        }

        // Lead types map: "residential" => ID
        $leadTypes = $opt->lead_type();
        $leadTypeMap = [];
        foreach ($leadTypes as $lt) {
            $leadTypeMap[$this->normKey($lt['name'])] = $lt['id'];
        }

        // Lead/Appt map: "appointment" => ID
        $leadAppt = $opt->lead_appt();
        $leadApptMap = [];
        foreach ($leadAppt as $la) {
            $leadApptMap[$this->normKey($la['name'])] = $la['id'];
        }

		// ✅ State map: allow matching by "VIC" OR by name
        $states = $opt->states();
        $stateMap = [];
        foreach ($states as $s) {
            $id   = $s['id']   ?? $s['name'] ?? '';
            $name = $s['name'] ?? $s['id']   ?? '';
            if ($id !== '')   $stateMap[$this->normKey((string)$id)] = $id;
            if ($name !== '') $stateMap[$this->normKey((string)$name)] = $id;
        }

        return [
            'agentMap'     => $agentMap,
            'leadTypeMap'  => $leadTypeMap,
            'leadApptMap'  => $leadApptMap,
            'stateMap'     => $stateMap,
        ];
    }

    private function normKey(string $s): string
    {
        $s = strtolower(trim($s));
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    }

    /**
     * Option 2 mapping: Excel has NAME text, we auto-match to IDs.
     * Excel headers normalize to: agent, lead_type, lead_appt, state...
     */
    private function mapRow(array $row, array $lookups): array
    {
        $agentText    = (string)($row['agent'] ?? '');
        $leadTypeText = (string)($row['lead_type'] ?? ($row['lead_cat'] ?? ''));
        $leadApptText = (string)($row['lead_appt'] ?? ($row['lead_appointment'] ?? ''));
        $stateText    = (string)($row['state'] ?? '');

        $repId      = $lookups['agentMap'][$this->normKey($agentText)] ?? 0;
        $leadTypeId = $lookups['leadTypeMap'][$this->normKey($leadTypeText)] ?? '';
        $leadApptId = $lookups['leadApptMap'][$this->normKey($leadApptText)] ?? '';
        $stateID    = $lookups['stateMap'][$this->normKey($stateText)] ?? '';

        return [
            'create_date'       => $this->toDate($row['create_date'] ?? null),
            'rep_id'            => (int)$repId,
            'lead_cat'          => $leadTypeId,
            'lead_appointment'  => $leadApptId,

            'title'             => $this->normalizeTitle((string)($row['title'] ?? '')),
            'first_name'        => (string)($row['first_name'] ?? ''),
            'last_name'         => (string)($row['last_name'] ?? ''),
            'phone_no'          => (string)($row['phone_no'] ?? ''),
            'mobile_no'         => (string)($row['mobile_no'] ?? ''),
            'address'           => (string)($row['address'] ?? ''),
            'suburb'            => (string)($row['suburb'] ?? ''),
            'state'             => $stateID,
            'postcode'          => (string)($row['postcode'] ?? ''),
            'email'             => (string)($row['email'] ?? ''),
            'electricity_bill'  => (string)($row['electricity_bill'] ?? ''),
            'interaction_date'  => $this->toDate($row['interaction_date'] ?? null),
            'interaction_time'  => $this->toTime($row['interaction_time'] ?? null),
            'remarks'           => (string)($row['remarks'] ?? ''),
        ];
    }

    private function normalizeTitle(string $t): string
    {
        $t = trim($t);
        if ($t === '') return '';
        $t = ucfirst(strtolower($t));
        $allowed = ['Mr','Mrs','Ms','Miss','Dr'];
        return in_array($t, $allowed, true) ? $t : $t;
    }

    private function toDate($v): ?string
    {
        $v = trim((string)$v);
        if ($v === '') return null;
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function toTime($v): ?string
    {
        $v = trim((string)$v);
        if ($v === '') return null;
        $ts = strtotime($v);
        return $ts ? date('H:i:s', $ts) : null;
    }

    private function validateRow(array $data): array
	{
		// Normalize some fields before validation (optional but recommended)
		$data['email']    = trim((string)($data['email'] ?? ''));
		$data['phone_no'] = trim((string)($data['phone_no'] ?? ''));
		$data['postcode'] = trim((string)($data['postcode'] ?? ''));
		$data['state']    = trim((string)($data['state'] ?? ''));

		$rules = [
			'create_date' => [
				'rules'  => 'required|valid_date[Y-m-d]',
				'errors' => [
					'required'   => 'Create date is required.',
					'valid_date' => 'Create date must be in format DD-MMM-YY (e.g. 17-Dec-25).',
				],
			],
			'lead_cat' => [
				'rules'  => 'required|in_list[Residential,Commercial]',
				'errors' => [
					'required' => 'Please select lead category.',
					'in_list'  => 'Lead category must be Residential or Commercial.',
				],
			],
			'lead_appointment' => [
				'rules'  => 'required|in_list[Lead,Appointment]',
				'errors' => [
					'required' => 'Please select Lead or Appointment.',
					'in_list'  => 'Invalid lead appointment type.',
				],
			],
			'title' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Please select title.',
				],
			],
			'first_name' => [
				'rules'  => 'required|alpha_numeric_space',
				'errors' => [
					'required'            => 'First name is required.',
					'alpha_numeric_space' => 'First name can contain letters and numbers only.',
				],
			],
			'last_name' => [
				'rules'  => 'required|alpha_numeric_space',
				'errors' => [
					'required'            => 'Last name is required.',
					'alpha_numeric_space' => 'Last name can contain letters and numbers only.',
				],
			],
			'phone_no' => [
			  'rules'  => 'required_without[mobile_no]|permit_empty|regex_match[/^(02|03|07|08)\d{8}$/]',
			  'errors' => [
				'required_without' => 'Phone or Mobile number is required.',
				'regex_match'      => 'Phone number must be valid AU landline (02,03,07,08 + 8 digits).',
			  ],
			],

			'mobile_no' => [
			  'rules'  => 'required_without[phone_no]|permit_empty|regex_match[/^04\d{8}$/]',
			  'errors' => [
				'required_without' => 'Phone or Mobile number is required.',
				'regex_match'      => 'Mobile number must be valid AU mobile (04xxxxxxxx).',
			  ],
			],
			'address' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Address is required.',
				],
			],
			'suburb' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Suburb is required.',
				],
			],
			'state' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'State is required.',
				],
			],
			'postcode' => [
				'rules'  => 'required|numeric|exact_length[4]',
				'errors' => [
					'required'     => 'Postcode is required.',
					'numeric'      => 'Postcode must be numeric.',
					'exact_length' => 'Postcode must be exactly 4 digits.',
				],
			],
			'interaction_date' => [
				'rules'  => 'required|valid_date[Y-m-d]',
				'errors' => [
					'required'   => 'Interaction date is required.',
					'valid_date' => 'Interaction date must be in format DD-MMM-YY.',
				],
			],
			'interaction_time' => [
				'rules'  => 'required',
				'errors' => [
					'required' => 'Interaction time is required.',
				],
			],
			'remarks' => [
				'rules'  => 'required|min_length[5]',
				'errors' => [
					'required'   => 'Remarks are required.',
					'min_length' => 'Remarks must be at least 5 characters long.',
				],
			]
		];

		$validation = \Config\Services::validation();
		$validation->reset();
		$validation->setRules($rules);

		$ok = $validation->run($data);

		$errors = $validation->getErrors();
		
		return [$ok, $errors];
	}
	
	
	public function validatePreview(): ResponseInterface
	{
		$token    = (string) $this->request->getPost('token');
		$rowsJson = (string) $this->request->getPost('rows');

		if ($token === '' || $rowsJson === '') {
			return $this->response->setJSON(['status'=>'error','message'=>'Token/rows missing']);
		}

		// sanitize
		$rowsJson = mb_convert_encoding($rowsJson, 'UTF-8', 'UTF-8');
		$rowsJson = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $rowsJson);

		$rows = json_decode($rowsJson, true);

		if (!is_array($rows) || empty($rows)) {
			return $this->response->setJSON([
				'status'  => 'error',
				'message' => 'Rows JSON invalid',
				'debug'   => ['json_error' => json_last_error_msg()]
			]);
		}

		$preview = [];
		$invalid = 0;

		foreach ($rows as $r) {
			$data = $r['data'] ?? [];

			// normalize
			$data['create_date']      = mysql_date($data['create_date'] ?? null);
			$data['interaction_date'] = mysql_date($data['interaction_date'] ?? null);
			$data['interaction_time'] = mysql_time($data['interaction_time'] ?? null);

			[$ok, $errors] = $this->validateRow($data);
			if (!$ok) $invalid++;

			$preview[] = [
				'row_no' => $r['row_no'] ?? null,
				'data'   => $data,
				'valid'  => $ok,
				'errors' => $errors,
				'raw'    => $r['raw'] ?? [],
			];
		}

		return $this->response->setJSON([
			'status'      => 'success',
			'invalid'     => $invalid,
			'previewRows' => $preview,
			'csrfHash'    => csrf_hash(),
		]);
	}
	
}