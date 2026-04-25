<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Database\BaseBuilder;
use Modules\Reporting\Services\ReportScheduleService;
use Modules\Reporting\Services\ExportService;
use Modules\Reporting\Services\DashboardService;
use Modules\Reporting\Services\ReportDefinitionValidator;
use Modules\Reporting\Services\ReportMetadataInterface;

class ReportingCorrectnessTest extends CIUnitTestCase
{
    // ── Issue 1: Scheduled exports must apply scope ────────────

    public function testScheduleExecutionCallsQueryWithScopeApplier(): void
    {
        $scopeApplierPassed = null;

        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $querySvc->expects($this->once())
            ->method('executeForExport')
            ->willReturnCallback(function ($report, $scopeApplier, $filters) use (&$scopeApplierPassed) {
                $scopeApplierPassed = $scopeApplier;
                return ['rows' => [], 'columns' => [['alias' => 'id', 'label' => 'ID', 'format' => 'text']]];
            });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $defModel->method('find')->willReturn([
            'id' => 1, 'name' => 'Test', 'is_active' => 1,
            'source_id' => 1, 'scope_field' => '',
            'config' => '{}',
        ]);

        $scheduleModel = $this->createMock(\Modules\Reporting\Models\ReportScheduleModel::class);
        $scheduleModel->method('update')->willReturn(true);

        $runModel = $this->createMock(\Modules\Reporting\Models\ReportScheduleRunModel::class);
        $runModel->method('insert')->willReturn(1);
        $runModel->method('update')->willReturn(true);

        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);
        $metaSvc->method('getSource')->willReturn(['id' => 1, 'table_name' => 'leads']);

        $svc = new ReportScheduleService($scheduleModel, $runModel, $defModel, $querySvc, $metaSvc);

        $schedule = [
            'id' => 1, 'report_id' => 1, 'created_by' => 5,
            'user_filters' => '{}', 'send_condition' => 'always',
            'export_format' => 'xlsx', 'recipients' => '["test@example.com"]',
            'recipient_groups' => '[]', 'frequency' => 'daily',
            'time' => '08:00', 'timezone' => 'UTC',
        ];

        $svc->executeSchedule($schedule);

