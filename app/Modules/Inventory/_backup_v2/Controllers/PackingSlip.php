<?php

namespace Modules\Inventory\Controllers;

use Modules\Inventory\Models\PackingSlipModel;
use Modules\Inventory\Models\StockAssignedModel;
use Modules\Inventory\Config\InventoryPermissions;
use App\Services\S3Service;

class PackingSlip extends BaseInventory
{
    public array $aclMap = [
        'index'          => 'inventory.packingslip.view',
        'saveData'       => 'inventory.packingslip.view',
        'saveSignature'  => 'inventory.packingslip.sign',
        'uploadFiles'    => 'inventory.packingslip.view',
        'deleteFile'     => 'inventory.packingslip.view',
        'generate'       => 'inventory.packingslip.generate',
        'signatureModal' => 'inventory.packingslip.sign',
    ];

    protected PackingSlipModel  $slipModel;
    protected StockAssignedModel $assignedModel;

    public function __construct()
    {
        $this->slipModel     = model(PackingSlipModel::class);
        $this->assignedModel = model(StockAssignedModel::class);
    }

    /**
     * Packing slip form.
     */
    public function index(int $leadId)
    {
        if ($deny = $this->requirePermission(InventoryPermissions::PACKINGSLIP_VIEW)) return $deny;

        $context = $this->slipModel->getPackingSlipContext($leadId);

        if (! $context['customer']) {
            return redirect()->to(site_url('inventory/allocated'))->with('error', 'Customer not found.');
        }

        $this->data['title']         = 'Packing Slip';
        $this->data['invActivePage'] = 'allocated';
        $this->data['leadId']        = $leadId;
        $this->data = array_merge($this->data, $context);

        $this->data['canGenerate'] = $this->userCan(InventoryPermissions::PACKINGSLIP_GENERATE);
        $this->data['canSign']     = $this->userCan(InventoryPermissions::PACKINGSLIP_SIGN);

        return view('\Modules\Inventory\Views\packingslip\form', $this->data);
    }

    /**
     * AJAX: Save form data as JSON (replaces CI3 serialized PHP - fixes bug #15).
     */
    public function saveData()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $post   = $this->request->getPost();
        $leadId = (int) ($post['lead_id'] ?? 0);

        if ($leadId <= 0) {
            return $this->jsonError('Invalid lead ID.');
        }

        // Extract form fields
        $formData = [
            'pickup_from' => $post['pickup_from'] ?? '',
            'remarks'     => $post['remarks'] ?? '',
            'packed_by'   => $post['packed_by'] ?? '',
            'received_by' => $post['received_by'] ?? '',
        ];

        $this->slipModel->saveFormData($leadId, $formData);

