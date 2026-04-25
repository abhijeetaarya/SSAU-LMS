<?php

namespace Modules\Quotation\Services;

use App\Services\S3Service;

class QuotationPdfService
{
    /**
     * Path to wkhtmltopdf binary.
     * Change this if installed in a different location.
     */
    protected string $wkhtmltopdfBin = 'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe';

    /**
     * Generate PDF from quotation view HTML and return file path.
     */
    public function generate(int $leadId, string $template = 'template_2', ?array $signature = null): array
    {
        $model      = new \Modules\Quotation\Models\QuotationModel();
        $arLeadInfo = $model->quotation_data($leadId);

        if (empty($arLeadInfo)) {
            throw new \RuntimeException('Lead data not found for quotation');
        }

        if ($signature) {
            $arLeadInfo['_signature'] = $signature;
        }

        $appConfig = db_connect()->table('tbl_app_config')->where('id', 1)->get()->getRow();

        $html = $this->renderPages($arLeadInfo, $appConfig, $template);

        $fileName = 'Quotation_' . str_replace('/', '-', $arLeadInfo['quotation_no'] ?? $leadId) . '_' . date('Ymd') . '.pdf';
        $tempPath = WRITEPATH . 'uploads/' . $fileName;

        if (!is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0777, true);
        }

        // Save HTML to temp file for wkhtmltopdf
        $htmlPath = WRITEPATH . 'uploads/quotation_temp_' . $leadId . '.html';
        file_put_contents($htmlPath, $html);

        // Also save debug copy
        file_put_contents(WRITEPATH . 'debug_quotation.html', $html);

        // Try wkhtmltopdf first, fallback to mPDF
        log_message('error', 'PDF_ENGINE: Attempting wkhtmltopdf for lead ' . $leadId);
        $success = $this->generateWithWkhtmltopdf($htmlPath, $tempPath);
        $pdfSize = $success ? filesize($tempPath) : 0;
        log_message('error', 'PDF_ENGINE: wkhtmltopdf result=' . ($success ? 'SUCCESS' : 'FAILED') . ' size=' . $pdfSize . ' bytes');

        // If wkhtmltopdf produced a very small file (likely broken), treat as failure
        if ($success && $pdfSize < 5000) {
            log_message('error', 'PDF_ENGINE: wkhtmltopdf produced tiny file (' . $pdfSize . ' bytes), falling back to mPDF');
            $success = false;
        }

        if (!$success) {
            log_message('error', 'PDF_ENGINE: Using mPDF');
            $this->generateWithMpdf($html, $tempPath, $arLeadInfo, $appConfig);
        } else {
            // Save debug copy of wkhtmltopdf output
            copy($tempPath, WRITEPATH . 'debug_wkhtmltopdf.pdf');
        }

        @unlink($htmlPath);