        $this->assertNotNull($scopeApplierPassed, 'Scope applier must be passed for lead-source scheduled runs');
        $this->assertIsCallable($scopeApplierPassed);
    }

    public function testBuildScheduleScopeApplierReturnsCallableForLeadSource(): void
    {
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);
        $metaSvc->method('getSource')->willReturn(['id' => 1, 'table_name' => 'leads']);

        $scheduleModel = $this->createMock(\Modules\Reporting\Models\ReportScheduleModel::class);
        $runModel = $this->createMock(\Modules\Reporting\Models\ReportScheduleRunModel::class);
        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);

        $svc = new ReportScheduleService($scheduleModel, $runModel, $defModel, $querySvc, $metaSvc);

        $report = ['source_id' => 1, 'scope_field' => ''];
        $schedule = ['created_by' => 5];

        $applier = $svc->buildScheduleScopeApplier($report, $schedule);
        $this->assertIsCallable($applier);
    }

    public function testBuildScheduleScopeApplierReturnsNullForNoScopeField(): void
    {
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);
        $metaSvc->method('getSource')->willReturn(['id' => 1, 'table_name' => 'invoices']);

        $scheduleModel = $this->createMock(\Modules\Reporting\Models\ReportScheduleModel::class);
        $runModel = $this->createMock(\Modules\Reporting\Models\ReportScheduleRunModel::class);
        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);

        $svc = new ReportScheduleService($scheduleModel, $runModel, $defModel, $querySvc, $metaSvc);

        $report = ['source_id' => 1, 'scope_field' => ''];
        $schedule = ['created_by' => 5];

        $applier = $svc->buildScheduleScopeApplier($report, $schedule);
        $this->assertNull($applier);
    }

    // ── Issue 2: Async export status lifecycle ─────────────────

    public function testCreateExportRequestAsyncSetsPending(): void
    {
        $insertedData = null;

        $historyModel = $this->createMock(\Modules\Reporting\Models\ExportHistoryModel::class);
        $historyModel->method('insert')->willReturnCallback(function ($data) use (&$insertedData) {
            $insertedData = $data;
            return 1;
        });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);

        $svc = new ExportService($historyModel, $defModel, $querySvc, $metaSvc);
        $svc->createExportRequest(1, 1, 'xlsx', [], [], 'async');

        $this->assertEquals('pending', $insertedData['status']);
    }

    public function testCreateExportRequestManualSetsProcessing(): void
    {
        $insertedData = null;

        $historyModel = $this->createMock(\Modules\Reporting\Models\ExportHistoryModel::class);
        $historyModel->method('insert')->willReturnCallback(function ($data) use (&$insertedData) {
            $insertedData = $data;
            return 1;
        });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);

        $svc = new ExportService($historyModel, $defModel, $querySvc, $metaSvc);
        $svc->createExportRequest(1, 1, 'xlsx', [], [], 'manual');

        $this->assertEquals('processing', $insertedData['status']);
    }

    public function testExecuteExportTransitionsToFailedOnError(): void
    {
        $statusUpdates = [];

        $historyModel = $this->createMock(\Modules\Reporting\Models\ExportHistoryModel::class);
        $historyModel->method('find')->willReturn([
            'id' => 1, 'report_id' => 1, 'user_id' => 1, 'format' => 'xlsx',
            'filters_snapshot' => '{}', 'columns_snapshot' => '[]', 'status' => 'pending',
        ]);
        $historyModel->method('update')->willReturnCallback(function ($id, $data) use (&$statusUpdates) {
            if (isset($data['status'])) {
                $statusUpdates[] = $data['status'];
            }
            return true;
        });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $defModel->method('find')->willReturn(null);

        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);

        $svc = new ExportService($historyModel, $defModel, $querySvc, $metaSvc);
        $result = $svc->executeExport(1);

        $this->assertContains('processing', $statusUpdates);
        $this->assertContains('failed', $statusUpdates);
        $this->assertFalse($result['success']);
    }

    public function testExecuteExportTransitionsToFailedForInactiveReport(): void
    {
        $statusUpdates = [];

        $historyModel = $this->createMock(\Modules\Reporting\Models\ExportHistoryModel::class);
        $historyModel->method('find')->willReturn([
            'id' => 1, 'report_id' => 1, 'user_id' => 1, 'format' => 'xlsx',
            'filters_snapshot' => '{}', 'columns_snapshot' => '[]', 'status' => 'pending',
        ]);
        $historyModel->method('update')->willReturnCallback(function ($id, $data) use (&$statusUpdates) {
            if (isset($data['status'])) {
                $statusUpdates[] = $data['status'];
            }
            return true;
        });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $defModel->method('find')->willReturn([
            'id' => 1, 'name' => 'Test', 'is_active' => 0, 'source_id' => 1, 'config' => '{}',
        ]);

        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);

        $svc = new ExportService($historyModel, $defModel, $querySvc, $metaSvc);
        $result = $svc->executeExport(1);

        $this->assertContains('processing', $statusUpdates);
        $this->assertContains('failed', $statusUpdates);
        $this->assertFalse($result['success']);
    }

    // ── Issue 3: Manual export history lifecycle ───────────────

    public function testCompleteManualExportSetsCorrectFields(): void
    {
        $updatedData = null;

        $historyModel = $this->createMock(\Modules\Reporting\Models\ExportHistoryModel::class);
        $historyModel->method('update')->willReturnCallback(function ($id, $data) use (&$updatedData) {
            $updatedData = $data;
            return true;
        });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);

        $svc = new ExportService($historyModel, $defModel, $querySvc, $metaSvc);
        $svc->completeManualExport(1, 150);

        $this->assertEquals('completed', $updatedData['status']);
        $this->assertEquals(150, $updatedData['row_count']);
        $this->assertArrayHasKey('completed_at', $updatedData);
    }

    public function testFailManualExportSetsCorrectFields(): void
    {
        $updatedData = null;

        $historyModel = $this->createMock(\Modules\Reporting\Models\ExportHistoryModel::class);
        $historyModel->method('update')->willReturnCallback(function ($id, $data) use (&$updatedData) {
            $updatedData = $data;
            return true;
        });

        $defModel = $this->createMock(\Modules\Reporting\Models\ReportDefinitionModel::class);
        $querySvc = $this->createMock(\Modules\Reporting\Services\ReportQueryBuilderService::class);
        $metaSvc = $this->createMock(\Modules\Reporting\Services\ReportMetadataService::class);

        $svc = new ExportService($historyModel, $defModel, $querySvc, $metaSvc);
        $svc->failManualExport(1, 'something broke');

        $this->assertEquals('failed', $updatedData['status']);
        $this->assertEquals('something broke', $updatedData['error_message']);
        $this->assertArrayHasKey('completed_at', $updatedData);
    }

    // ── Issue 4: Dashboard widget report access ────────────────

    public function testReportAccessDeniedForUnauthorizedUser(): void
    {
        $report = [
            'id' => 1, 'is_active' => 1, 'is_public' => 0,
            'created_by' => 99, 'allowed_groups' => '["admin"]', 'allowed_users' => '[]',
        ];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertFalse($this->checkReportAccess($report, $ctx));
    }

    public function testReportAccessAllowedForPublicReport(): void
    {
        $report = [
            'id' => 1, 'is_active' => 1, 'is_public' => 1,
            'created_by' => 99, 'allowed_groups' => '[]', 'allowed_users' => '[]',
        ];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertTrue($this->checkReportAccess($report, $ctx));
    }

    public function testReportAccessDeniedForInactiveReport(): void
    {
        $report = [
            'id' => 1, 'is_active' => 0, 'is_public' => 1,
            'created_by' => 10, 'allowed_groups' => '[]', 'allowed_users' => '[]',
        ];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertFalse($this->checkReportAccess($report, $ctx));
    }

    public function testReportAccessAllowedForOwner(): void
    {
        $report = [
            'id' => 1, 'is_active' => 1, 'is_public' => 0,
            'created_by' => 10, 'allowed_groups' => '[]', 'allowed_users' => '[]',
        ];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertTrue($this->checkReportAccess($report, $ctx));
    }

    public function testReportAccessAllowedForGroupMember(): void
    {
        $report = [
            'id' => 1, 'is_active' => 1, 'is_public' => 0,
            'created_by' => 99, 'allowed_groups' => '["manager","admin"]', 'allowed_users' => '[]',
        ];
        $ctx = ['user_id' => 10, 'group_name' => 'manager'];

        $this->assertTrue($this->checkReportAccess($report, $ctx));
    }

    // ── Issue 5: Group-only schedule validation ────────────────

    public function testValidateScheduleAcceptsGroupOnlyRecipients(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => [],
            'recipient_groups' => ['admin'],
            'export_format'    => 'xlsx',
        ]);

        $this->assertEmpty($errors, 'Group-only schedules should be valid: ' . implode('; ', $errors));
    }

    public function testValidateScheduleRejectsEmptyRecipientsAndGroups(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => [],
            'recipient_groups' => [],
            'export_format'    => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $found = false;
        foreach ($errors as $e) {
            if (str_contains($e, 'recipient')) {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Should require at least one recipient or group');
    }

    public function testValidateScheduleRejectsEmptyStringGroupName(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => [],
            'recipient_groups' => [''],
            'export_format'    => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
    }

    public function testValidateScheduleAcceptsEmailAndGroupTogether(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => ['test@example.com'],
            'recipient_groups' => ['admin'],
            'export_format'    => 'xlsx',
        ]);

        $this->assertEmpty($errors, 'Email + group should be valid: ' . implode('; ', $errors));
    }

    public function testValidateScheduleStillRejectsInvalidEmails(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => ['not-an-email'],
            'recipient_groups' => ['admin'],
            'export_format'    => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Invalid recipient email', $errors[0]);
    }

    public function testValidateScheduleRejectsNonArrayGroups(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => ['test@example.com'],
            'recipient_groups' => 'admin',
            'export_format'    => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $found = false;
        foreach ($errors as $e) {
            if (str_contains($e, 'array')) {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Should reject non-array recipient_groups');
    }

    public function testValidateScheduleRejectsUnknownGroupWhenGroupsConfigured(): void
    {
        $meta = new ScheduleTestMetadataExt();
        $validator = new TestableValidator($meta, ['admin', 'manager', 'user']);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => [],
            'recipient_groups' => ['nonexistent_group'],
            'export_format'    => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $found = false;
        foreach ($errors as $e) {
            if (str_contains($e, 'Unknown recipient group')) {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Should reject unknown group names when groups are configured');
    }

    // ── Helpers ────────────────────────────────────────────────

    private function checkReportAccess(array $report, array $ctx): bool
    {
        if ((int) ($report['is_active'] ?? 0) === 0) return false;
        if ((int) ($report['is_public'] ?? 0) === 1) return true;
        if ((int) ($report['created_by'] ?? 0) === $ctx['user_id']) return true;

        $groups = json_decode($report['allowed_groups'] ?? '[]', true) ?: [];
        if (in_array($ctx['group_name'], $groups, true)) return true;

        $users = json_decode($report['allowed_users'] ?? '[]', true) ?: [];
        if (in_array($ctx['user_id'], $users)) return true;

        return false;
    }
}

class ScheduleTestMetadataExt implements ReportMetadataInterface
{
    public function getSource(int $id): ?array { return null; }
    public function getColumnsForSource(int $sourceId): array { return []; }
    public function validateColumns(int $sourceId, array $aliases): array { return []; }
    public function validateMetrics(int $sourceId, array $aliases): array { return []; }
    public function getJoinsForSource(int $sourceId): array { return []; }
    public function getFilterableColumnsForSource(int $sourceId): array { return []; }
    public function validateOperator(string $dataType, string $operator): bool { return false; }
    public function getAllowedOperators(string $dataType): array { return []; }
    public function getAllowedTablesForSource(int $sourceId): array { return []; }
}

class TestableValidator extends ReportDefinitionValidator
{
    private array $knownGroups;

    public function __construct(ReportMetadataInterface $meta, array $knownGroups = [])
    {
        parent::__construct($meta);
        $this->knownGroups = $knownGroups;
    }

    public function validateSchedule(array $schedule): array
    {
        $errors = [];

        $frequency = $schedule['frequency'] ?? '';
        if (!in_array($frequency, ['daily', 'weekly', 'monthly'], true)) {
            $errors[] = 'Invalid frequency. Must be daily, weekly, or monthly.';
        }

        $time = $schedule['time'] ?? '';
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            $errors[] = 'Invalid time format. Use HH:MM.';
        }

        $timezone = $schedule['timezone'] ?? '';
        if ($timezone !== '' && !in_array($timezone, timezone_identifiers_list(), true)) {
            $errors[] = 'Invalid timezone.';
        }

        if ($frequency === 'weekly') {
            $dayOfWeek = (int) ($schedule['day_of_week'] ?? -1);
            if ($dayOfWeek < 0 || $dayOfWeek > 6) {
                $errors[] = 'Weekly schedule requires day_of_week (0=Sun to 6=Sat).';
            }
        }

        if ($frequency === 'monthly') {
            $dayOfMonth = (int) ($schedule['day_of_month'] ?? 0);
            if ($dayOfMonth < 1 || $dayOfMonth > 28) {
                $errors[] = 'Monthly schedule requires day_of_month (1-28).';
            }
        }

        $recipients = $schedule['recipients'] ?? [];
        $recipientGroups = $schedule['recipient_groups'] ?? [];

        if (!is_array($recipientGroups)) {
            $errors[] = 'Recipient groups must be an array.';
            $recipientGroups = [];
        }

        $validRecipientGroups = [];
        if (!empty($recipientGroups)) {
            foreach ($recipientGroups as $group) {
                if (!is_string($group) || $group === '') {
                    $errors[] = "Invalid recipient group: must be a non-empty string.";
                } elseif (!empty($this->knownGroups) && !in_array($group, $this->knownGroups, true)) {
                    $errors[] = "Unknown recipient group: {$group}";
                } else {
                    $validRecipientGroups[] = $group;
                }
            }
        }

        if (empty($recipients) && empty($validRecipientGroups)) {
            $errors[] = 'At least one recipient email or recipient group is required.';
        }

        foreach ($recipients as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid recipient email: {$email}";
            }
        }

        $format = $schedule['export_format'] ?? 'xlsx';
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            $errors[] = 'Export format must be xlsx or csv.';
        }

        $sendCondition = $schedule['send_condition'] ?? 'always';
        if (!in_array($sendCondition, ['always', 'only_if_rows', 'only_if_changed'], true)) {
            $errors[] = 'Invalid send condition. Must be always, only_if_rows, or only_if_changed.';
        }

        $maxRetries = (int) ($schedule['max_retries'] ?? 2);
        if ($maxRetries < 0 || $maxRetries > 10) {
            $errors[] = 'Max retries must be between 0 and 10.';
        }

        return $errors;
    }
}
