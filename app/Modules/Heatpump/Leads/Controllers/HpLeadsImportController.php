<?php

namespace Modules\Heatpump\Leads\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use PhpOffice\PhpSpreadsheet\IOFactory;

class HpLeadsImportController extends HpBaseController
{
    /**
     * Import page.
     */
    public function index()
    {
        return view('Modules\Heatpump\Leads\Views\import', $this->data);
    }

    /**
     * Upload & parse Excel file — return preview data.
     */
    public function upload()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $file = $this->request->getFile('file');
        if (! $file || ! $file->isValid()) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invalid file'], 422);
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'])) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Only .xlsx, .xls, .csv files allowed'], 422);
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $sheet = $spreadsheet->getActiveSheet();
            $rows  = $sheet->toArray(null, true, true, false);
        } catch (\Exception $e) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Failed to parse file: ' . $e->getMessage()], 400);
        }

        if (count($rows) < 2) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'File must have at least a header row and one data row'], 422);
        }

        $headers = array_map('trim', $rows[0]);
        $preview = array_slice($rows, 1, 10); // First 10 data rows

        // Store full data in session for commit
        $allData = array_slice($rows, 1);
        session()->set('hp_import_headers', $headers);
        session()->set('hp_import_data', $allData);

        $dbFields = [
            'first_name', 'last_name', 'phone_no', 'mobile_no', 'email',
            'address', 'suburb', 'state', 'postcode',
            'interaction_type', 'interaction_date',
        ];

        return $this->jsonResponse([
            'error'    => 'No',
            'headers'  => $headers,
            'preview'  => $preview,
            'dbFields' => $dbFields,
            'total'    => count($allData),
        ]);
    }

    /**
     * Commit imported data to database.
     */
    public function commit()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $headers  = session('hp_import_headers');
        $allData  = session('hp_import_data');
        $mapping  = $this->request->getPost('mapping') ?? [];

        if (empty($headers) || empty($allData)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'No data to import. Please upload again.'], 400);
        }

        if (empty($mapping)) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Please map at least one column'], 422);
        }

        $ctx       = $this->ctx();
        $inserted  = 0;
        $skipped   = 0;

        foreach ($allData as $row) {
            $data = [
                'feedback'    => 'Open',
                'create_date' => date('Y-m-d H:i:s'),
                'created_by'  => $ctx['user_id'],
                'vendor_id'   => $ctx['vendor_id'] ?? null,
                'rep_id'      => $ctx['user_id'],
            ];

            foreach ($mapping as $colIdx => $dbField) {
                if ($dbField === '' || $dbField === 'skip') continue;
                $val = trim((string) ($row[(int) $colIdx] ?? ''));
                $data[$dbField] = $val !== '' ? $val : null;
            }

            // Skip rows without first_name or phone
            if (empty($data['first_name']) && empty($data['phone_no'])) {
                $skipped++;
                continue;
            }

            $this->hpDb->table('leads')->insert($data);
            $inserted++;
        }

        // Clear session
        session()->remove(['hp_import_headers', 'hp_import_data']);

        return $this->jsonResponse([
            'error'    => 'No',
            'message'  => "{$inserted} leads imported, {$skipped} skipped.",
            'inserted' => $inserted,
            'skipped'  => $skipped,
        ]);
    }

    /**
     * Export all HP leads to Excel.
     */
    public function export()
    {
        $ctx = $this->ctx();

        $builder = $this->hpDb->table('leads l')
            ->select('l.id, l.ref_no, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email,
                      l.address, l.suburb, l.state, l.postcode,
                      l.feedback, l.create_date, l.sale_date,
                      cs.case_status AS case_status_name,
                      ls.source AS lead_source_name')
            ->join('tbl_case_status cs', 'cs.id = l.case_status', 'left')
            ->join('tbl_lead_source ls', 'ls.id = l.lead_source', 'left')
            ->orderBy('l.id', 'DESC');

        // Visibility filtering
        (new \Modules\Heatpump\Leads\Services\HpLeadVisibilityService())->apply($builder, $ctx);

        $rows = $builder->get()->getResultArray();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            'ID', 'Ref', 'First Name', 'Last Name', 'Phone', 'Mobile', 'Email',
            'Address', 'Suburb', 'State', 'Postcode', 'Feedback', 'Case Status',
            'Lead Source', 'Created', 'Sale Date',
        ], null, 'A1');

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['id'], $r['ref_no'], $r['first_name'], $r['last_name'],
                $r['phone_no'], $r['mobile_no'], $r['email'],
                $r['address'], $r['suburb'], $r['state'], $r['postcode'],
                $r['feedback'], $r['case_status_name'], $r['lead_source_name'],
                $r['create_date'], $r['sale_date'],
            ], null, "A{$row}");
            $row++;
        }

        $fileName = 'HP_Leads_' . date('Ymd') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }
}
