<?php

namespace Modules\Heatpump\JobSchedule\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Public installer portal — no authentication required.
 * Accessed via unique URL assigned to each plumber/electrician.
 */
class HpJobScheduleController extends Controller
{
    protected $hpDb;
    protected $request;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->hpDb = db_connect('heatpump');
    }

    /**
     * Validate unique URL and return installer record.
     */
    protected function validateUrl(string $uniqueUrl): ?array
    {
        $installer = $this->hpDb->table('tbl_heatpump_users')
            ->where(['unique_url' => $uniqueUrl, 'status' => 1])
            ->get()->getRowArray();

        if (! $installer) return null;

        // Log access
        log_message('info', "HP Job Schedule accessed: installer_id={$installer['id']}, ip={$this->request->getIPAddress()}");

        return $installer;
    }

    /**
     * Main portal page.
     */
    public function index(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return view('Modules\Heatpump\JobSchedule\Views\invalid');
        }

        return view('Modules\Heatpump\JobSchedule\Views\index', [
            'installer'  => $installer,
            'uniqueUrl'  => $uniqueUrl,
        ]);
    }

    /**
     * AJAX: Return leads assigned to this installer.
     */
    public function leadsList(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid link']);
        }

        $installerId = (int) $installer['id'];
        $userType    = strtolower($installer['user_type']);

        $builder = $this->hpDb->table('leads l')
            ->select('l.id, l.ref_no, l.first_name, l.last_name, l.phone_no, l.mobile_no,
                      l.address, l.suburb, l.state, l.postcode,
                      l.plumber_scheduled_date, l.plumber_install_date,
                      l.electrician_scheduled_date, l.electrician_install_date,
                      l.sale_date, l.case_status,
                      cs.case_status AS case_status_name,
                      pd.product, pd.brand, pd.size, pd.model')
            ->join('tbl_case_status cs', 'cs.id = l.case_status', 'left')
            ->join('product_detail pd', 'pd.pid = l.pid AND pd.brand_id = l.pbid AND pd.size_id = l.psid AND pd.model_id = l.pmid', 'left');

        // Filter by installer type
        if ($userType === 'plumber') {
            $builder->where('l.plumber', $installerId);
        } elseif ($userType === 'electrician') {
            $builder->where('l.electrician', $installerId);
        } else {
            // Company: show both plumber and electrician assignments
            $companyId = (int) ($installer['company_id'] ?? 0);
            if ($companyId > 0) {
                $companyInstallers = $this->hpDb->table('tbl_heatpump_users')
                    ->select('id')
                    ->where('company_id', $companyId)
                    ->get()->getResultArray();
                $ids = array_column($companyInstallers, 'id');
                if (! empty($ids)) {
                    $builder->groupStart()
                        ->whereIn('l.plumber', $ids)
                        ->orWhereIn('l.electrician', $ids)
                    ->groupEnd();
                } else {
                    $builder->where('1=0', null, false);
                }
            }
        }

        // Only show sale leads (feedback=Close, output=1, reason=15)
        $builder->where(['l.feedback' => 'Close', 'l.output' => 1, 'l.reason' => 15]);

        $leads = $builder->orderBy('l.sale_date', 'DESC')->get()->getResultArray();

        return $this->response->setJSON(['leads' => $leads, 'user_type' => $userType]);
    }

    /**
     * AJAX: Lead detail.
     */
    public function leadDetail(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid link']);
        }

        $leadId = (int) ($this->request->getPost('lead_id') ?? 0);

        $lead = $this->hpDb->table('leads l')
            ->select('l.*, hp.name AS plumber_name, he.name AS electrician_name,
                      pd.product, pd.brand, pd.size, pd.model')
            ->join('tbl_heatpump_users hp', 'hp.id = l.plumber', 'left')
            ->join('tbl_heatpump_users he', 'he.id = l.electrician', 'left')
            ->join('product_detail pd', 'pd.pid = l.pid AND pd.brand_id = l.pbid AND pd.size_id = l.psid AND pd.model_id = l.pmid', 'left')
            ->where('l.id', $leadId)
            ->get()->getRowArray();

        return $this->response->setJSON(['lead' => $lead]);
    }

    /**
     * AJAX: Update scheduled date.
     */
    public function updateDate(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid link']);
        }

        $leadId   = (int) $this->request->getPost('lead_id');
        $date     = $this->request->getPost('date');
        $userType = strtolower($installer['user_type']);

        $field = ($userType === 'plumber') ? 'plumber_scheduled_date' : 'electrician_scheduled_date';

        $this->hpDb->table('leads')->where('id', $leadId)->update([$field => $date ?: null]);

        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id' => $leadId,
            'type'    => 'job_schedule',
            'remarks' => ucfirst($userType) . ' scheduled date updated to ' . ($date ?: 'cleared') . ' by ' . $installer['name'],
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Date updated.']);
    }

    /**
     * AJAX: Mark job as installed.
     */
    public function markInstalled(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid link']);
        }

        $leadId      = (int) $this->request->getPost('lead_id');
        $installDate = $this->request->getPost('install_date') ?: date('Y-m-d');
        $userType    = strtolower($installer['user_type']);

        $field = ($userType === 'plumber') ? 'plumber_install_date' : 'electrician_install_date';

        $this->hpDb->table('leads')->where('id', $leadId)->update([$field => $installDate]);

        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id' => $leadId,
            'type'    => 'job_schedule',
            'remarks' => ucfirst($userType) . ' marked job as installed on ' . $installDate . ' by ' . $installer['name'],
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Job marked as installed.']);
    }

    /**
     * AJAX: Upload file (VBA, invoice, certificate).
     */
    public function uploadFile(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid link']);
        }

        $leadId  = (int) $this->request->getPost('lead_id');
        $docType = $this->request->getPost('doc_type') ?? 'general';
        $file    = $this->request->getFile('file');

        if (! $file || ! $file->isValid()) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Invalid file']);
        }

        $newName = $file->getRandomName();
        $path    = 'uploads/hp-jobschedule/' . $leadId . '/' . $newName;

        // Try S3, fallback to local
        $storedPath = $path;
        if (function_exists('upload_file_aws_s3')) {
            $url = upload_file_aws_s3($file->getTempName(), $path);
            if ($url) $storedPath = $url;
        } else {
            $dir = WRITEPATH . 'uploads/hp-jobschedule/' . $leadId;
            if (! is_dir($dir)) mkdir($dir, 0755, true);
            $file->move($dir, $newName);
        }

        $this->hpDb->table('tbl_leads_files')->insert([
            'lead_id'   => $leadId,
            'file_name' => $file->getClientName(),
            'file_path' => $storedPath,
            'file_size' => $file->getSize(),
            'added_by'  => 0,
        ]);

        $this->hpDb->table('tbl_remarks')->insert([
            'lead_id' => $leadId,
            'type'    => 'job_schedule',
            'remarks' => ucfirst($docType) . ' uploaded by ' . $installer['name'],
        ]);

        return $this->response->setJSON(['error' => 'No', 'message' => 'File uploaded.']);
    }

    /**
     * AJAX: Submit installer invoice.
     */
    public function submitInvoice(string $uniqueUrl)
    {
        $installer = $this->validateUrl($uniqueUrl);
        if (! $installer) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Invalid link']);
        }

        $leadId    = (int) $this->request->getPost('lead_id');
        $userType  = strtolower($installer['user_type']);
        $amount    = (float) $this->request->getPost('invoice_amount');
        $gstAmount = round($amount / 11, 2);

        $data = [
            'lead_id'        => $leadId,
            'invoice_type'   => ucfirst($userType),
            'invoice_no'     => $this->request->getPost('invoice_no'),
            'invoice_amount' => $amount,
            'gst_amount'     => $gstAmount,
            'amount_inc_gst' => $amount,
            'invoice_date'   => $this->request->getPost('invoice_date') ?: date('Y-m-d'),
            'remarks'        => $this->request->getPost('remarks'),
            'status'         => 'New',
        ];

        if ($userType === 'plumber') {
            $data['plumber_id'] = (int) $installer['id'];
        } else {
            $data['electrician_id'] = (int) $installer['id'];
        }

        $this->hpDb->table('tbl_invoice')->insert($data);

        return $this->response->setJSON(['error' => 'No', 'message' => 'Invoice submitted.']);
    }
}
