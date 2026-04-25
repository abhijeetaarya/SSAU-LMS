<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportScheduleService;
use Modules\Reporting\Services\ReportDefinitionValidator;
use Modules\Reporting\Services\ReportMetadataInterface;

class ReportScheduleServiceTest extends CIUnitTestCase
{
    protected ReportScheduleService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TestableScheduleService();
    }

    // ── computeNextRun ──────────────────────────────────

    public function testDailyNextRunIsTomorrow(): void
    {
        $tz = 'Australia/Sydney';
        $now = new \DateTime('now', new \DateTimeZone($tz));
        $pastTime = (clone $now)->modify('-1 hour')->format('H:i');

        $result = $this->svc->computeNextRun([
            'frequency' => 'daily',
            'time'      => $pastTime,
            'timezone'  => $tz,
        ]);

        $nextDt = new \DateTime($result, new \DateTimeZone('UTC'));
        $nextLocal = clone $nextDt;
        $nextLocal->setTimezone(new \DateTimeZone($tz));

        $tomorrow = (clone $now)->modify('+1 day')->format('Y-m-d');
        $this->assertEquals($tomorrow, $nextLocal->format('Y-m-d'));
    }

    public function testDailyNextRunIsTodayIfFuture(): void
    {
        $tz = 'Australia/Sydney';
        $now = new \DateTime('now', new \DateTimeZone($tz));
        $futureTime = (clone $now)->modify('+2 hours')->format('H:i');

        $result = $this->svc->computeNextRun([
            'frequency' => 'daily',
            'time'      => $futureTime,
            'timezone'  => $tz,
        ]);

        $nextDt = new \DateTime($result, new \DateTimeZone('UTC'));
        $nextLocal = clone $nextDt;
        $nextLocal->setTimezone(new \DateTimeZone($tz));

        $this->assertEquals($now->format('Y-m-d'), $nextLocal->format('Y-m-d'));
    }

    public function testWeeklyNextRunCorrectDay(): void
    {
        $result = $this->svc->computeNextRun([
            'frequency'   => 'weekly',
            'time'        => '09:00',
            'timezone'    => 'Australia/Sydney',
            'day_of_week' => 1,
        ]);

        $nextDt = new \DateTime($result, new \DateTimeZone('UTC'));
        $nextLocal = clone $nextDt;
        $nextLocal->setTimezone(new \DateTimeZone('Australia/Sydney'));

        $this->assertEquals('1', $nextLocal->format('w'));
    }

    public function testMonthlyNextRunCorrectDay(): void
    {
        $result = $this->svc->computeNextRun([
            'frequency'    => 'monthly',
            'time'         => '06:00',
            'timezone'     => 'Australia/Sydney',
            'day_of_month' => 15,
        ]);

        $nextDt = new \DateTime($result, new \DateTimeZone('UTC'));
        $nextLocal = clone $nextDt;
        $nextLocal->setTimezone(new \DateTimeZone('Australia/Sydney'));

        $this->assertEquals('15', $nextLocal->format('j'));
    }

    public function testMonthlyDayClampedTo28(): void
    {
        $result = $this->svc->computeNextRun([
            'frequency'    => 'monthly',
            'time'         => '06:00',
            'timezone'     => 'UTC',
            'day_of_month' => 31,
        ]);

        $nextDt = new \DateTime($result, new \DateTimeZone('UTC'));
        $this->assertLessThanOrEqual(28, (int)$nextDt->format('j'));
    }

    public function testNextRunStoredAsUtc(): void
    {
        $result = $this->svc->computeNextRun([
            'frequency' => 'daily',
            'time'      => '23:59',
            'timezone'  => 'Australia/Sydney',
        ]);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $result);
    }

    // ── Schedule validation ─────────────────────────────

    public function testValidateScheduleAcceptsValid(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'   => 'daily',
            'time'        => '08:00',
            'timezone'    => 'Australia/Sydney',
            'recipients'  => ['test@example.com'],
            'export_format' => 'xlsx',
        ]);

        $this->assertEmpty($errors);
    }

    public function testValidateScheduleRejectsInvalidFrequency(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'   => 'hourly',
            'time'        => '08:00',
            'timezone'    => 'Australia/Sydney',
            'recipients'  => ['test@example.com'],
            'export_format' => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('frequency', $errors[0]);
    }

    public function testValidateScheduleRejectsEmptyRecipientsAndGroups(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'        => 'daily',
            'time'             => '08:00',
            'timezone'         => 'UTC',
            'recipients'       => [],
            'recipient_groups' => [],
            'export_format'    => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('recipient', $errors[0]);
    }

    public function testValidateScheduleRejectsInvalidEmail(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'   => 'daily',
            'time'        => '08:00',
            'timezone'    => 'UTC',
            'recipients'  => ['not-an-email'],
            'export_format' => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Invalid recipient', $errors[0]);
    }

    public function testValidateScheduleRejectsInvalidTime(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'   => 'daily',
            'time'        => '8am',
            'timezone'    => 'UTC',
            'recipients'  => ['x@y.com'],
            'export_format' => 'xlsx',
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('time', $errors[0]);
    }

    public function testValidateWeeklyRequiresDayOfWeek(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'   => 'weekly',
            'time'        => '08:00',
            'timezone'    => 'UTC',
            'recipients'  => ['x@y.com'],
            'export_format' => 'xlsx',
            'day_of_week' => -1,
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('day_of_week', $errors[0]);
    }

    public function testValidateMonthlyRequiresDayOfMonth(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'    => 'monthly',
            'time'         => '08:00',
            'timezone'     => 'UTC',
            'recipients'   => ['x@y.com'],
            'export_format' => 'xlsx',
            'day_of_month' => 0,
        ]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('day_of_month', $errors[0]);
    }

    public function testValidateScheduleAcceptsCsv(): void
    {
        $meta = new ScheduleTestMetadata();
        $validator = new ReportDefinitionValidator($meta);

        $errors = $validator->validateSchedule([
            'frequency'   => 'daily',
            'time'        => '08:00',
            'timezone'    => 'UTC',
            'recipients'  => ['x@y.com'],
            'export_format' => 'csv',
        ]);

        $this->assertEmpty($errors);
    }
}

class TestableScheduleService extends ReportScheduleService
{
    public function __construct()
    {
        // No DB dependencies
    }

    public function computeNextRun(array $schedule): string
    {
        return parent::computeNextRun($schedule);
    }
}

class ScheduleTestMetadata implements ReportMetadataInterface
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
