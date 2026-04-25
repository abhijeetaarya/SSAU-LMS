<?php

namespace Modules\Heatpump\RebateLeads\Controllers;

use Modules\Heatpump\Core\Controllers\HpBaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Hermawan\DataTables\DataTable;

class HpRebateLeadsController extends HpBaseController
{
    /**
     * Rebate leads list page.
     */
    public function index()
    {
        $this->data['solarvicStatuses'] = $this->hpDb->table('tbl_solarvic_status')
            ->where('status', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        $this->data['rebateTypes'] = $this->hpDb->table('tbl_solar_rebate')
            ->where('status', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('Modules\Heatpump\RebateLeads\Views\index', $this->data);
    }

    /**
     * DataTable AJAX — rebate-eligible leads.
     */
    public function datatable()
    {
        $builder = $this->hpDb->table('leads l')
            ->select("l.id, l.ref_no,
                CONCAT_WS(' ', l.first_name, l.last_name) AS customer_name,
                l.phone_no, l.suburb, l.state,
                l.rebate_applied, l.rebate_expiry_date, l.solar_vic_id, l.date_uploaded,
                sv.name AS solarvic_status_name,
                sr.name AS rebate_type_name,
                l.sale_date", false)
            ->join('tbl_solarvic_status sv', 'sv.id = l.solarvic_status', 'left')
            ->join('tbl_solar_rebate sr', 'sr.id = l.lead_source', 'left')
            ->where(['l.feedback' => 'Close', 'l.output' => 1, 'l.reason' => 15])
            ->where('l.rebate_applied', 'Yes');

        // Filters
        $svStatus = $this->request->getPost('solarvic_status');
        if (! empty($svStatus)) {
            $builder->where('l.solarvic_status', (int) $svStatus);
        }

        $expiryFilter = $this->request->getPost('expiry_filter');
        if ($expiryFilter === 'expired') {
            $builder->where('l.rebate_expiry_date <', date('Y-m-d'));
        } elseif ($expiryFilter === 'this_month') {
            $builder->where('l.rebate_expiry_date >=', date('Y-m-01'));
            $builder->where('l.rebate_expiry_date <=', date('Y-m-t'));
        } elseif ($expiryFilter === 'next_30') {
            $builder->where('l.rebate_expiry_date >=', date('Y-m-d'));
            $builder->where('l.rebate_expiry_date <=', date('Y-m-d', strtotime('+30 days')));
        }

        $builder->orderBy('l.rebate_expiry_date', 'ASC');

        return DataTable::of($builder)
            ->format('sale_date', fn($v) => $v ? date_display($v) : '')
            ->format('date_uploaded', fn($v) => $v ? date_display($v) : '')
            ->edit('rebate_expiry_date', function ($row) {
                $date = $row->rebate_expiry_date ?? '';
                if (! $date) return '-';
                $isExpired = $date < date('Y-m-d');
                $class = $isExpired ? 'text-danger fw-bold' : '';
                return '<span class="' . $class . '">' . date_display($date) . ($isExpired ? ' <i class="fas fa-exclamation-circle"></i>' : '') . '</span>';
            })
            ->add('actions', function ($row) {
                return [
                    ['key' => 'update_status', 'label' => 'Update Status', 'icon' => 'icon-base fas fa-edit'],
                    ['key' => 'open_salesform', 'label' => 'Sales Form', 'icon' => 'icon-base fas fa-file-alt'],
                ];
            })
            ->add('_id', fn($row) => (int) ($row->id ?? 0))
            ->toJson(true);
    }

    /**
     * AJAX: Update rebate/solarvic status fields.
     */
    public function updateStatus()
    {
        if ($bad = $this->isAjaxCall()) return $bad;

        if (! auth()->user()->can('heatpump.leads.edit')) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Permission denied'], 403);
        }

        $leadId = (int) $this->request->getPost('lead_id');
        $data   = [];

        $fields = ['solarvic_status', 'rebate_expiry_date', 'solar_vic_id', 'date_uploaded', 'rebate_applied'];
        foreach ($fields as $f) {
            $val = $this->request->getPost($f);
            if ($val !== null) {
                $data[$f] = $val === '' ? null : $val;
            }
        }

        if (! empty($data)) {
            $this->hpDb->table('leads')->where('id', $leadId)->update($data);
        }

        return $this->jsonResponse(['error' => 'No', 'message' => 'Updated.']);
    }

    /**
     * Export rebate leads to Excel.
     */
    public function export()
    {
        $rows = $this->hpDb->table('leads l')
            ->select("l.id, l.ref_no, l.first_name, l.last_name, l.phone_no,
                      l.suburb, l.state, l.rebate_applied, l.rebate_expiry_date,
                      l.solar_vic_id, l.date_uploaded, l.sale_date,
                      sv.name AS solarvic_status_name", false)
            ->join('tbl_solarvic_status sv', 'sv.id = l.solarvic_status', 'left')
            ->where(['l.feedback' => 'Close', 'l.output' => 1, 'l.reason' => 15, 'l.rebate_applied' => 'Yes'])
            ->orderBy('l.rebate_expiry_date', 'ASC')
            ->get()->getResultArray();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['ID', 'Ref', 'Name', 'Phone', 'Suburb', 'State', 'SolarVIC ID', 'Status', 'Expiry', 'Uploaded', 'Sale Date'], null, 'A1');

        $row = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['id'], $r['ref_no'], ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''),
                $r['phone_no'], $r['suburb'], $r['state'], $r['solar_vic_id'],
                $r['solarvic_status_name'], $r['rebate_expiry_date'], $r['date_uploaded'], $r['sale_date'],
            ], null, "A{$row}");
            $row++;
        }

        $fileName = 'HP_Rebate_Leads_' . date('Ymd') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }
}
