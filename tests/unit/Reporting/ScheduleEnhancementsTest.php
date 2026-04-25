<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportScheduleService;
use Modules\Reporting\Services\ReportDefinitionValidator;
use Modules\Reporting\Services\ReportMetadataInterface;

class ScheduleEnhancementsTest extends CIUnitTestCase
{
    protected ReportScheduleService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TestableScheduleServiceV2();
    }

    // ── Send condition validation ──────────────────────────

    public function testValidateScheduleAcceptsSendConditions(): void
    {
        $meta = new ScheduleEnhTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        foreach (['always', 'only_if_rows', 'only_if_changed'] as $condition) {
            $errors = $validator->validateSchedule([
                'frequency'      => 'daily',
                'time'           => '08:00',
                'timezone'       => 'UTC',
                'recipients'     => ['x@y.com'],
                'export_format'  => 'xlsx',
                'send_condition' => $condition,
            ]);
            $this->assertEmpty($errors, "Condition '{$condition}' should be valid");
        }
    }

    public function testValidateScheduleRejectsInvalidSendCondition(): void
    {
        $meta = new ScheduleEnhTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'      => 'daily',
            'time'           => '08:00',
            'timezone'       => 'UTC',
            'recipients'     => ['x@y.com'],
            'export_format'  => 'xlsx',
            'send_condition' => 'never',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('send condition', $errors[0]);
    }

    public function testValidateScheduleRejectsHighMaxRetries(): void
    {
        $meta = new ScheduleEnhTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'     => 'daily',
            'time'          => '08:00',
            'timezone'      => 'UTC',
            'recipients'    => ['x@y.com'],
            'export_format' => 'xlsx',
            'max_retries'   => 20,
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('retries', $errors[0]);
    }

    public function testValidateScheduleAcceptsRecipientGroups(): void
    {
        $meta = new ScheduleEnhTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => ['x@y.com'],
            'export_format'    => 'xlsx',
            'recipient_groups' => ['admin', 'manager'],
        ]);

        $this->assertEmpty($errors);
    }

    // ── Result hash computation ────────────────────────────

    public function testComputeResultHashDeterministic(): void
    {
        $rows = [['a' => 1, 'b' => 2], ['a' => 3, 'b' => 4]];

        $hash1 = $this->svc->computeResultHash($rows);
        $hash2 = $this->svc->computeResultHash($rows);

        $this->assertEquals($hash1, $hash2);
        $this->assertEquals(64, strlen($hash1));
    }

    public function testComputeResultHashDiffersForDifferentData(): void
    {
        $rows1 = [['a' => 1]];
        $rows2 = [['a' => 2]];

        $this->assertNotEquals(
            $this->svc->computeResultHash($rows1),
            $this->svc->computeResultHash($rows2)
        );
    }

    public function testComputeResultHashEmptyRows(): void
    {
        $hash = $this->svc->computeResultHash([]);
        $this->assertEquals(64, strlen($hash));
    }

    // ── Recipient resolution ───────────────────────────────

    public function testResolveRecipientsWithExplicitEmails(): void
    {
        $schedule = [
            'recipients'       => json_encode(['a@b.com', 'c@d.com']),
            'recipient_groups' => json_encode([]),
        ];

        $result = $this->svc->resolveRecipients($schedule);
        $this->assertEquals(['a@b.com', 'c@d.com'], $result);
    }

    public function testResolveRecipientsFiltersInvalidEmails(): void
    {
        $schedule = [
            'recipients'       => json_encode(['valid@e.com', 'not-email', '']),
            'recipient_groups' => null,
        ];

        $result = $this->svc->resolveRecipients($schedule);
        $this->assertEquals(['valid@e.com'], $result);
    }

    public function testResolveRecipientsEmptyArray(): void
    {
        $schedule = [
            'recipients'       => '[]',
            'recipient_groups' => '[]',
        ];

        $result = $this->svc->resolveRecipients($schedule);
        $this->assertEmpty($result);
    }

    public function testResolveRecipientsDeduplicates(): void
    {
        $schedule = [
            'recipients'       => json_encode(['a@b.com', 'a@b.com']),
            'recipient_groups' => '[]',
        ];

        $result = $this->svc->resolveRecipients($schedule);
        $this->assertCount(1, $result);
    }
}

class TestableScheduleServiceV2 extends ReportScheduleService
{
    public function __construct()
    {
        // No DB dependencies
    }

    public function computeResultHash(array $rows): string
    {
        return parent::computeResultHash($rows);
    }

    public function resolveRecipients(array $schedule): array
    {
        $recipients = is_string($schedule['recipients'] ?? null)
            ? (json_decode($schedule['recipients'], true) ?: [])
            : ($schedule['recipients'] ?? []);

        // Skip DB resolution for groups in tests
        return array_values(array_unique(
            array_filter($recipients, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
        ));
    }
}

class ScheduleEnhTestMetadata implements ReportMetadataInterface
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
