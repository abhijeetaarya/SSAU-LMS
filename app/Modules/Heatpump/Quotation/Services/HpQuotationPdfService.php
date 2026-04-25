<?php

namespace Modules\Heatpump\Quotation\Services;

use Mpdf\Mpdf;
use Modules\Heatpump\Quotation\Models\HpQuotationModel;

/**
 * Generates heatpump quotation PDFs using mPDF.
 */
class HpQuotationPdfService
{
    protected HpQuotationModel $model;

    public function __construct()
    {
        $this->model = new HpQuotationModel();
    }

    /**
     * Generate a quotation PDF for a lead.
     *
     * @param  int        $leadId
     * @param  array|null $signature ['name'=>..., 'image'=>base64, 'date'=>...]
     * @return array      ['file_path'=>..., 'file_name'=>..., 'lead'=>...]
     */
    public function generate(int $leadId, ?array $signature = null): array
    {
        $lead = $this->model->quotation_data($leadId);
        if (! $lead) {
            throw new \RuntimeException('Lead not found');
        }

        $mpdf = new Mpdf([
            'mode'    => 'utf-8',
            'format'  => 'A4',
            'tempDir' => WRITEPATH . 'mpdf',
            'margin_top'    => 15,
            'margin_bottom' => 15,
            'margin_left'   => 15,
            'margin_right'  => 15,
        ]);

        $mpdf->SetTitle('Heatpump Quotation - ' . ($lead['first_name'] ?? '') . ' ' . ($lead['last_name'] ?? ''));
        $mpdf->SetAuthor($lead['vendor_name'] ?? 'SSAU');

        // Render quotation content
        $html = view('Modules\Heatpump\Quotation\Views\pdf\quotation_content', [
            'lead' => $lead,
        ]);
        $mpdf->WriteHTML($html);

        // Approval page with signature (if signing)
        if ($signature) {
            $mpdf->AddPage();
            $approvalHtml = view('Modules\Heatpump\Quotation\Views\pdf\approval_page', [
                'lead'      => $lead,
                'signature' => $signature,
            ]);
            $mpdf->WriteHTML($approvalHtml);
        }

        // Output
        $refNo    = $lead['ref_no'] ?? $leadId;
        $fileName = "HP_Quotation_{$refNo}_" . date('Ymd') . '.pdf';
        $filePath = WRITEPATH . 'uploads/' . $fileName;

        // Ensure directory exists
        if (! is_dir(WRITEPATH . 'uploads')) {
            mkdir(WRITEPATH . 'uploads', 0755, true);
        }

        $mpdf->Output($filePath, \Mpdf\Output\Destination::FILE);

        return [
            'file_path' => $filePath,
            'file_name' => $fileName,
            'lead'      => $lead,
        ];
    }
}