        return [
            'file_path' => $tempPath,
            'file_name' => $fileName,
            'lead_info' => $arLeadInfo,
        ];
    }

    /**
     * Generate PDF using wkhtmltopdf — produces browser-quality output.
     */
    protected function generateWithWkhtmltopdf(string $htmlPath, string $pdfPath): bool
    {
        try {
            $pdf = new \mikehaertl\wkhtmlto\Pdf([
                'binary'            => $this->wkhtmltopdfBin,
                'no-outline',
                'page-size'         => 'A4',
                'margin-top'        => 0,
                'margin-right'      => 0,
                'margin-bottom'     => 0,
                'margin-left'       => 0,
                'encoding'          => 'UTF-8',
                'enable-local-file-access',
                'print-media-type',
                'disable-smart-shrinking',
                'dpi'               => 150,
            ]);

            $pdf->addPage($htmlPath);

            if (!$pdf->saveAs($pdfPath)) {
                log_message('error', 'wkhtmltopdf error: ' . $pdf->getError());
                return false;
            }

            return file_exists($pdfPath) && filesize($pdfPath) > 0;

        } catch (\Throwable $e) {
            log_message('error', 'wkhtmltopdf exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Fallback: generate PDF using mPDF (basic CSS support).
     */
    protected function generateWithMpdf(string $html, string $pdfPath, array $arLeadInfo, $appConfig): void
    {
        $mpdf = new \Mpdf\Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 0,
            'margin_right'  => 0,
            'margin_top'    => 0,
            'margin_bottom' => 0,
            'tempDir'       => WRITEPATH . 'mpdf',
        ]);

        $mpdf->SetTitle('Quotation ' . ($arLeadInfo['quotation_no'] ?? ''));
        $mpdf->SetAuthor($appConfig->company_name ?? 'Solar');
        $mpdf->WriteHTML($html);
        $mpdf->Output($pdfPath, \Mpdf\Output\Destination::FILE);
    }

    public function generateAndUpload(int $leadId, string $template = 'template_2'): array
    {
        $result   = $this->generate($leadId, $template);
        $filePath = $result['file_path'];
        $fileName = $result['file_name'];

        try {
            $s3       = new S3Service();
            $s3Result = $s3->upload($filePath, $fileName, 'quotations', true);
            if (is_file($filePath)) @unlink($filePath);

            return [
                'url'       => $s3Result['url'] ?? '',
                'key'       => $s3Result['key'] ?? '',
                'file_name' => $fileName,
                'lead_info' => $result['lead_info'],
            ];
        } catch (\Throwable $e) {
            return [
                'url'       => base_url('writable/uploads/' . $fileName),
                'key'       => '',
                'file_name' => $fileName,
                'lead_info' => $result['lead_info'],
                'local'     => true,
            ];
        }
    }

    protected function renderPages(array $arLeadInfo, $appConfig, string $template): string
    {
        $viewPrefix = "\\Modules\\Quotation\\Views\\{$template}\\";

        $html = '<html><head><meta charset="utf-8"><style>';
        $html .= 'body { margin:0; padding:0; font-family:Arial,Helvetica,sans-serif; font-size:12px; color:#000; }';
        $html .= '.pageforprint { width:210mm; min-height:297mm; margin:0; padding:0; position:relative; background:#fff; overflow:hidden; page-break-after:always; }';
        $html .= '.pageforprint:last-child { page-break-after:auto; }';
        $html .= '</style></head><body>';

        $data = ['arLeadInfo' => $arLeadInfo, 'appConfig' => $appConfig];

        $html .= view($viewPrefix . 'cover_page', $data);
        $html .= view($viewPrefix . 'quote', $data);
        $html .= view($viewPrefix . 'payment_option', $data);
        $html .= view($viewPrefix . 'what_it_cover', $data);
        $html .= view($viewPrefix . 'what_next', $data);

        // T&C page
        $db = db_connect();
        $pdfLeadId = (int) ($arLeadInfo['lead_id'] ?? 0);
        $saleLead = $pdfLeadId > 0 ? $db->table('tbl_sale_lead')->where('lead_id', $pdfLeadId)->get()->getRowArray() : null;
        $tncModel = new \Modules\Master\Models\TNCModel();
        $tnc = null;
        if ($saleLead && !empty($saleLead['tnc_id'])) {
            $tnc = $tncModel->find($saleLead['tnc_id']);
        } elseif ($saleLead) {
            $systemType = $saleLead['system_type'] ?? 'Residential';
            $tnc = $tncModel->where(['status' => 1, 'system_type' => $systemType])->first();
        }
        if (!empty($tnc)) {
            $html .= view($viewPrefix . 'tnc_page', array_merge($data, ['tnc' => $tnc]));
        }

        // Approval page (only when signature data exists)
        if (!empty($arLeadInfo['_signature'])) {
            $approvalFile = APPPATH . 'Modules/Quotation/Views/' . $template . '/approval_page.php';
            if (is_file($approvalFile)) {
                $html .= view($viewPrefix . 'approval_page', $data);
            }
        }

        $html .= '</body></html>';

        return $html;
    }
}
