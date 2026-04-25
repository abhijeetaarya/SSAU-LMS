<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\ReportMetadataService;

/**
 * Tests for pure logic methods in ReportMetadataService.
 * Uses a test subclass to bypass the constructor (no DB needed).
 */
class ReportMetadataServiceTest extends CIUnitTestCase
{
    protected TestableMetadataService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TestableMetadataService();
    }

    // ── getAllowedOperators ───────────────────────────────

    public function testAllowedOperatorsForString(): void
    {
        $ops = $this->svc->getAllowedOperators('string');
        $this->assertContains('LIKE', $ops);
        $this->assertContains('NOT LIKE', $ops);
        $this->assertContains('IN', $ops);
        $this->assertContains('=', $ops);
        $this->assertNotContains('>', $ops);
    }

    public function testAllowedOperatorsForInteger(): void
    {
        $ops = $this->svc->getAllowedOperators('integer');
        $this->assertContains('>', $ops);
        $this->assertContains('<=', $ops);
        $this->assertContains('IN', $ops);
        $this->assertNotContains('LIKE', $ops);
    }

    public function testAllowedOperatorsForDecimal(): void
    {
        $ops = $this->svc->getAllowedOperators('decimal');
        $this->assertContains('>=', $ops);
        $this->assertContains('NOT IN', $ops);
        $this->assertNotContains('LIKE', $ops);
    }

    public function testAllowedOperatorsForDate(): void
    {
        $ops = $this->svc->getAllowedOperators('date');
        $this->assertContains('>=', $ops);
        $this->assertContains('IS NULL', $ops);
        $this->assertNotContains('LIKE', $ops);
        $this->assertNotContains('IN', $ops);
    }

    public function testAllowedOperatorsForDatetime(): void
    {
        $ops = $this->svc->getAllowedOperators('datetime');
        $this->assertContains('<', $ops);
        $this->assertNotContains('LIKE', $ops);
    }

    public function testAllowedOperatorsForBoolean(): void
    {
        $ops = $this->svc->getAllowedOperators('boolean');
        $this->assertEquals(['=', '!='], $ops);
    }

    public function testAllowedOperatorsForUnknownType(): void
    {
        $ops = $this->svc->getAllowedOperators('blob');
        $this->assertContains('=', $ops);
        $this->assertContains('IS NULL', $ops);
        $this->assertNotContains('LIKE', $ops);
    }

    // ── validateOperator ─────────────────────────────────

    public function testValidateOperatorAcceptsValid(): void
    {
        $this->assertTrue($this->svc->validateOperator('string', 'LIKE'));
        $this->assertTrue($this->svc->validateOperator('integer', '>'));
        $this->assertTrue($this->svc->validateOperator('date', '>='));
    }

    public function testValidateOperatorRejectsInvalid(): void
    {
        $this->assertFalse($this->svc->validateOperator('string', 'DROP'));
        $this->assertFalse($this->svc->validateOperator('boolean', 'LIKE'));
        $this->assertFalse($this->svc->validateOperator('date', 'IN'));
    }

    public function testValidateOperatorCaseInsensitive(): void
    {
        $this->assertTrue($this->svc->validateOperator('string', 'like'));
        $this->assertTrue($this->svc->validateOperator('integer', 'is null'));
    }
}

/**
 * Test subclass that bypasses the DB-connected constructor.
 */
class TestableMetadataService extends ReportMetadataService
{
    public function __construct()
    {
        // Skip parent — avoid model instantiation which triggers DB connect
    }
}
