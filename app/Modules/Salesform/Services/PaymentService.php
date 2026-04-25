<?php

namespace Modules\Salesform\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use App\Services\S3Service;

class PaymentValidationException extends \RuntimeException
{
    public array $errors = [];

    public function __construct(string $message, array $errors = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->errors = $errors;
    }
}

class PaymentService
{
    protected BaseConnection $db;

    public function __construct(BaseConnection $db)
    {
        $this->db = $db;
    }

    /**
     * Return single payment row (lead + id)
     */
    public function getPaymentRow(int $leadId, int $id): ?array
    {
        return $this->db->table('tbl_lead_deposit_detail')
            ->where('lead_id', $leadId)
            ->where('id', $id)
            ->get()
            ->getRowArray();
    }

    /**
     * Next receipt number for a lead.
     */
    public function nextReceiptNo(int $leadId): int
    {
        $row = $this->db->table('tbl_lead_deposit_detail')
            ->selectMax('receipt_no', 'max_receipt')
            ->where('lead_id', $leadId)
            ->where('receipt_no IS NOT NULL', null, false)
            ->get()
            ->getRowArray();

        $max = (int)($row['max_receipt'] ?? 0);
        return $max + 1;
    }

    /**
     * Main Save (Add/Edit) handler.
     * - validates
     * - uploads evidence to S3 (if provided)
     * - inserts/updates tbl_lead_deposit_detail
     * - optionally sends receipt email
     */
    public function savePayment(string $action, int $leadId, array $post, ?UploadedFile $evidenceFile, int $userId): array
    {
        if (!in_array($action, ['Add', 'Edit'], true)) {
            throw new PaymentValidationException('Invalid action.', ['action' => 'Invalid action']);
        }

        $paymentType        = (int)($post['payment_type'] ?? 0);
        $sendReceipt        = (string)($post['send_receipt'] ?? 'No');
        $addReceiptRemarks  = (string)($post['add_receipt_remarks'] ?? 'No');

        // ---- Validation (service-level) ----
        $errors = [];

        if (!$paymentType) $errors['payment_type'] = 'Payment type is required.';
        if (empty($post['payment_amount'])) $errors['payment_amount'] = 'Payment amount is required.';
        if (empty($post['payment_method'])) $errors['payment_method'] = 'Payment method is required.';
        if (empty($post['payment_date'])) $errors['payment_date'] = 'Payment date is required.';

        if ($paymentType === 3 && empty($post['fee'])) {
            $errors['fee'] = 'Fee is required for this payment type.';
        }

        // Refund-specific: reason is recommended but amount+method+date are sufficient
        $isRefund = ($paymentType === 6);

        if ($addReceiptRemarks === 'Yes' && empty($post['receipt_remarks'])) {
            $errors['receipt_remarks'] = 'Receipt remarks is required.';
        }

        // evidence validation (only if file is provided)
        if ($evidenceFile instanceof UploadedFile && $evidenceFile->isValid() && !$evidenceFile->hasMoved()) {
            $allowed = ['image/jpg', 'image/jpeg', 'image/png', 'application/pdf'];
            $mime    = $evidenceFile->getClientMimeType();

            if (!in_array($mime, $allowed, true)) {
                $errors['payment_evidence'] = 'Not a valid file. Only jpg, jpeg, png & pdf allowed.';
            }
        }

        if (!empty($errors)) {
            throw new PaymentValidationException('Validation failed', $errors);
        }

        // ---- Evidence upload (if present) ----
        $paymentEvidenceUrl = null;
        if ($evidenceFile instanceof UploadedFile && $evidenceFile->isValid() && !$evidenceFile->hasMoved()) {
            $paymentEvidenceUrl = $this->uploadEvidenceToS3($leadId, $evidenceFile);
        }

        // ---- DB write (transaction) ----
        $this->db->transBegin();

        try {
            $table = $this->db->table('tbl_lead_deposit_detail');

            if ($action === 'Add') {
                $receiptNo = null;
                if ($sendReceipt === 'Yes') {
                    $receiptNo = $this->nextReceiptNo($leadId);
                }

                $insertData = [
                    'lead_id'          => $leadId,
                    'payment_type'     => $paymentType,
                    'payment_amount'   => $post['payment_amount'],
                    'fee'              => ($paymentType === 3 ? ($post['fee'] ?? null) : null),
                    'payment_method'   => $post['payment_method'],
                    'payment_date'     => function_exists('mysql_date') ? mysql_date($post['payment_date']) : $post['payment_date'],
                    'receipt_no'       => $receiptNo,
                    'added_by'         => $userId,
                    'payment_evidence' => $paymentEvidenceUrl,
                ];

                // Store refund reason in next_payment_date field is not ideal,
                // so we store it normally — refund reason can go via receipt_remarks or notes
                if (!empty($post['next_payment_date']) && !$isRefund) {
                    $insertData['next_payment_date'] = function_exists('mysql_date') ? mysql_date($post['next_payment_date']) : $post['next_payment_date'];
                }

                $table->insert($insertData);
            }

            if ($action === 'Edit') {
                $id = (int)($post['id'] ?? 0);
                if (!$id) {
                    throw new PaymentValidationException('Missing payment id.', ['id' => 'Payment id is required.']);
                }

                $update = [
                    'payment_type'     => $paymentType,
                    'payment_amount'   => $post['payment_amount'],
                    'fee'              => ($paymentType === 3 ? ($post['fee'] ?? null) : null),
                    'payment_method'   => $post['payment_method'],
                    'payment_date'     => function_exists('mysql_date') ? mysql_date($post['payment_date']) : $post['payment_date'],
                ];

                // only overwrite evidence if a new file uploaded
                if (!empty($paymentEvidenceUrl)) {
                    $update['payment_evidence'] = $paymentEvidenceUrl;
                }

                $table->where('lead_id', $leadId)->where('id', $id)->update($update);
            }

            // Send receipt email (same behavior as your controller)
            $emailResponse = '';
            if ($sendReceipt === 'Yes') {
                $this->sendPaymentReceipt($leadId, $post);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['error' => 'Yes', 'message' => 'Something went wrong.'];
            }

            $this->db->transCommit();

            $msg = $isRefund ? 'Refund processed successfully.' : ($action === 'Add' ? 'Payment added successfully.' : 'Payment updated successfully.');

            return [
                'error'          => 'No',
                'message'        => $msg,
                'email_response' => $emailResponse,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function deletePayment(int $leadId, int $id): array
    {
        $this->db->transBegin();

        $this->db->table('tbl_lead_deposit_detail')
            ->where('lead_id', $leadId)
            ->where('id', $id)
            ->delete();

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['error' => 'Yes', 'message' => 'Something went wrong.'];
        }

        $this->db->transCommit();
        return ['error' => 'No', 'message' => 'Payment has been deleted successfully'];
    }

    /**
     * Upload file to WRITEPATH then S3 and return file_url.
     */
    protected function uploadEvidenceToS3(int $leadId, UploadedFile $file): string
    {
        $uploadFolder = 'uploads/document/' . $leadId;
        $tmpDir       = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . $uploadFolder;

        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($tmpDir, $newName);

        $localPath = $tmpDir . DIRECTORY_SEPARATOR . $newName;

        $s3 = service('s3');
        $uploaded = $s3->upload_file_aws_s3([
            'filename'      => $newName,
            'filepath'      => $tmpDir,
            'upload_folder' => $uploadFolder,
            'extension'     => $file->getClientExtension(),
            'file'          => $localPath,
        ]);

        // cleanup local
        @gc_collect_cycles();
        @unlink($localPath);

        if (($uploaded['error'] ?? 'Yes') !== 'No') {
            $msg = $uploaded['message'] ?? 'Error while uploading file.';
            throw new PaymentValidationException('Upload failed', ['payment_evidence' => $msg]);
        }

        return (string)($uploaded['file_url'] ?? '');
    }

    /**
     * Sends payment receipt email (same behavior as your controller method).
     */
    public function sendPaymentReceipt(int $leadId, array $post): void
    {
        $mail        = new \App\Services\MailService();
        $dataService = new \App\Services\MailDataService();
        $vars        = $dataService->forLead($leadId);

        $paymentMethodId = (int)($post['payment_method'] ?? 0);

        $pmRow = $this->db->table('tbl_payment_method')
            ->select('payment_method')
            ->where('id', $paymentMethodId)
            ->get()
            ->getRowArray();

        $paymentMethod = $pmRow['payment_method'] ?? '';

        $vars['leads']['ref_no']          = $leadId;
        $vars['leads']['paid_amount']     = $post['payment_amount'] ?? '';
        $vars['leads']['paid_date']       = function_exists('mysql_date') ? mysql_date($post['payment_date'] ?? '') : ($post['payment_date'] ?? '');
        $vars['leads']['payment_method']  = $paymentMethod;
        $vars['leads']['payment_remarks'] = $post['receipt_remarks'] ?? '';

        $mail->send([
            'sync'          => true,
            'template_code' => 'PAYMENT_RECEIPT',
            'to'            => [$vars['leads']['email']],
            'vars'          => $vars,
            'options'       => [
                'replyTo'   => ['email' => $vars['sender']['email'], 'name' => $vars['sender']['name']],
                'fromEmail' => $vars['sender']['email'] ?? 'info@startsolar.com.au',
                'fromName'  => $vars['sender']['name'] ?? 'Start Solar',
                'headers'   => ['X-App' => 'Solar Solar'],
            ],
        ]);
    }
}
