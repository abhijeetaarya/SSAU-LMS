<?php

namespace Modules\Heatpump\Report\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Modules\Heatpump\Report\Models\HpReportModel;

class HpReportController extends HpBaseController
{
    protected HpReportModel $reportModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->reportModel = new HpReportModel();
    }

    /**
     * Reports landing — redirect to sales rep report.
     */
    public function index()
    {
        return redirect()->to(base_url('hp/report/sales-rep'));
    }

    // ─── Sales Rep Report ───────────────────────────────────────────

    public function salesRep()
    {
        return view('Modules\Heatpump\Report\Views\sales_rep', $this->data);
    }

    public function salesRepData()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $filters = [
            'date_from' => $this->request->getPost('date_from'),
            'date_to'   => $this->request->getPost('date_to'),
        ];

        $rows      = $this->reportModel->salesRepReport($filters);
        $userIds   = array_column($rows, 'sales_rep_id');
        $userNames = $this->reportModel->resolveUserNames($userIds);

        foreach ($rows as &$r) {
            $r['sales_rep_name'] = $userNames[(int) $r['sales_rep_id']] ?? 'Unknown';
        }

        return $this->jsonResponse(['error' => 'No', 'data' => $rows]);
    }

    // ─── Vendor Report ──────────────────────────────────────────────

    public function vendor()
    {
        return view('Modules\Heatpump\Report\Views\vendor', $this->data);
    }

    public function vendorData()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $filters = [
            'date_from' => $this->request->getPost('date_from'),
            'date_to'   => $this->request->getPost('date_to'),
            'state'      => $this->request->getPost('state'),
        ];

        $rows        = $this->reportModel->vendorReport($filters);
        $vendorIds   = array_column($rows, 'vendor_id');
        $vendorNames = $this->reportModel->resolveVendorNames($vendorIds);

        foreach ($rows as &$r) {
            $r['vendor_name'] = $vendorNames[(int) $r['vendor_id']] ?? 'Unknown';
        }

        return $this->jsonResponse(['error' => 'No', 'data' => $rows]);
    }

    // ─── Lead Assigned Report ───────────────────────────────────────

    public function leadAssigned()
    {
        return view('Modules\Heatpump\Report\Views\lead_assigned', $this->data);
    }

    public function leadAssignedData()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $filters = [
            'date_from' => $this->request->getPost('date_from'),
            'date_to'   => $this->request->getPost('date_to'),
        ];

        $rows      = $this->reportModel->leadAssignedReport($filters);
        $userIds   = array_unique(array_column($rows, 'sales_rep_id'));
        $userNames = $this->reportModel->resolveUserNames($userIds);

        // Group by sales rep
        $grouped = [];
        foreach ($rows as $r) {
            $repId = (int) $r['sales_rep_id'];
            if (! isset($grouped[$repId])) {
                $grouped[$repId] = [
                    'sales_rep_name' => $userNames[$repId] ?? 'Unknown',
                    'total'          => 0,
                    'open'           => 0,
                    'closed'         => 0,
                    'by_status'      => [],
                ];
            }
            $cnt = (int) $r['cnt'];
            $grouped[$repId]['total'] += $cnt;
            if ($r['feedback'] === 'Open') {
                $grouped[$repId]['open'] += $cnt;
            } else {
                $grouped[$repId]['closed'] += $cnt;
            }
            $statusName = $r['case_status_name'] ?? 'Unknown';
            $grouped[$repId]['by_status'][$statusName] = ($grouped[$repId]['by_status'][$statusName] ?? 0) + $cnt;
        }

        return $this->jsonResponse(['error' => 'No', 'data' => array_values($grouped)]);
    }

    // ─── Invoice Report ─────────────────────────────────────────────

    public function invoices()
    {
        return view('Modules\Heatpump\Report\Views\invoices', $this->data);
    }

    public function invoicesData()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        $filters = [
            'date_from' => $this->request->getPost('date_from'),
            'date_to'   => $this->request->getPost('date_to'),
        ];

        $rows = $this->reportModel->invoiceReport($filters);

        return $this->jsonResponse(['error' => 'No', 'data' => $rows]);
    }

    // ─── Export ──────────────────────────────────────────────────────

    public function export(string $type)
    {
        $filters = [
            'date_from' => $this->request->getGet('date_from'),
            'date_to'   => $this->request->getGet('date_to'),
            'state'     => $this->request->getGet('state'),
        ];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        switch ($type) {
            case 'sales-rep':
                $rows      = $this->reportModel->salesRepReport($filters);
                $userNames = $this->reportModel->resolveUserNames(array_column($rows, 'sales_rep_id'));
                $sheet->fromArray(['Sales Rep', 'Total Leads', 'Total Sales', 'Open', 'Revenue'], null, 'A1');
                $row = 2;
                foreach ($rows as $r) {
                    $sheet->fromArray([
                        $userNames[(int) $r['sales_rep_id']] ?? '', $r['total_leads'], $r['total_sales'], $r['total_open'], $r['total_revenue'],
                    ], null, "A{$row}");
                    $row++;
                }
                $fileName = 'HP_SalesRep_Report';
                break;

            case 'vendor':
                $rows        = $this->reportModel->vendorReport($filters);
                $vendorNames = $this->reportModel->resolveVendorNames(array_column($rows, 'vendor_id'));
                $sheet->fromArray(['Vendor', 'Total Leads', 'Sales', 'Open', 'Closed (No Sale)'], null, 'A1');
                $row = 2;
                foreach ($rows as $r) {
                    $sheet->fromArray([
                        $vendorNames[(int) $r['vendor_id']] ?? '', $r['total_leads'], $r['total_sales'], $r['total_open'], $r['total_closed_nosale'],
                    ], null, "A{$row}");
                    $row++;
                }
                $fileName = 'HP_Vendor_Report';
                break;

            case 'invoices':
                $rows = $this->reportModel->invoiceReport($filters);
                $sheet->fromArray(['Type', 'Status', 'Count', 'Total Amount', 'Total Paid'], null, 'A1');
                $row = 2;
                foreach ($rows as $r) {
                    $sheet->fromArray([$r['invoice_type'], $r['status'], $r['cnt'], $r['total_amount'], $r['total_paid']], null, "A{$row}");
                    $row++;
                }
                $fileName = 'HP_Invoice_Report';
                break;

            default:
                return redirect()->back()->with('error', 'Unknown report type');
        }

        $fileName .= '_' . date('Ymd') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
