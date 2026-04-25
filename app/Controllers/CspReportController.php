<?php

namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Receives Content Security Policy violation reports from browsers.
 * Logs violations for monitoring — no auth required (browser sends these automatically).
 */
class CspReportController extends Controller
{
    public function receive()
    {
        $body = (string) file_get_contents('php://input');

        if ($body === '') {
            return $this->response->setStatusCode(204);
        }

        $report = json_decode($body, true);

        $violation = $report['csp-report'] ?? $report;

        log_message('warning', '[CSP Violation] {directive} blocked {uri} on {page}', [
            'directive' => $violation['violated-directive'] ?? $violation['effectiveDirective'] ?? 'unknown',
            'uri'       => $violation['blocked-uri'] ?? $violation['blockedURL'] ?? 'unknown',
            'page'      => $violation['document-uri'] ?? $violation['documentURL'] ?? 'unknown',
        ]);

        return $this->response->setStatusCode(204);
    }
}