        return $this->jsonSuccess('Form data saved.');
    }

    /**
     * AJAX: Save signature (base64 decoded, uploaded to S3).
     */
    public function saveSignature()
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::PACKINGSLIP_SIGN)) return $deny;

        $post     = $this->request->getPost();
        $leadId   = (int) ($post['lead_id'] ?? 0);
        $type     = $post['type'] ?? '';      // 'packed_by' or 'received_by'
        $signData = $post['signature'] ?? ''; // base64 encoded
        $name     = $post['name'] ?? '';

        if ($leadId <= 0 || ! in_array($type, ['packed_by', 'received_by'])) {
            return $this->jsonError('Invalid parameters.');
        }

        if (empty($signData) || empty($name)) {
            return $this->jsonError('Signature and name are required.');
        }

        // Decode base64
        $imageData = preg_replace('#^data:image/\w+;base64,#i', '', $signData);
        $imageData = base64_decode($imageData);

        if ($imageData === false) {
            return $this->jsonError('Invalid signature data.');
        }

        // Save to temp file
        $tmpFile = tempnam(sys_get_temp_dir(), 'sign_');
        file_put_contents($tmpFile, $imageData);

        // Upload to S3
        $s3Key = "inventory/packingslip/{$leadId}/{$type}_sign_" . time() . '.png';
        $s3    = new S3Service();

        $result = $s3->putBinary($s3Key, $tmpFile, 'image/png');

        // Clean temp file
        @unlink($tmpFile);

        if (! ($result['ok'] ?? false)) {
            return $this->jsonError('Failed to upload signature: ' . ($result['message'] ?? 'Unknown error'));
        }

        // Save to DB
        $this->slipModel->saveSignature($leadId, $type, $result['url'], $name);

        $this->auditLog('signature', 'packingslip', $leadId, [
            'lead_id' => $leadId,
            'metadata' => ['type' => $type, 'name' => $name],
        ]);

        return $this->jsonSuccess('Signature saved.', ['url' => $result['url']]);
    }

    /**
     * Multi-file upload to S3.
     */
    public function uploadFiles()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $leadId = (int) $this->request->getPost('lead_id');
        if ($leadId <= 0) {
            return $this->jsonError('Invalid lead ID.');
        }

        $files = $this->request->getFileMultiple('files');
        if (empty($files) || ! $files[0]->isValid()) {
            return $this->jsonError('No files uploaded.');
        }

        $s3        = new S3Service();
        $uploaded  = [];
        $db        = $this->db;

        foreach ($files as $file) {
            if (! $file->isValid() || $file->hasMoved()) {
                continue;
            }

            $ext      = $file->getClientExtension();
            $safeName = uniqid('ps_') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $s3Key    = "inventory/packingslip/{$leadId}/files/{$safeName}";
            $tempPath = $file->getTempName();

            // Resize images if needed
            if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif'])) {
                $this->resizeImage($tempPath, 1200);
            }

            $result = $s3->upload_file_aws_s3([
                'file'   => $tempPath,
                's3_key' => $s3Key,
            ]);

            if (($result['error'] ?? 'Yes') === 'No') {
                $db->table('inv_packingslip_files')->insert([
                    'lead_id'     => $leadId,
                    'filename'    => $safeName,
                    'filepath'    => $s3Key,
                    'fileurl'     => $result['file_url'],
                    'uploaded_by' => $this->userId,
                    'uploaded_on' => date('Y-m-d H:i:s'),
                ]);

                $uploaded[] = [
                    'id'      => $db->insertID(),
                    'filename' => $safeName,
                    'fileurl'  => $result['file_url'],
                ];
            }
        }

        if (empty($uploaded)) {
            return $this->jsonError('No files were uploaded successfully.');
        }

        return $this->jsonSuccess(count($uploaded) . ' file(s) uploaded.', ['files' => $uploaded]);
    }

    /**
     * Delete a packing slip file.
     */
    public function deleteFile(int $id)
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $file = $this->db->table('inv_packingslip_files')->where('id', $id)->get()->getRowArray();
        if (! $file) {
            return $this->jsonError('File not found.');
        }

        if (! empty($file['filepath'])) {
            $s3 = new S3Service();
            $s3->delete($file['filepath']);
        }

        $this->db->table('inv_packingslip_files')->where('id', $id)->delete();

        return $this->jsonSuccess('File deleted.');
    }

    /**
     * Generate packing slip PDF, upload to S3, send email, update records.
     */
    public function generate(int $leadId)
    {
        if ($deny = $this->isAjaxCall()) return $deny;
        if ($deny = $this->requirePermission(InventoryPermissions::PACKINGSLIP_GENERATE)) return $deny;

        $context = $this->slipModel->getPackingSlipContext($leadId);

        // Validate signatures
        $slipData = $context['slipData'] ?? [];
        if (empty($slipData['packed_by_sign']) || empty($slipData['received_by_sign'])) {
            return $this->jsonError('Both packed-by and received-by signatures are required.');
        }
        if (empty($slipData['packed_by']) || empty($slipData['received_by'])) {
            return $this->jsonError('Packed-by and received-by names are required.');
        }

        if (empty($context['newProducts'])) {
            return $this->jsonError('No new products to release.');
        }

        // Generate PDF via mPDF
        $html = view('\Modules\Inventory\Views\packingslip\template', array_merge($this->data, $context, [
            'appConfig' => $this->data['appConfig'],
        ]));

        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 10,
            'margin_right'  => 10,
            'margin_top'    => 10,
            'margin_bottom' => 10,
        ]);

        $mpdf->WriteHTML($html);

        // Save to temp file
        $pdfFileName = "PackingSlip_{$leadId}_" . date('YmdHis') . '.pdf';
        $pdfTempPath = sys_get_temp_dir() . '/' . $pdfFileName;
        $mpdf->Output($pdfTempPath, \Mpdf\Output\Destination::FILE);

        // Upload to S3
        $s3Key = "inventory/packingslip/{$leadId}/generated/{$pdfFileName}";
        $s3    = new S3Service();
        $result = $s3->upload_file_aws_s3([
            'file'   => $pdfTempPath,
            's3_key' => $s3Key,
        ]);

        @unlink($pdfTempPath);

        if (($result['error'] ?? 'Yes') !== 'No') {
            return $this->jsonError('Failed to upload PDF: ' . ($result['message'] ?? ''));
        }

        $pdfUrl = $result['file_url'] ?? '';

        $db = $this->db;
        $db->transStart();

        // Record in tbl_leads_files
        $db->table('tbl_leads_files')->insert([
            'lead_id'  => $leadId,
            'doc_type' => 38,
            'title'    => $pdfFileName,
            'file_url' => $pdfUrl,
            'status'   => 'Active',
            'added_by' => $this->userId,
            'added_on' => date('Y-m-d H:i:s'),
        ]);

        // Update assignments: mark as slip_generated
        $now = date('Y-m-d H:i:s');
        $db->table('inv_stock_assigned')
            ->where('lead_id', $leadId)
            ->where('slip_generated', 0)
            ->update([
                'slip_generated'    => 1,
                'released_on'       => date('Y-m-d'),
                'packed_by'         => $slipData['packed_by'],
                'received_by'       => $slipData['received_by'],
                'released_datetime' => $now,
            ]);

        // Update installation delivery date
        $db->table('tbl_installer_data')
            ->where('lead_id', $leadId)
            ->update(['stock_delivered_date' => date('Y-m-d')]);

        // Add remark
        $db->table('tbl_remarks')->insert([
            'lead_id' => $leadId,
            'user_id' => $this->userId,
            'remark'  => 'Packing slip generated and emailed.',
            'date'    => date('Y-m-d H:i:s'),
        ]);

        // Clean up temp data
        $this->slipModel->cleanupAfterGeneration($leadId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->jsonError('Failed to finalize packing slip.');
        }

        // Send email to installer
        $this->sendPackingSlipEmail($context, $pdfUrl, $pdfTempPath);

        $this->auditLog('generate', 'packingslip', $leadId, [
            'lead_id'  => $leadId,
            'metadata' => ['pdf_url' => $pdfUrl],
        ]);

        return $this->jsonSuccess('Packing slip generated and emailed.', ['pdf_url' => $pdfUrl]);
    }

    /**
     * AJAX: Return signature pad HTML partial.
     */
    public function signatureModal()
    {
        if ($deny = $this->isAjaxCall()) return $deny;

        $type   = $this->request->getPost('type') ?? 'packed_by';
        $leadId = (int) $this->request->getPost('lead_id');

        return $this->jsonResponse([
            'error' => 'No',
            'html'  => view('\Modules\Inventory\Views\packingslip\signature_pad', [
                'type'   => $type,
                'leadId' => $leadId,
            ]),
        ]);
    }

    // ── Private Helpers ──────────────────────────────────

    private function sendPackingSlipEmail(array $context, string $pdfUrl, string $localPath = ''): void
    {
        $installer = $context['installer'] ?? [];
        $customer  = $context['customer'] ?? [];

        if (empty($installer['installer_email'])) {
            return;
        }

        $customerName = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
        $subject      = "Packing Slip - {$customerName} (#{$customer['ref_no']})";
        $body         = "Hi {$installer['installer_name']},<br><br>"
            . "Please find attached the packing slip for {$customerName}.<br><br>"
            . "Regards,<br>"
            . esc($this->data['appConfig']->company_name ?? 'Admin');

        try {
            send_mail(
                $installer['installer_email'],
                null, null,
                $body,
                $subject,
                null,
                ! empty($localPath) && file_exists($localPath) ? $localPath : null
            );
        } catch (\Throwable $e) {
            log_message('error', 'Packing slip email failed: ' . $e->getMessage());
        }
    }

    private function resizeImage(string $path, int $maxWidth): void
    {
        try {
            $image = \Config\Services::image();
            $info  = getimagesize($path);

            if ($info && $info[0] > $maxWidth) {
                $image->withFile($path)
                    ->resize($maxWidth, $maxWidth, true, 'width')
                    ->save($path);
            }
        } catch (\Throwable $e) {
            // Silently fail - original image will be uploaded
            log_message('warning', 'Image resize failed: ' . $e->getMessage());
        }
    }
}
