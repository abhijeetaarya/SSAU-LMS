<?php

namespace Modules\Stc\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class StcController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * GET /stc/ or /stc/panel or /stc/battery
     */
    public function dashboard()
    {
        $db = db_connect();
        $uri = current_url(true);
        $seg = $uri->getSegment(2) ?? '';

        $this->data['title']       = 'STC Management';
        $this->data['defaultType'] = ($seg === 'battery') ? 'battery' : 'panel';
        $this->data['suppliers']   = $db->table('tbl_suppliers')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();

        // States list
        $this->data['states'] = ['ACT','NSW','NT','QLD','SA','TAS','VIC','WA'];

        return view('\Modules\Stc\Views\dashboard', $this->data);
    }

    /**
     * POST /stc/datatable
     */
    public function datatable()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $db       = db_connect();
        $stcType  = $this->request->getPost('stc_type') ?? 'panel';
        $search   = $this->request->getPost('search')['value'] ?? '';
        $start    = (int)($this->request->getPost('start') ?? 0);
        $length   = (int)($this->request->getPost('length') ?? 25);
        $draw     = (int)($this->request->getPost('draw') ?? 1);

        $builder = $db->table('tbl_lead_stc_detail stc')
            ->select("stc.*,
                      l.first_name, l.last_name, l.phone_no, l.mobile_no, l.address, l.suburb, l.state, l.postcode,
                      s.name as supplier_name,
                      sl.sale_date, sl.install_date,
                      IFNULL(pv_kw.total_kw, 0) as ttl_system_size,
                      IFNULL(bty_kw.total_kw, 0) as ttl_battery_size,
                      u.alias_name as added_by_name")
            ->join('leads l', 'l.id = stc.lead_id', 'left')
            ->join('tbl_suppliers s', 's.id = stc.submitted_to', 'left')
            ->join('tbl_sale_lead sl', 'sl.lead_id = stc.lead_id', 'left')
            ->join('(SELECT lead_id, ROUND(SUM(system_size),2) as total_kw FROM tbl_lead_product_detail WHERE pid = 1 GROUP BY lead_id) pv_kw', 'pv_kw.lead_id = stc.lead_id', 'left')
            ->join('(SELECT lead_id, ROUND(SUM(system_size),2) as total_kw FROM tbl_lead_product_detail WHERE pid = 2 GROUP BY lead_id) bty_kw', 'bty_kw.lead_id = stc.lead_id', 'left')
            ->join('users_list u', 'u.id = stc.added_by', 'left')
            ->where('stc.stc_type', $stcType);

        // Search
        if ($search) {
            $builder->groupStart()
                ->like('l.id', $search)
                ->orLike('l.first_name', $search)
                ->orLike('l.last_name', $search)
                ->orLike('l.phone_no', $search)
                ->orLike('l.suburb', $search)
                ->orLike('stc.receipt_id', $search)
                ->orLike('stc.pvd_number', $search)
                ->orLike('stc.bulk_upload_id', $search)
            ->groupEnd();
        }

        // Filters
        $this->applyFilters($builder, $stcType);

        $total = (clone $builder)->countAllResults(false);
        $rows  = $builder->orderBy('stc.submitted_date', 'DESC')->limit($length, $start)->get()->getResultArray();

        $data = [];
        foreach ($rows as $r) {
            $custName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $kw = $stcType === 'panel'
                ? (float)($r['ttl_system_size'] ?? 0)
                : (float)($r['ttl_battery_size'] ?? 0);

            $data[] = [
                'id'               => (int)$r['id'],
                'lead_id'          => (int)$r['lead_id'],
                'customer'         => $custName,
                'phone'            => $r['phone_no'] ?? '',
                'suburb'           => $r['suburb'] ?? '',
                'state'            => $r['state'] ?? '',
                'kw'               => $kw,
                'submitted_to'     => $r['supplier_name'] ?? '-',
                'no_of_stc'        => (int)($r['no_of_stc'] ?? 0),
                'submitted_date'   => $r['submitted_date'] ?? '',
                'receipt_id'       => $r['receipt_id'] ?? '',
                'received_date'    => $r['received_date'] ?? '',
                'expected_price'   => (float)($r['expected_price'] ?? 0),
                'total_amount'     => (float)($r['total_amount'] ?? 0),
                'pvd_number'       => $r['pvd_number'] ?? '',
                'bulk_upload_id'   => $r['bulk_upload_id'] ?? '',
                'audit_fee_paid_date' => $r['audit_fee_paid_date'] ?? '',
                'stc_sold_date'    => $r['stc_sold_date'] ?? '',
                'sale_date'        => $r['sale_date'] ?? '',
                'install_date'     => $r['install_date'] ?? '',
                'added_by'         => $r['added_by_name'] ?? '',
            ];
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $total,
            'data'            => $data,
        ]);
    }

    /**
     * POST /stc/summary
     */
    public function summary()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $db      = db_connect();
        $stcType = $this->request->getPost('stc_type') ?? 'panel';

        $builder = $db->table('tbl_lead_stc_detail stc')
            ->select("COUNT(*) as cnt,
                      IFNULL(SUM(stc.no_of_stc),0) as total_stcs,
                      IFNULL(SUM(stc.expected_price),0) as total_expected,
                      IFNULL(SUM(stc.total_amount),0) as total_received")
            ->where('stc.stc_type', $stcType);

        // Apply same filters for consistent summary
        $this->applyFilters($builder, $stcType);

        $row = $builder->get()->getRowArray();
        $row['balance'] = (float)($row['total_expected'] ?? 0) - (float)($row['total_received'] ?? 0);

        return $this->jsonResponse(['error' => 'No', 'summary' => $row]);
    }

    /**
     * POST /stc/form — return offcanvas form HTML
     */
    public function form()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $id      = (int)$this->request->getPost('id');
        $leadId  = (int)$this->request->getPost('lead_id');
        $stcType = $this->request->getPost('stc_type') ?? 'panel';
        $db      = db_connect();

        $row = [];
        if ($id) {
            $row = $db->table('tbl_lead_stc_detail')->where('id', $id)->get()->getRowArray() ?? [];
            $leadId = (int)($row['lead_id'] ?? $leadId);
        } elseif ($leadId) {
            $row = $db->table('tbl_lead_stc_detail')
                ->where('lead_id', $leadId)
                ->where('stc_type', $stcType)
                ->get()->getRowArray() ?? [];
        }

        // Lead info
        $leadInfo = null;
        if ($leadId) {
            $leadInfo = $db->table('leads l')
                ->select("l.id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.address, l.suburb, l.state, l.postcode,
                          sl.sale_date, sl.system_type, sl.selected_system,
                          lsd.no_stc, lsd.no_battery_stc,
                          IFNULL(pv_kw.total_kw, 0) as ttl_system_size,
                          IFNULL(bty_kw.total_kw, 0) as ttl_battery_size")
                ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
                ->join('tbl_lead_system_detail lsd', 'lsd.lead_id = l.id AND lsd.sid = sl.selected_system', 'left')
                ->join('(SELECT lead_id, ROUND(SUM(system_size),2) as total_kw FROM tbl_lead_product_detail WHERE pid = 1 GROUP BY lead_id) pv_kw', 'pv_kw.lead_id = l.id', 'left')
                ->join('(SELECT lead_id, ROUND(SUM(system_size),2) as total_kw FROM tbl_lead_product_detail WHERE pid = 2 GROUP BY lead_id) bty_kw', 'bty_kw.lead_id = l.id', 'left')
                ->where('l.id', $leadId)
                ->get()->getRowArray();
        }

        // Uploaded invoice files
        $files = [];
        if ($leadId) {
            $files = $db->table('tbl_leads_files')
                ->select('id, filename, fileurl, created_at')
                ->where('lead_id', $leadId)
                ->where('doc_type', 19)
                ->where('invoice_type', $stcType)
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
        }

        $suppliers = $db->table('tbl_suppliers')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();

        return $this->response->setBody(view('\Modules\Stc\Views\partial\stc_form', [
            'row'       => $row,
            'stcType'   => $stcType,
            'leadId'    => $leadId,
            'leadInfo'  => $leadInfo,
            'files'     => $files,
            'suppliers' => $suppliers,
        ]))->setHeader('Content-Type', 'text/html');
    }

    /**
     * POST /stc/save
     */
    public function save()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $leadId  = (int)$this->request->getPost('lead_id');
        $stcType = $this->request->getPost('stc_type') ?? 'panel';

        if (!$leadId || !in_array($stcType, ['panel', 'battery'], true)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid lead or STC type.']);
        }

        $db   = db_connect();
        $data = [
            'lead_id'            => $leadId,
            'stc_type'           => $stcType,
            'submitted_to'       => ((int)$this->request->getPost('submitted_to') ?: null),
            'submitted_date'     => $this->request->getPost('submitted_date') ?: null,
            'no_of_stc'          => (int)($this->request->getPost('no_of_stc') ?? 0),
            'todays_stc_price'   => (float)($this->request->getPost('todays_stc_price') ?? 0),
            'stc_price_we_get'   => (float)($this->request->getPost('stc_price_we_get') ?? 0),
            'gst'                => $this->request->getPost('gst') ?? 'No',
            'expected_price'     => (float)($this->request->getPost('expected_price') ?? 0),
            'receipt_id'         => trim($this->request->getPost('receipt_id') ?? ''),
            'received_date'      => $this->request->getPost('received_date') ?: null,
            'amount'             => (float)($this->request->getPost('amount') ?? 0),
            'gst_amount'         => (float)($this->request->getPost('gst_amount') ?? 0),
            'total_amount'       => (float)($this->request->getPost('total_amount') ?? 0),
            'pvd_number'         => trim($this->request->getPost('pvd_number') ?? ''),
            'bulk_upload_id'     => trim($this->request->getPost('bulk_upload_id') ?? ''),
            'audit_fee_paid_date'=> $this->request->getPost('audit_fee_paid_date') ?: null,
            'stc_sold_date'      => $this->request->getPost('stc_sold_date') ?: null,
        ];

        $existing = $db->table('tbl_lead_stc_detail')
            ->where('lead_id', $leadId)
            ->where('stc_type', $stcType)
            ->get()->getRowArray();

        if ($existing) {
            $db->table('tbl_lead_stc_detail')->where('id', (int)$existing['id'])->update($data);
            $msg = ucfirst($stcType) . ' STC data updated.';
        } else {
            $data['added_by'] = (int)user_id();
            $db->table('tbl_lead_stc_detail')->insert($data);
            $msg = ucfirst($stcType) . ' STC data saved.';
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg]);
    }

    /**
     * POST /stc/update-field — inline field update
     */
    public function updateField()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $id    = (int)$this->request->getPost('id');
        $field = $this->request->getPost('field');
        $value = $this->request->getPost('value');

        $allowed = ['pvd_number', 'bulk_upload_id', 'audit_fee_paid_date', 'stc_sold_date', 'receipt_id', 'received_date'];
        if (!$id || !in_array($field, $allowed, true)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid field.']);
        }

        // Empty date should be null
        if (str_contains($field, 'date') && empty(trim($value))) {
            $value = null;
        }

        db_connect()->table('tbl_lead_stc_detail')->where('id', $id)->update([$field => $value]);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Updated.']);
    }

    /**
     * POST /stc/delete
     */
    public function delete()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        db_connect()->table('tbl_lead_stc_detail')->where('id', $id)->delete();
        return $this->jsonResponse(['error' => 'No', 'message' => 'STC record deleted.']);
    }

    /**
     * POST /stc/upload-invoice
     */
    public function uploadInvoice()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $leadId  = (int)$this->request->getPost('lead_id');
        $stcType = $this->request->getPost('stc_type') ?? 'panel';
        $files   = $this->request->getFiles();

        if (empty($files['files'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No files selected.']);
        }

        $db      = db_connect();
        $s3      = service('s3');
        $uploaded = 0;

        foreach ($files['files'] as $file) {
            if (!$file->isValid() || $file->hasMoved()) continue;
            if ($file->getSize() > 10 * 1024 * 1024) continue;

            $ext  = strtolower($file->getClientExtension());
            $name = $leadId . '_stc_' . time() . '_' . $uploaded . '.' . $ext;
            $res  = $s3->upload($file->getTempName(), $name, "document/{$leadId}");

            if (!empty($res['status'])) {
                $db->table('tbl_leads_files')->insert([
                    'lead_id'      => $leadId,
                    'doc_type'     => 19,
                    'invoice_type' => $stcType,
                    'filename'     => $file->getClientName(),
                    'fileurl'      => $res['url'],
                    'filekey'      => $res['key'] ?? '',
                    'uploaded_by'  => (int)user_id(),
                    'created_at'   => date('Y-m-d H:i:s'),
                ]);
                $uploaded++;
            }
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $uploaded . ' file(s) uploaded.']);
    }

    /**
     * POST /stc/delete-file
     */
    public function deleteFile()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        $db = db_connect();
        $f  = $db->table('tbl_leads_files')->where('id', $id)->get()->getRowArray();
        if ($f && !empty($f['filekey'])) {
            try { service('s3')->delete($f['filekey']); } catch (\Throwable $e) {}
        }
        $db->table('tbl_leads_files')->where('id', $id)->delete();
        return $this->jsonResponse(['error' => 'No', 'message' => 'File deleted.']);
    }

    /**
     * GET /stc/export
     */
    public function export()
    {
        $stcType = $this->request->getGet('stc_type') ?? 'panel';
        $db = db_connect();

        $builder = $db->table('tbl_lead_stc_detail stc')
            ->select("stc.*, l.id as lms_id, l.first_name, l.last_name, l.phone_no, l.mobile_no,
                      l.address, l.suburb, l.state, l.postcode,
                      s.name as supplier_name,
                      sl.sale_date, sl.install_date,
                      IFNULL(pv_kw.total_kw, 0) as ttl_system_size,
                      IFNULL(bty_kw.total_kw, 0) as ttl_battery_size,
                      u.alias_name as added_by_name")
            ->join('leads l', 'l.id = stc.lead_id', 'left')
            ->join('tbl_suppliers s', 's.id = stc.submitted_to', 'left')
            ->join('tbl_sale_lead sl', 'sl.lead_id = stc.lead_id', 'left')
            ->join('(SELECT lead_id, ROUND(SUM(system_size),2) as total_kw FROM tbl_lead_product_detail WHERE pid = 1 GROUP BY lead_id) pv_kw', 'pv_kw.lead_id = stc.lead_id', 'left')
            ->join('(SELECT lead_id, ROUND(SUM(system_size),2) as total_kw FROM tbl_lead_product_detail WHERE pid = 2 GROUP BY lead_id) bty_kw', 'bty_kw.lead_id = stc.lead_id', 'left')
            ->join('users_list u', 'u.id = stc.added_by', 'left')
            ->where('stc.stc_type', $stcType);

        $this->applyFilters($builder, $stcType);

        $rows = $builder->orderBy('stc.submitted_date', 'DESC')->get()->getResultArray();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(ucfirst($stcType) . ' STCs');

        $headers = ['#','LMS ID','Customer','Phone','Address','Suburb','State','kW','Submitted To',
                     'No. STCs','Submitted Date','Receipt ID','Received Date',
                     'Expected Price','Total Received','Balance',
                     'PVD Number','Bulk Upload ID','Audit Fee Paid','STC Sold',
                     'Sale Date','Install Date','Added By'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $col++;
        }
        $sheet->freezePane('A2');

        $rowNum = 2;
        foreach ($rows as $idx => $r) {
            $kw = $stcType === 'panel' ? (float)($r['ttl_system_size'] ?? 0) : (float)($r['ttl_battery_size'] ?? 0);
            $expected = (float)($r['expected_price'] ?? 0);
            $received = (float)($r['total_amount'] ?? 0);

            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $r['lead_id']);
            $sheet->setCellValue('C' . $rowNum, trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')));
            $sheet->setCellValue('D' . $rowNum, $r['phone_no'] ?? '');
            $sheet->setCellValue('E' . $rowNum, $r['address'] ?? '');
            $sheet->setCellValue('F' . $rowNum, $r['suburb'] ?? '');
            $sheet->setCellValue('G' . $rowNum, $r['state'] ?? '');
            $sheet->setCellValue('H' . $rowNum, $kw);
            $sheet->setCellValue('I' . $rowNum, $r['supplier_name'] ?? '');
            $sheet->setCellValue('J' . $rowNum, (int)($r['no_of_stc'] ?? 0));
            $sheet->setCellValue('K' . $rowNum, $r['submitted_date'] ?? '');
            $sheet->setCellValue('L' . $rowNum, $r['receipt_id'] ?? '');
            $sheet->setCellValue('M' . $rowNum, $r['received_date'] ?? '');
            $sheet->setCellValue('N' . $rowNum, $expected);
            $sheet->setCellValue('O' . $rowNum, $received);
            $sheet->setCellValue('P' . $rowNum, $expected - $received);
            $sheet->setCellValue('Q' . $rowNum, $r['pvd_number'] ?? '');
            $sheet->setCellValue('R' . $rowNum, $r['bulk_upload_id'] ?? '');
            $sheet->setCellValue('S' . $rowNum, $r['audit_fee_paid_date'] ?? '');
            $sheet->setCellValue('T' . $rowNum, $r['stc_sold_date'] ?? '');
            $sheet->setCellValue('U' . $rowNum, $r['sale_date'] ?? '');
            $sheet->setCellValue('V' . $rowNum, $r['install_date'] ?? '');
            $sheet->setCellValue('W' . $rowNum, $r['added_by_name'] ?? '');
            $rowNum++;
        }

        foreach (range('A', 'W') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);

        $writer  = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $tmpPath = WRITEPATH . 'tmp/stc_' . $stcType . '_' . date('Ymd') . '.xlsx';
        $writer->save($tmpPath);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($tmpPath) . '"')
            ->setBody(file_get_contents($tmpPath));
    }

    /**
     * Apply common filters to builder
     */
    protected function applyFilters($builder, string $stcType): void
    {
        $r = $this->request;

        // Supplier
        $suppliers = trim($r->getVar('filter_suppliers') ?? '');
        if ($suppliers) {
            $builder->whereIn('stc.submitted_to', array_map('intval', explode(',', $suppliers)));
        }

        // State
        $states = trim($r->getVar('filter_states') ?? '');
        if ($states) {
            $builder->join('leads lf', 'lf.id = stc.lead_id', 'left', false);
            $builder->whereIn('lf.state', array_map('trim', explode(',', $states)));
        }

        // Date ranges
        $dateFields = [
            'sale_date'     => 'sl.sale_date',
            'install_date'  => 'sl.install_date',
            'submitted_date'=> 'stc.submitted_date',
            'received_date' => 'stc.received_date',
        ];
        foreach ($dateFields as $key => $col) {
            $from = $r->getVar("filter_{$key}_from");
            $to   = $r->getVar("filter_{$key}_to");
            if ($from) $builder->where("{$col} >=", $from);
            if ($to)   $builder->where("{$col} <=", $to);
        }

        // Partially received
        $partial = $r->getVar('filter_partial');
        if ($partial === '1') {
            $builder->where('stc.expected_price !=', 0)
                    ->where('stc.expected_price != stc.total_amount', null, false);
        }
    }
}
