<?php

namespace Modules\Invoice\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class InvoiceController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * GET /invoice/
     */
    public function dashboard()
    {
        $db = db_connect();
        $this->data['title']      = 'Invoice Management';
        $this->data['suppliers']  = $db->table('tbl_suppliers')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();
        $this->data['installers'] = $db->table('tbl_installer')->select('id, alias_name')->where('status', 1)->orderBy('alias_name')->get()->getResultArray();
        $this->data['extras']     = $db->table('tbl_invoice_extras')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray();
        $this->data['methods']    = $db->table('tbl_payment_method')->select('id, payment_method')->where('status', 1)->orderBy('display_order')->get()->getResultArray();

        return view('\Modules\Invoice\Views\dashboard', $this->data);
    }

    /**
     * POST /invoice/datatable
     */
    public function datatable()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $db     = db_connect();
        $type   = $this->request->getPost('invoice_for') ?? 'supplier';
        $search = $this->request->getPost('search')['value'] ?? '';
        $start  = (int)($this->request->getPost('start') ?? 0);
        $length = (int)($this->request->getPost('length') ?? 25);
        $draw   = (int)($this->request->getPost('draw') ?? 1);

        $builder = $db->table('tbl_lead_payment_detail p')
            ->select("p.*, l.first_name, l.last_name, l.ref_no, l.address, l.suburb, l.state, l.postcode,
                      s.name as supplier_name, i.alias_name as installer_name, e.name as extras_name,
                      u.alias_name as created_by_name")
            ->join('leads l', 'l.id = p.lead_id', 'left')
            ->join('tbl_suppliers s', 's.id = p.supplier_id', 'left')
            ->join('tbl_installer i', 'i.id = p.installer_id', 'left')
            ->join('tbl_invoice_extras e', 'e.id = p.extras_id', 'left')
            ->join('users_list u', 'u.id = p.created_by', 'left')
            ->where('p.invoice_for', $type);

        if ($search) {
            $builder->groupStart()
                ->like('p.invoice_no', $search)
                ->orLike('l.first_name', $search)
                ->orLike('l.last_name', $search)
                ->orLike('l.ref_no', $search)
            ->groupEnd();
        }

        // Filters
        $fVendors  = trim($this->request->getPost('filter_vendors') ?? '');
        $fStatuses = trim($this->request->getPost('filter_statuses') ?? '');
        $fVerified = $this->request->getPost('filter_verified');
        $fDateFrom = $this->request->getPost('filter_date_from');
        $fDateTo   = $this->request->getPost('filter_date_to');

        if ($fVendors) {
            $vendorCol = match($type) { 'installer' => 'p.installer_id', 'extras' => 'p.extras_id', default => 'p.supplier_id' };
            $vendorIds = array_map('intval', explode(',', $fVendors));
            $builder->whereIn($vendorCol, $vendorIds);
        }
        if ($fStatuses) {
            $statusArr = array_map('trim', explode(',', $fStatuses));
            $builder->whereIn('p.status', $statusArr);
        }
        if ($fVerified !== null && $fVerified !== '') $builder->where('p.is_verified', (int)$fVerified);
        $fDateType = $this->request->getPost('filter_date_type') ?? 'invoice_date';
        $dateCol = match($fDateType) { 'due_date' => 'p.due_date', 'paid_date' => 'ip_max.last_paid_date', default => 'p.invoice_date' };
        if ($fDateType === 'paid_date') {
            $builder->join('(SELECT invoice_id, MAX(paid_date) as last_paid_date FROM tbl_invoice_payments GROUP BY invoice_id) ip_max', 'ip_max.invoice_id = p.id', 'left');
        }
        if ($fDateFrom) $builder->where("{$dateCol} >=", $fDateFrom);
        if ($fDateTo)   $builder->where("{$dateCol} <=", $fDateTo);

        $total = (clone $builder)->countAllResults(false);
        $rows  = $builder->orderBy('p.id', 'DESC')->limit($length, $start)->get()->getResultArray();

        $data = [];
        foreach ($rows as $r) {
            $vendorName = $r['supplier_name'] ?? $r['installer_name'] ?? $r['extras_name'] ?? '-';
            $custName   = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $address    = implode(', ', array_filter([$r['address'] ?? '', $r['suburb'] ?? '', $r['state'] ?? '', $r['postcode'] ?? '']));

            // Paid by data — last payment info
            $paidInfo = $db->table('tbl_invoice_payments ip')
                ->select('ip.paid_amount, ip.paid_date, ip.paid_method, u.alias_name as paid_by_name')
                ->join('users_list u', 'u.id = ip.added_by', 'left')
                ->where('ip.invoice_id', (int)$r['id'])
                ->orderBy('ip.id', 'DESC')
                ->get()->getResultArray();

            $paidByHtml = '';
            foreach ($paidInfo as $pi) {
                $paidByHtml .= esc($pi['paid_by_name'] ?? '') . '<br><small>' . (!empty($pi['paid_date']) ? date('d M Y', strtotime($pi['paid_date'])) : '') . '</small><br>';
            }

            // Customer icons: copy address, CES uploaded indicator
            $hasFiles = (int)($db->table('tbl_invoice_files')->where('invoice_id', (int)$r['id'])->countAllResults() ?? 0);

            $data[] = [
                'id'           => (int)$r['id'],
                'lead_id'      => (int)$r['lead_id'],
                'ref_no'       => $r['ref_no'] ?? '',
                'customer'     => $custName,
                'address'      => $address,
                'vendor'       => $vendorName,
                'invoice_no'   => $r['invoice_no'] ?? '',
                'invoice_amt'  => (float)($r['invoice_amt'] ?? 0),
                'gst_amt'      => (float)($r['gst_amt'] ?? 0),
                'total_amount' => (float)($r['total_amount'] ?? 0),
                'paid_amount'  => (float)($r['paid_amount'] ?? 0),
                'balance'      => (float)($r['balance_amount'] ?? 0),
                'invoice_date' => $r['invoice_date'] ?? '',
                'due_date'     => $r['due_date'] ?? '',
                'status'       => $r['status'] ?? 'New',
                'is_verified'  => (int)($r['is_verified'] ?? 0),
                'has_files'    => $hasFiles > 0,
                'created_by'   => $r['created_by_name'] ?? '',
                'created_at'   => $r['created_at'] ?? '',
                'paid_by_html' => $paidByHtml,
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
     * POST /invoice/summary
     */
    public function summary()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $type = $this->request->getPost('invoice_for') ?? 'supplier';

        $row = db_connect()->table('tbl_lead_payment_detail')
            ->select("COUNT(*) as cnt, IFNULL(SUM(total_amount),0) as total, IFNULL(SUM(paid_amount),0) as paid, IFNULL(SUM(balance_amount),0) as balance")
            ->where('invoice_for', $type)
            ->get()->getRowArray();

        return $this->jsonResponse(['error' => 'No', 'summary' => $row]);
    }

    /**
     * POST /invoice/form — returns offcanvas form HTML
     */
    public function form()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $id   = (int)$this->request->getPost('id');
        $type = $this->request->getPost('invoice_for') ?? 'supplier';
        $row  = [];

        if ($id) {
            $row = db_connect()->table('tbl_lead_payment_detail')->where('id', $id)->get()->getRowArray() ?? [];
        }

        $db = db_connect();
        return $this->response->setBody(view('\Modules\Invoice\Views\partial\invoice_form', [
            'row'        => $row,
            'type'       => $type,
            'suppliers'  => $db->table('tbl_suppliers')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray(),
            'installers' => $db->table('tbl_installer')->select('id, alias_name')->where('status', 1)->orderBy('alias_name')->get()->getResultArray(),
            'extras'     => $db->table('tbl_invoice_extras')->select('id, name')->where('status', 1)->orderBy('name')->get()->getResultArray(),
        ]))->setHeader('Content-Type', 'text/html');
    }

    /**
     * GET /invoice/search-lead?q=...
     */
    public function searchLead()
    {
        $q = trim($this->request->getGet('q') ?? '');
        if (strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $rows = db_connect()->table('leads l')
            ->select("l.id, l.ref_no, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.email, l.suburb, l.state")
            ->groupStart()
                ->like('l.id', $q)
                ->orLike('l.ref_no', $q)
                ->orLike('l.first_name', $q)
                ->orLike('l.last_name', $q)
                ->orLike('l.phone_no', $q)
                ->orLike('l.mobile_no', $q)
                ->orLike('l.email', $q)
            ->groupEnd()
            ->orderBy('l.id', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        return $this->response->setJSON($rows);
    }

    /**
     * POST /invoice/save
     */
    public function save()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $id   = (int)$this->request->getPost('id');
        $type = $this->request->getPost('invoice_for') ?? 'supplier';

        // Validation rules
        $rules = [
            'lead_id'      => 'required|integer|greater_than[0]',
            'invoice_no'   => 'required|max_length[50]',
            'invoice_amt'  => 'required|numeric|greater_than[0]',
            'gst_applied'  => 'required|in_list[Yes,No]',
            'invoice_date' => 'required|valid_date[Y-m-d]',
            'due_date'     => 'required|valid_date[Y-m-d]',
        ];

        // Vendor field required based on type
        $vendorRules = match($type) {
            'supplier'  => ['supplier_id'  => 'required|integer|greater_than[0]'],
            'installer' => ['installer_id' => 'required|integer|greater_than[0]'],
            'extras'    => ['extras_id'    => 'required|integer|greater_than[0]'],
            default     => [],
        };
        $rules = array_merge($rules, $vendorRules);

        $messages = [
            'lead_id'      => ['required' => 'Please select a lead.', 'greater_than' => 'Please select a lead.'],
            'invoice_no'   => ['required' => 'Invoice number is required.'],
            'invoice_amt'  => ['required' => 'Invoice amount is required.', 'greater_than' => 'Amount must be greater than 0.'],
            'gst_applied'  => ['required' => 'Please select GST applied.'],
            'invoice_date' => ['required' => 'Invoice date is required.', 'valid_date' => 'Invalid invoice date.'],
            'due_date'     => ['required' => 'Due date is required.', 'valid_date' => 'Invalid due date.'],
            'supplier_id'  => ['required' => 'Please select a supplier.', 'greater_than' => 'Please select a supplier.'],
            'installer_id' => ['required' => 'Please select an installer.', 'greater_than' => 'Please select an installer.'],
            'extras_id'    => ['required' => 'Please select an extras type.', 'greater_than' => 'Please select an extras type.'],
        ];

        if (!$this->validate($rules, $messages)) {
            return $this->jsonResponse([
                'error'   => 'Yes',
                'message' => 'Please fix the errors below.',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        // Validate lead exists
        $leadId = (int)$this->request->getPost('lead_id');
        $leadExists = db_connect()->table('leads')->where('id', $leadId)->countAllResults();
        if (!$leadExists) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Lead #' . $leadId . ' does not exist.']);
        }

        $invAmt = (float)$this->request->getPost('invoice_amt');
        $gstApp = $this->request->getPost('gst_applied') ?? 'No';
        $gstAmt = $gstApp === 'Yes' ? round($invAmt / 11, 2) : 0;
        $total  = $invAmt;

        $data = [
            'lead_id'      => $leadId,
            'invoice_for'  => $type,
            'invoice_no'   => trim($this->request->getPost('invoice_no') ?? ''),
            'invoice_amt'  => $invAmt,
            'gst_applied'  => $gstApp,
            'gst_amt'      => $gstAmt,
            'total_amount' => $total,
            'invoice_date' => $this->request->getPost('invoice_date') ?: null,
            'due_date'     => $this->request->getPost('due_date') ?: null,
            'invoice_type' => $type,
            'comment'      => trim($this->request->getPost('comment') ?? ''),
            'supplier_id'  => $type === 'supplier' ? ((int)$this->request->getPost('supplier_id') ?: null) : null,
            'installer_id' => $type === 'installer' ? ((int)$this->request->getPost('installer_id') ?: null) : null,
            'extras_id'    => $type === 'extras' ? ((int)$this->request->getPost('extras_id') ?: null) : null,
        ];

        $db = db_connect();

        if ($id) {
            // Update — recalc balance
            $existingPaid = (float)($db->table('tbl_lead_payment_detail')->select('paid_amount')->where('id', $id)->get()->getRow()->paid_amount ?? 0);
            $data['balance_amount'] = $total - $existingPaid;
            $data['status'] = $existingPaid >= $total ? 'Paid' : ($existingPaid > 0 ? 'Partial Paid' : 'New');
            $db->table('tbl_lead_payment_detail')->where('id', $id)->update($data);
            $msg = 'Invoice updated.';
        } else {
            $data['balance_amount'] = $total;
            $data['paid_amount']    = 0;
            $data['status']         = 'New';
            $data['is_verified']    = 0;
            $data['created_by']     = (int)user_id();
            $data['created_at']     = date('Y-m-d H:i:s');
            $db->table('tbl_lead_payment_detail')->insert($data);
            $id  = $db->insertID();
            $msg = 'Invoice created.';
        }

        // Handle file upload if provided
        $file = $this->request->getFile('invoice_file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            if ($file->getSize() <= 10 * 1024 * 1024) {
                $ext  = strtolower($file->getClientExtension());
                $name = $id . '_' . time() . '.' . $ext;
                $s3   = service('s3');
                $res  = $s3->upload($file->getTempName(), $name, "invoices/docs/{$id}");
                if (!empty($res['status'])) {
                    $db->table('tbl_invoice_files')->insert([
                        'invoice_id'  => $id,
                        'filename'    => $file->getClientName(),
                        'fileurl'     => $res['url'],
                        'filekey'     => $res['key'],
                        'uploaded_by' => (int)user_id(),
                        'created_at'  => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        return $this->jsonResponse(['error' => 'No', 'message' => $msg, 'id' => $id]);
    }

    /**
     * POST /invoice/delete
     */
    public function deleteInvoice()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        $db = db_connect();
        $db->table('tbl_invoice_payments')->where('invoice_id', $id)->delete();
        $db->table('tbl_invoice_files')->where('invoice_id', $id)->delete();
        $db->table('tbl_lead_payment_detail')->where('id', $id)->delete();
        return $this->jsonResponse(['error' => 'No', 'message' => 'Invoice deleted.']);
    }

    /**
     * POST /invoice/check-duplicate
     */
    public function checkDuplicate()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $invoiceNo = trim($this->request->getPost('invoice_no') ?? '');
        $type      = $this->request->getPost('invoice_for') ?? 'supplier';
        $excludeId = (int)($this->request->getPost('exclude_id') ?? 0);

        $builder = db_connect()->table('tbl_lead_payment_detail')
            ->where('invoice_no', $invoiceNo)
            ->where('invoice_for', $type);
        if ($excludeId) $builder->where('id !=', $excludeId);

        $exists = $builder->countAllResults() > 0;
        return $this->jsonResponse(['error' => 'No', 'duplicate' => $exists]);
    }

    /**
     * POST /invoice/verify
     */
    public function verify()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id    = (int)$this->request->getPost('id');
        $value = (int)$this->request->getPost('verified');
        db_connect()->table('tbl_lead_payment_detail')->where('id', $id)->update(['is_verified' => $value]);
        return $this->jsonResponse(['error' => 'No', 'message' => $value ? 'Marked verified.' : 'Marked unverified.']);
    }

    /**
     * POST /invoice/payment-form
     */
    public function paymentForm()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        $db = db_connect();

        $invoice  = $db->table('tbl_lead_payment_detail')->where('id', $id)->get()->getRowArray();
        $payments = $db->table('tbl_invoice_payments ip')
            ->select('ip.*, u.alias_name as added_by_name')
            ->join('users_list u', 'u.id = ip.added_by', 'left')
            ->where('ip.invoice_id', $id)
            ->orderBy('ip.id', 'DESC')
            ->get()->getResultArray();
        $methods = $db->table('tbl_payment_method')->where('status', 1)->orderBy('display_order')->get()->getResultArray();

        // Lead info for customer detail card
        $leadInfo = null;
        if (!empty($invoice['lead_id'])) {
            $leadInfo = $db->table('leads l')
                ->select("l.id, l.first_name, l.last_name, l.phone_no, l.mobile_no, l.address, l.suburb, l.state, l.postcode, l.sales_rep_id,
                          sr.alias_name as sales_rep,
                          sl.sale_date, sl.install_date, sl.grid_completed_date, sl.installer_id,
                          CONCAT_WS(' ', i.first_name, i.last_name) as installer_name")
                ->join('tbl_sale_lead sl', 'sl.lead_id = l.id', 'left')
                ->join('users_list sr', 'sr.id = l.sales_rep_id', 'left')
                ->join('tbl_installer i', 'i.id = sl.installer_id', 'left')
                ->where('l.id', (int)$invoice['lead_id'])
                ->get()->getRowArray();

            // System size
            $sys = $db->table('lead_product_detail')
                ->select('ROUND(SUM(system_size),2) as total_kw')
                ->where('lead_id', (int)$invoice['lead_id'])
                ->where('pid', 1)
                ->get()->getRowArray();
            if ($leadInfo) $leadInfo['system_size'] = $sys['total_kw'] ?? '';
        }

        return $this->response->setBody(view('\Modules\Invoice\Views\partial\payment_form', [
            'invoice'  => $invoice,
            'payments' => $payments,
            'methods'  => $methods,
            'leadInfo' => $leadInfo,
        ]))->setHeader('Content-Type', 'text/html');
    }

    /**
     * POST /invoice/record-payment
     */
    public function recordPayment()
    {
        if ($resp = $this->isAjaxCall()) return $resp;

        $invoiceId = (int)$this->request->getPost('invoice_id');
        $amount    = (float)$this->request->getPost('paid_amount');
        $date      = $this->request->getPost('paid_date') ?: null;
        $method    = trim($this->request->getPost('paid_method') ?? '');

        if (!$invoiceId || $amount <= 0) {
            return $this->jsonResponse(['error' => 'Yes', 'message' => 'Invoice and amount are required.']);
        }

        $db = db_connect();

        $db->table('tbl_invoice_payments')->insert([
            'invoice_id'  => $invoiceId,
            'lead_id'     => (int)$this->request->getPost('lead_id'),
            'paid_amount' => $amount,
            'paid_date'   => $date,
            'paid_method' => $method,
            'added_by'    => (int)user_id(),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        // Recalc totals
        $this->recalcInvoice($db, $invoiceId);

        return $this->jsonResponse(['error' => 'No', 'message' => 'Payment recorded.']);
    }

    /**
     * POST /invoice/delete-payment
     */
    public function deletePayment()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id        = (int)$this->request->getPost('id');
        $invoiceId = (int)$this->request->getPost('invoice_id');
        $db = db_connect();
        $db->table('tbl_invoice_payments')->where('id', $id)->delete();
        $this->recalcInvoice($db, $invoiceId);
        return $this->jsonResponse(['error' => 'No', 'message' => 'Payment deleted.']);
    }

    /**
     * Recalculate paid_amount, balance_amount, status on invoice
     */
    protected function recalcInvoice($db, int $invoiceId): void
    {
        $totalPaid = (float)($db->table('tbl_invoice_payments')
            ->selectSum('paid_amount')
            ->where('invoice_id', $invoiceId)
            ->get()->getRow()->paid_amount ?? 0);

        $inv   = $db->table('tbl_lead_payment_detail')->select('total_amount, due_date')->where('id', $invoiceId)->get()->getRowArray();
        $total = (float)($inv['total_amount'] ?? 0);
        $bal   = $total - $totalPaid;
        $status = 'New';
        if ($totalPaid >= $total) $status = 'Paid';
        elseif ($totalPaid > 0) $status = 'Partial Paid';
        elseif (!empty($inv['due_date']) && strtotime($inv['due_date']) < time() && $bal > 0) $status = 'Overdue';

        $db->table('tbl_lead_payment_detail')->where('id', $invoiceId)->update([
            'paid_amount'    => $totalPaid,
            'balance_amount' => $bal,
            'status'         => $status,
        ]);
    }

    /**
     * POST /invoice/upload-file
     */
    public function uploadFile()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $invoiceId = (int)$this->request->getPost('invoice_id');
        $file = $this->request->getFile('invoice_file');
        if (!$file || !$file->isValid()) return $this->jsonResponse(['error' => 'Yes', 'message' => 'No file.']);

        $ext  = strtolower($file->getClientExtension());
        $name = $invoiceId . '_' . time() . '.' . $ext;
        $s3   = service('s3');
        $res  = $s3->upload($file->getTempName(), $name, "invoices/docs/{$invoiceId}");
        if (empty($res['status'])) return $this->jsonResponse(['error' => 'Yes', 'message' => 'Upload failed.']);

        db_connect()->table('tbl_invoice_files')->insert([
            'invoice_id'  => $invoiceId,
            'filename'    => $file->getClientName(),
            'fileurl'     => $res['url'],
            'filekey'     => $res['key'],
            'uploaded_by' => (int)user_id(),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        return $this->jsonResponse(['error' => 'No', 'message' => 'File uploaded.', 'url' => $res['url']]);
    }

    /**
     * POST /invoice/delete-file
     */
    public function deleteFile()
    {
        if ($resp = $this->isAjaxCall()) return $resp;
        $id = (int)$this->request->getPost('id');
        $f  = db_connect()->table('tbl_invoice_files')->where('id', $id)->get()->getRowArray();
        if ($f && !empty($f['filekey'])) { try { service('s3')->delete($f['filekey']); } catch (\Throwable $e) {} }
        db_connect()->table('tbl_invoice_files')->where('id', $id)->delete();
        return $this->jsonResponse(['error' => 'No', 'message' => 'File deleted.']);
    }

    /**
     * GET /invoice/export
     */
    public function export()
    {
        $type = $this->request->getGet('type') ?? 'supplier';
        $db   = db_connect();

        $builder = $db->table('tbl_lead_payment_detail p')
            ->select("p.*, l.first_name, l.last_name, l.ref_no, l.address, l.suburb, l.state, l.postcode,
                      s.name as supplier_name, i.alias_name as installer_name, e.name as extras_name")
            ->join('leads l', 'l.id = p.lead_id', 'left')
            ->join('tbl_suppliers s', 's.id = p.supplier_id', 'left')
            ->join('tbl_installer i', 'i.id = p.installer_id', 'left')
            ->join('tbl_invoice_extras e', 'e.id = p.extras_id', 'left')
            ->where('p.invoice_for', $type);

        // Apply filters from query string
        $fVendors  = trim($this->request->getGet('vendors') ?? '');
        $fStatuses = trim($this->request->getGet('statuses') ?? '');
        $fVerified = $this->request->getGet('verified');
        $fDateFrom = $this->request->getGet('date_from');
        $fDateTo   = $this->request->getGet('date_to');

        if ($fVendors) {
            $vendorCol = match($type) { 'installer' => 'p.installer_id', 'extras' => 'p.extras_id', default => 'p.supplier_id' };
            $builder->whereIn($vendorCol, array_map('intval', explode(',', $fVendors)));
        }
        if ($fStatuses) {
            $builder->whereIn('p.status', array_map('trim', explode(',', $fStatuses)));
        }
        if ($fVerified !== null && $fVerified !== '') $builder->where('p.is_verified', (int)$fVerified);
        $fDateType = $this->request->getGet('date_type') ?? 'invoice_date';
        $dateCol = match($fDateType) { 'due_date' => 'p.due_date', 'paid_date' => 'ip_max.last_paid_date', default => 'p.invoice_date' };
        if ($fDateType === 'paid_date') {
            $builder->join('(SELECT invoice_id, MAX(paid_date) as last_paid_date FROM tbl_invoice_payments GROUP BY invoice_id) ip_max', 'ip_max.invoice_id = p.id', 'left');
        }
        if ($fDateFrom) $builder->where("{$dateCol} >=", $fDateFrom);
        if ($fDateTo)   $builder->where("{$dateCol} <=", $fDateTo);

        $rows = $builder->orderBy('p.id', 'DESC')->get()->getResultArray();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(ucfirst($type) . ' Invoices');

        $headers = ['#', 'LMS ID', 'Customer', 'Vendor', 'Invoice No', 'Invoice Date', 'Due Date', 'Amount', 'GST', 'Total', 'Paid', 'Balance', 'Status', 'Verified'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $sheet->getStyle($col . '1')->getFont()->setBold(true);
            $col++;
        }
        $sheet->freezePane('A2');

        $rowNum = 2;
        foreach ($rows as $idx => $r) {
            $vendor = $r['supplier_name'] ?? $r['installer_name'] ?? $r['extras_name'] ?? '-';
            $cust   = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $r['lead_id']);
            $sheet->setCellValue('C' . $rowNum, $cust);
            $sheet->setCellValue('D' . $rowNum, $vendor);
            $sheet->setCellValue('E' . $rowNum, $r['invoice_no'] ?? '');
            $sheet->setCellValue('F' . $rowNum, $r['invoice_date'] ?? '');
            $sheet->setCellValue('G' . $rowNum, $r['due_date'] ?? '');
            $sheet->setCellValue('H' . $rowNum, (float)($r['invoice_amt'] ?? 0));
            $sheet->setCellValue('I' . $rowNum, (float)($r['gst_amt'] ?? 0));
            $sheet->setCellValue('J' . $rowNum, (float)($r['total_amount'] ?? 0));
            $sheet->setCellValue('K' . $rowNum, (float)($r['paid_amount'] ?? 0));
            $sheet->setCellValue('L' . $rowNum, (float)($r['balance_amount'] ?? 0));
            $sheet->setCellValue('M' . $rowNum, $r['status'] ?? 'New');
            $sheet->setCellValue('N' . $rowNum, (int)($r['is_verified'] ?? 0) ? 'Yes' : 'No');
            $rowNum++;
        }

        foreach (range('A', 'N') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);

        $writer  = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $tmpPath = WRITEPATH . 'tmp/invoices_' . $type . '_' . date('Ymd') . '.xlsx';
        $writer->save($tmpPath);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($tmpPath) . '"')
            ->setBody(file_get_contents($tmpPath));
    }
}
