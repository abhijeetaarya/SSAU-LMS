<?php

namespace App\Commands;

use App\Services\MailQueueService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Modules\Report\Models\ReportConfigModel;
use Modules\Report\Models\ReportScheduleModel;
use Modules\Report\Libraries\ReportEngine;

class ReportScheduler extends BaseCommand
{
    protected $group       = 'Reports';
    protected $name        = 'report:schedule';
    protected $description = 'Process due report schedules and email results as Excel attachments.';

    public function run(array $params)
    {
        $scheduleModel = new ReportScheduleModel();
        $configModel   = new ReportConfigModel();
        $engine        = new ReportEngine();
        $mailService   = new MailQueueService();

        $dueSchedules = $scheduleModel->getDueSchedules();

        if (empty($dueSchedules)) {
            CLI::write('No due report schedules.', 'yellow');
            return;
        }

        CLI::write('Found ' . count($dueSchedules) . ' due schedule(s).', 'green');

        foreach ($dueSchedules as $schedule) {
            $reportId = (int)$schedule['report_id'];
            $report   = $configModel->find($reportId);

            if (!$report || !$report['status']) {
                CLI::write("Skipping schedule #{$schedule['id']} — report #{$reportId} not found or disabled.", 'yellow');
                continue;
            }

            try {
                // Parse saved filters
                $filters = json_decode($schedule['filters_snapshot'] ?? '{}', true) ?: [];

                // Execute report (no scope — scheduled reports get all data)
                $result  = $engine->executeForExport($report, $filters);
                $columns = $result['columns'];
                $rows    = $result['rows'];

                // Build HTML table for Excel attachment
                $html = $this->buildExcelHtml($report['name'], $columns, $rows);

                // Write temp file
                $filename = url_title($report['name'], '_', true) . '_' . date('Ymd_His') . '.xls';
                $tempPath = WRITEPATH . 'uploads/' . $filename;
                file_put_contents($tempPath, $html);

                // Parse recipients
                $recipients = json_decode($schedule['email_to'] ?? '[]', true) ?: [];
                if (empty($recipients)) {
                    CLI::write("Schedule #{$schedule['id']} has no recipients, skipping.", 'yellow');
                    continue;
                }

                // Frequency label
                $freqLabel = ucfirst($schedule['frequency']);

                // Queue the email
                $mailService->enqueue([
                    'to'      => $recipients,
                    'subject' => "Scheduled Report: {$report['name']} ({$freqLabel})",
                    'body_html' => $this->buildEmailBody($report, $freqLabel, count($rows)),
                    'attachments' => [
                        ['path' => $tempPath, 'name' => $filename],
                    ],
                ]);

                // Update last_sent_at
                $scheduleModel->update($schedule['id'], [
                    'last_sent_at' => date('Y-m-d H:i:s'),
                ]);

                CLI::write("Schedule #{$schedule['id']} — \"{$report['name']}\" queued to " . implode(', ', $recipients), 'green');

            } catch (\Throwable $e) {
                CLI::error("Schedule #{$schedule['id']} failed: " . $e->getMessage());
            }
        }

        CLI::write('Done.', 'green');
    }

    /**
     * Build an HTML table suitable for Excel export.
     */
    protected function buildExcelHtml(string $title, array $columns, array $rows): string
    {
        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= '<h2>' . esc($title) . '</h2>';
        $html .= '<p>Generated: ' . date('d M Y H:i:s') . ' | Rows: ' . count($rows) . '</p>';
        $html .= '<table border="1" cellpadding="4" cellspacing="0">';
        $html .= '<tr style="background:#333;color:#fff;font-weight:bold;">';

        foreach ($columns as $col) {
            $html .= '<th>' . esc($col['label'] ?? $col['alias'] ?? '') . '</th>';
        }
        $html .= '</tr>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($columns as $col) {
                $alias  = $col['alias'] ?? '';
                $format = $col['format'] ?? 'text';

                if ($format === 'percentage') {
                    $parts = explode('/', $col['field'] ?? '');
                    $num = (float)($row[trim($parts[0] ?? '')] ?? 0);
                    $den = (float)($row[trim($parts[1] ?? '')] ?? 0);
                    $val = $den > 0 ? round(($num / $den) * 100, 1) . '%' : '0%';
                } else {
                    $val = $row[$alias] ?? '';
                    switch ($format) {
                        case 'date':
                            if ($val) $val = date('d/m/Y', strtotime($val));
                            break;
                        case 'currency':
                            $val = '$ ' . number_format((float)$val, 2);
                            break;
                        case 'number':
                            $val = number_format((float)$val, 2);
                            break;
                    }
                }
                $html .= '<td>' . esc($val) . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</table></body></html>';
        return $html;
    }

    /**
     * Build the email body HTML.
     */
    protected function buildEmailBody(array $report, string $freqLabel, int $rowCount): string
    {
        $name = esc($report['name']);
        $desc = esc($report['description'] ?? '');
        $now  = date('d M Y \a\t h:i A');

        return '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">'
            . '<h2 style="color:#333;">Scheduled Report: ' . $name . '</h2>'
            . '<p style="color:#666;">' . $desc . '</p>'
            . '<table cellpadding="8" cellspacing="0" style="border:1px solid #ddd;border-radius:4px;width:100%;">'
            . '<tr><td style="font-weight:bold;width:120px;">Frequency</td><td>' . $freqLabel . '</td></tr>'
            . '<tr><td style="font-weight:bold;">Total Rows</td><td>' . $rowCount . '</td></tr>'
            . '<tr><td style="font-weight:bold;">Generated</td><td>' . $now . '</td></tr>'
            . '</table>'
            . '<p style="margin-top:16px;color:#666;">The full report data is attached as an Excel file. Please review the attachment for details.</p>'
            . '<p style="color:#999;font-size:12px;">This is an automated report generated by SSAU Report Scheduler.</p>'
            . '</div>';
    }
}
