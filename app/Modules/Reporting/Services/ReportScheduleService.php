<?php

namespace Modules\Reporting\Services;

use CodeIgniter\Database\BaseBuilder;
use Modules\Reporting\Models\ReportDefinitionModel;
use Modules\Reporting\Models\ReportScheduleModel;
use Modules\Reporting\Models\ReportScheduleRunModel;
use Modules\Leads\Services\LeadVisibilityService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ReportScheduleService
{
    protected ReportScheduleModel    $scheduleModel;
    protected ReportScheduleRunModel $runModel;
    protected ReportDefinitionModel  $defModel;
    protected ReportQueryBuilderService $querySvc;
    protected ReportMetadataService  $metaSvc;

    public function __construct(
        ?ReportScheduleModel $scheduleModel = null,
        ?ReportScheduleRunModel $runModel = null,
        ?ReportDefinitionModel $defModel = null,
        ?ReportQueryBuilderService $querySvc = null,
        ?ReportMetadataService $metaSvc = null
    ) {
        $this->scheduleModel = $scheduleModel ?? new ReportScheduleModel();
        $this->runModel      = $runModel ?? new ReportScheduleRunModel();
        $this->defModel      = $defModel ?? new ReportDefinitionModel();
        $this->querySvc      = $querySvc ?? new ReportQueryBuilderService();
        $this->metaSvc       = $metaSvc ?? new ReportMetadataService();
    }

    public function buildScheduleScopeApplier(array $report, array $schedule): ?callable
    {
        $sourceId = (int) $report['source_id'];
        $source   = $this->metaSvc->getSource($sourceId);

        if ($source && $source['table_name'] === 'leads') {
            $visibilitySvc = new LeadVisibilityService();
            $ctx = $this->resolveScheduleUserContext($schedule);
            return function (BaseBuilder $builder) use ($visibilitySvc, $ctx) {
                $visibilitySvc->apply($builder, $ctx);
            };
        }

        $scopeAlias = $report['scope_field'] ?? '';
        if ($scopeAlias === '') return null;

        $ctx = $this->resolveScheduleUserContext($schedule);
        if (in_array($ctx['group_name'], ['superadmin', 'manager', 'admin', 'account'], true)) return null;

        $resolvedField = $this->metaSvc->resolveColumnName($sourceId, $scopeAlias);
        if (!$resolvedField) return null;

        return function (BaseBuilder $builder) use ($resolvedField, $ctx) {
            $builder->where($resolvedField, $ctx['user_id']);
        };
    }

    protected function resolveScheduleUserContext(array $schedule): array
    {
        $userId = (int) ($schedule['created_by'] ?? 0);
        $groupName = 'user';
        $vendorId = null;

        if ($userId > 0) {
            try {
                $db = db_connect();
                $groupRow = $db->table('auth_groups_users')
                    ->select('group')
                    ->where('user_id', $userId)
                    ->get()->getRowArray();
                if ($groupRow) {
                    $groupName = $groupRow['group'];
                }
                $userRow = $db->table('users')
                    ->select('vendor_id')
                    ->where('id', $userId)
                    ->get()->getRowArray();
                if ($userRow) {
                    $vendorId = $userRow['vendor_id'] ?? null;
                }
            } catch (\Throwable $e) {
                log_message('error', 'Failed to resolve schedule user context: ' . $e->getMessage());
            }
        }

        return [
            'user_id'    => $userId,
            'group_name' => $groupName,
            'vendor_id'  => $vendorId,
        ];
    }

    public function createSchedule(array $data): int
    {
        $data['next_run_at'] = $this->computeNextRun($data);
        return $this->scheduleModel->insert($data);
    }

    public function updateSchedule(int $id, array $data): bool
    {
        $data['next_run_at'] = $this->computeNextRun($data);
        return $this->scheduleModel->update($id, $data) !== false;
    }

    public function toggleSchedule(int $id, bool $enabled): bool
    {
        $update = ['is_enabled' => $enabled ? 1 : 0];
        if ($enabled) {
            $schedule = $this->scheduleModel->find($id);
            if ($schedule) {
                $update['next_run_at'] = $this->computeNextRun($schedule);
                $update['retry_count'] = 0;
            }
        }
        return $this->scheduleModel->update($id, $update) !== false;
    }

    public function deleteSchedule(int $id): bool
    {
        return $this->scheduleModel->delete($id) !== false;
    }

    public function getDueSchedules(): array
    {
        return $this->scheduleModel->getDueSchedules();
    }

    public function executeSchedule(array $schedule): array
    {
        $runId = $this->runModel->insert([
            'schedule_id' => $schedule['id'],
            'report_id'   => $schedule['report_id'],
            'status'      => 'running',
            'started_at'  => date('Y-m-d H:i:s'),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        try {
            $report = $this->defModel->find($schedule['report_id']);
            if (!$report || !(int)($report['is_active'] ?? 0)) {
                throw new \RuntimeException('Report not found or inactive');
            }

            $userFilters = is_string($schedule['user_filters'] ?? null)
                ? (json_decode($schedule['user_filters'], true) ?: [])
                : ($schedule['user_filters'] ?? []);

            $scopeApplier = $this->buildScheduleScopeApplier($report, $schedule);
            $result = $this->querySvc->executeForExport($report, $scopeApplier, $userFilters);
            $rows    = array_slice($result['rows'], 0, 50000);
            $columns = $result['columns'];

            if (empty($columns)) {
                throw new \RuntimeException('Report produced no columns');
            }

            $sendCondition = $schedule['send_condition'] ?? 'always';

            if ($sendCondition === 'only_if_rows' && empty($rows)) {
                $this->runModel->update($runId, [
                    'status'      => 'success',
                    'finished_at' => date('Y-m-d H:i:s'),
                    'row_count'   => 0,
                    'message'     => 'Skipped: no rows in result',
                ]);
                $this->advanceNextRun($schedule);
                $this->resetRetryCount($schedule['id']);
                return ['success' => true, 'run_id' => $runId, 'rows' => 0, 'skipped' => true];
            }

            if ($sendCondition === 'only_if_changed') {
                $currentHash = $this->computeResultHash($rows);
                $lastHash = $schedule['last_result_hash'] ?? '';

                if ($currentHash === $lastHash && $lastHash !== '') {
                    $this->runModel->update($runId, [
                        'status'      => 'success',
                        'finished_at' => date('Y-m-d H:i:s'),
                        'row_count'   => count($rows),
                        'message'     => 'Skipped: results unchanged',
                    ]);
                    $this->advanceNextRun($schedule);
                    $this->resetRetryCount($schedule['id']);
                    return ['success' => true, 'run_id' => $runId, 'rows' => count($rows), 'skipped' => true];
                }

                $this->scheduleModel->update($schedule['id'], ['last_result_hash' => $currentHash]);
            }

            $format   = $schedule['export_format'] ?? 'xlsx';
            $filePath = $this->generateFile($report, $columns, $rows, $format);

            $recipients = $this->resolveRecipients($schedule);

            $sentTo = $this->deliverReport($report, $filePath, $recipients);

            $this->runModel->update($runId, [
                'status'          => 'success',
                'finished_at'     => date('Y-m-d H:i:s'),
                'row_count'       => count($rows),
                'file_path'       => $filePath,
                'recipients_sent' => json_encode($sentTo),
                'message'         => 'Delivered to ' . count($sentTo) . ' recipient(s)',
            ]);

            $this->advanceNextRun($schedule);
            $this->resetRetryCount($schedule['id']);

            return ['success' => true, 'run_id' => $runId, 'rows' => count($rows)];

        } catch (\Throwable $e) {
            $this->runModel->update($runId, [
                'status'      => 'failed',
                'finished_at' => date('Y-m-d H:i:s'),
                'message'     => substr($e->getMessage(), 0, 2000),
            ]);

            $this->handleFailure($schedule, $e->getMessage());

            return ['success' => false, 'run_id' => $runId, 'error' => $e->getMessage()];
        }
    }

    public function resolveRecipients(array $schedule): array
    {
        $recipients = is_string($schedule['recipients'] ?? null)
            ? (json_decode($schedule['recipients'], true) ?: [])
            : ($schedule['recipients'] ?? []);

        $recipientGroups = is_string($schedule['recipient_groups'] ?? null)
            ? (json_decode($schedule['recipient_groups'], true) ?: [])
            : ($schedule['recipient_groups'] ?? []);

        if (!empty($recipientGroups)) {
            $groupEmails = $this->resolveGroupEmails($recipientGroups);
            $recipients = array_unique(array_merge($recipients, $groupEmails));
        }

        return array_values(array_filter($recipients, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }

    protected function resolveGroupEmails(array $groupNames): array
    {
        if (empty($groupNames)) return [];

        try {
            $db = db_connect();
            $emails = $db->table('auth_groups_users agu')
                ->select('u.secret as email')
                ->join('auth_identities u', 'u.user_id = agu.user_id AND u.type = "email_password"', 'inner')
                ->whereIn('agu.group', $groupNames)
                ->get()->getResultArray();

            return array_filter(array_column($emails, 'email'), fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL));
        } catch (\Throwable $e) {
            log_message('error', 'Failed to resolve group emails: ' . $e->getMessage());
            return [];
        }
    }

    protected function handleFailure(array $schedule, string $message): void
    {
        $maxRetries = (int) ($schedule['max_retries'] ?? 2);
        $retryCount = (int) ($schedule['retry_count'] ?? 0);
        $retryCount++;

        $update = [
            'retry_count'          => $retryCount,
            'last_failure_at'      => date('Y-m-d H:i:s'),
            'last_failure_message' => substr($message, 0, 2000),
        ];

        if ($retryCount >= $maxRetries) {
            $this->advanceNextRun($schedule);
            $update['retry_count'] = 0;
            log_message('error', "Schedule #{$schedule['id']} exhausted retries ({$maxRetries}), advancing to next run");
        } else {
            $retryDelay = min($retryCount * 15, 60);
            $retryAt = (new \DateTime('now', new \DateTimeZone('UTC')))->modify("+{$retryDelay} minutes");
            $update['next_run_at'] = $retryAt->format('Y-m-d H:i:s');
            log_message('warning', "Schedule #{$schedule['id']} retry {$retryCount}/{$maxRetries} in {$retryDelay}m");
        }

        $this->scheduleModel->update($schedule['id'], $update);
    }

    protected function resetRetryCount(int $scheduleId): void
    {
        $this->scheduleModel->update($scheduleId, ['retry_count' => 0]);
    }

    public function computeResultHash(array $rows): string
    {
        return hash('sha256', json_encode($rows));
    }

    protected function generateFile(array $report, array $columns, array $rows, string $format): string
    {
        $dir = WRITEPATH . 'reports';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $report['name'] ?? 'report');
        $filename = $safeName . '_' . date('Ymd_His');
        $ext      = $format === 'csv' ? 'csv' : 'xlsx';
        $filePath = $dir . DIRECTORY_SEPARATOR . $filename . '.' . $ext;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($columns as $ci => $col) {
            $sheet->setCellValue([$ci + 1, 1], $col['label']);
        }
        $lastCol = count($columns);
        $colLetter = $this->colLetter($lastCol);
        $sheet->getStyle("A1:{$colLetter}1")->getFont()->setBold(true);

        foreach ($rows as $ri => $row) {
            foreach ($columns as $ci => $col) {
                $alias  = $col['alias'] ?? $col['column_alias'] ?? '';
                $fmt    = $col['format'] ?? 'text';
                $val    = $row[$alias] ?? '';
                $coord  = [$ci + 1, $ri + 2];

                switch ($fmt) {
                    case 'currency':
                        $sheet->setCellValue($coord, (float)$val);
                        $sheet->getStyle($coord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_CURRENCY_USD);
                        break;
                    case 'percentage':
                        $sheet->setCellValue($coord, (float)$val / 100);
                        $sheet->getStyle($coord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
                        break;
                    case 'number':
                        $sheet->setCellValue($coord, (float)$val);
                        $sheet->getStyle($coord)->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
                        break;
                    default:
                        $sheet->setCellValue($coord, (string)$val);
                        break;
                }
            }
        }

        foreach (range(1, $lastCol) as $ci) {
            $sheet->getColumnDimensionByColumn($ci)->setAutoSize(true);
        }

        if ($format === 'csv') {
            $writer = new Csv($spreadsheet);
        } else {
            $writer = new Xlsx($spreadsheet);
        }
        $writer->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }

    protected function deliverReport(array $report, string $filePath, array $recipients): array
    {
        $sentTo = [];

        if (empty($recipients) || !class_exists(\App\Services\MailQueueService::class)) {
            return $sentTo;
        }

        try {
            $mailSvc = new \App\Services\MailQueueService();
            $reportName = $report['name'] ?? 'Report';
            $date = date('d M Y');

            foreach ($recipients as $email) {
                $email = trim($email);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                $mailSvc->enqueue([
                    'to'        => [$email],
                    'subject'   => "Scheduled Report: {$reportName} — {$date}",
                    'body_html' => "<p>Hello,</p><p>Please find attached the scheduled report <strong>{$reportName}</strong> generated on {$date}.</p><p>Regards,<br>SSAU Reporting</p>",
                    'body_text' => "Scheduled Report: {$reportName}\nGenerated on: {$date}\nSee attached file.",
                    'attachments' => [
                        ['path' => $filePath, 'name' => basename($filePath)],
                    ],
                ]);

                $sentTo[] = $email;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Report delivery failed: ' . $e->getMessage());
        }

        return $sentTo;
    }

    public function computeNextRun(array $schedule): string
    {
        $tz   = new \DateTimeZone($schedule['timezone'] ?? 'Australia/Sydney');
        $now  = new \DateTime('now', $tz);
        $time = $schedule['time'] ?? '08:00';

        [$hour, $minute] = array_map('intval', explode(':', $time));

        $next = clone $now;
        $next->setTime($hour, $minute, 0);

        $frequency = $schedule['frequency'] ?? 'daily';

        switch ($frequency) {
            case 'daily':
                if ($next <= $now) {
                    $next->modify('+1 day');
                }
                break;

            case 'weekly':
                $targetDay = (int) ($schedule['day_of_week'] ?? 1);
                $currentDay = (int) $next->format('w');
                $diff = $targetDay - $currentDay;
                if ($diff < 0 || ($diff === 0 && $next <= $now)) {
                    $diff += 7;
                }
                $next->modify("+{$diff} days");
                break;

            case 'monthly':
                $targetDom = (int) ($schedule['day_of_month'] ?? 1);
                $next->setDate((int)$next->format('Y'), (int)$next->format('m'), min($targetDom, 28));
                if ($next <= $now) {
                    $next->modify('+1 month');
                    $next->setDate((int)$next->format('Y'), (int)$next->format('m'), min($targetDom, 28));
                }
                break;
        }

        $utcNext = clone $next;
        $utcNext->setTimezone(new \DateTimeZone('UTC'));
        return $utcNext->format('Y-m-d H:i:s');
    }

    protected function advanceNextRun(array $schedule): void
    {
        $nextRun = $this->computeNextRun($schedule);
        $this->scheduleModel->update($schedule['id'], ['next_run_at' => $nextRun]);
    }

    private function colLetter(int $colNum): string
    {
        $letter = '';
        while ($colNum > 0) {
            $colNum--;
            $letter = chr(65 + ($colNum % 26)) . $letter;
            $colNum = intdiv($colNum, 26);
        }
        return $letter;
    }

    public function getRunHistory(int $scheduleId, int $limit = 20): array
    {
        return $this->runModel->getRunsForSchedule($scheduleId, $limit);
    }

    public function getSchedule(int $id): ?array
    {
        return $this->scheduleModel->find($id);
    }

    public function getSchedulesForReport(int $reportId): array
    {
        return $this->scheduleModel->getSchedulesForReport($reportId);
    }

    public function getAllSchedules(): array
    {
        return $this->scheduleModel
            ->select('rpt_schedules.*, rd.name as report_name, rd.slug as report_slug')
            ->join('rpt_definitions rd', 'rd.id = rpt_schedules.report_id', 'left')
            ->orderBy('rpt_schedules.next_run_at', 'ASC')
            ->findAll();
    }

    public function getRecentRuns(int $limit = 50): array
    {
        return $this->runModel->getRecentRuns($limit);
    }
}
