<?php

namespace Modules\Master\Controllers;

use App\Controllers\BaseController;

class InstallerController extends BaseController
{
    protected $table = 'tbl_installer';

    private function requireAdmin(): bool
    {
        return auth()->user()->inGroup('superadmin', 'manager');
    }

    private function jsonOk(string $message, array $extra = []): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON(array_merge([
            'error'            => 'No',
            'message'          => $message,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ], $extra));
    }

    private function jsonErr(string $message): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response->setJSON([
            'error'            => 'Yes',
            'message'          => $message,
            'csrf_token_name'  => csrf_token(),
            'csrf_token_value' => csrf_hash(),
        ]);
    }

    // ─── Generate unique URL ─────────────────────────────

    public function generateUrl()
    {
        if (!$this->requireAdmin()) return $this->jsonErr('Access denied.');

        $id  = (int) $this->request->getPost('id');
        $row = $this->db->table($this->table)->where('id', $id)->get()->getRowArray();

        if (!$row) return $this->jsonErr('Installer not found.');

        $accNo   = trim((string) ($row['accreditation_no'] ?? ''));
        $version = ((int) ($row['url_version'] ?? 0)) + 1;

        // Build unique token: accreditation-version-random
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $accNo));
        if ($slug === '') $slug = 'inst' . $id;
        $token = $slug . '-v' . $version . '-' . bin2hex(random_bytes(6));

        // Ensure uniqueness
        while ($this->db->table($this->table)->where('unique_url', $token)->where('id !=', $id)->countAllResults() > 0) {
            $token = $slug . '-v' . $version . '-' . bin2hex(random_bytes(6));
        }

        $this->db->table($this->table)->where('id', $id)->update([
            'unique_url'       => $token,
            'url_version'      => $version,
            'url_status'       => 'active',
            'url_generated_at' => date('Y-m-d H:i:s'),
            'url_revoked_at'   => null,
        ]);

        $fullUrl = site_url('job-schedule/' . $token);

        return $this->jsonOk('URL generated successfully.', [
            'unique_url' => $token,
            'full_url'   => $fullUrl,
            'version'    => $version,
        ]);
    }

    // ─── Revoke URL ──────────────────────────────────────

    public function revokeUrl()
    {
        if (!$this->requireAdmin()) return $this->jsonErr('Access denied.');

        $id  = (int) $this->request->getPost('id');
        $row = $this->db->table($this->table)->where('id', $id)->get()->getRowArray();

        if (!$row) return $this->jsonErr('Installer not found.');

        if (empty($row['unique_url'])) {
            return $this->jsonErr('No URL exists for this installer.');
        }

        $this->db->table($this->table)->where('id', $id)->update([
            'url_status'     => 'revoked',
            'url_revoked_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->jsonOk('URL revoked successfully. The installer can no longer access the job scheduler.');
    }

    // ─── Share URL via Email / SMS / Both ────────────────

    public function shareUrl()
    {
        if (!$this->requireAdmin()) return $this->jsonErr('Access denied.');

        $id   = (int) $this->request->getPost('id');
        $mode = strtolower(trim((string) $this->request->getPost('mode'))); // email|sms|both

        if (!in_array($mode, ['email', 'sms', 'both'])) {
            return $this->jsonErr('Invalid share mode. Use email, sms, or both.');
        }

        $row = $this->db->table($this->table)->where('id', $id)->get()->getRowArray();
        if (!$row) return $this->jsonErr('Installer not found.');

        if (empty($row['unique_url']) || ($row['url_status'] ?? '') !== 'active') {
            return $this->jsonErr('URL is not active. Generate or reactivate it first.');
        }

        $fullUrl   = site_url('job-schedule/' . $row['unique_url']);
        $name      = trim(($row['alias_name'] ?? '') ?: ($row['first_name'] . ' ' . $row['last_name']));
        $email     = trim((string) ($row['email'] ?? ''));
        $phone     = trim((string) ($row['contact_number'] ?? ''));
        $appName   = esc($this->data['appConfig']->company_name ?? 'LMS');
        $sent      = [];
        $errors    = [];

        // ── Email ──
        if (in_array($mode, ['email', 'both'])) {
            if ($email === '') {
                $errors[] = 'No email address on file.';
            } else {
                try {
                    $mailer = new \App\Services\PhpMailerService();
                    $mailer->send([
                        'to'      => [['email' => $email, 'name' => $name]],
                        'subject' => 'Your Job Scheduler Access Link',
                        'body'    => $this->buildShareEmailBody($name, $fullUrl, $appName),
                        'isHTML'  => true,
                    ]);
                    $sent[] = 'email';
                } catch (\Throwable $e) {
                    log_message('error', 'Installer URL share email failed: ' . $e->getMessage());
                    $errors[] = 'Email send failed.';
                }
            }
        }

        // ── SMS ──
        if (in_array($mode, ['sms', 'both'])) {
            if ($phone === '') {
                $errors[] = 'No phone number on file.';
            } else {
                try {
                    $sms = new \App\Services\SMSService();
                    $sms->send([
                        'to'      => $phone,
                        'message' => "Hi {$name}, here is your job scheduler link: {$fullUrl} — {$appName}",
                    ]);
                    $sent[] = 'sms';
                } catch (\Throwable $e) {
                    log_message('error', 'Installer URL share SMS failed: ' . $e->getMessage());
                    $errors[] = 'SMS send failed.';
                }
            }
        }

        // Update shared timestamp
        if (!empty($sent)) {
            $this->db->table($this->table)->where('id', $id)->update([
                'url_shared_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if (empty($sent)) {
            return $this->jsonErr('Sharing failed: ' . implode(' ', $errors));
        }

        $msg = 'URL shared via ' . implode(' & ', $sent) . '.';
        if (!empty($errors)) $msg .= ' Note: ' . implode(' ', $errors);

        return $this->jsonOk($msg);
    }

    // ─── Get installer detail (for share modal) ─────────

    public function detail()
    {
        $id  = (int) $this->request->getGet('id');
        $row = $this->db->table($this->table)->where('id', $id)->get()->getRowArray();

        if (!$row) {
            return $this->response->setJSON(['error' => 'Yes', 'message' => 'Not found.']);
        }

        return $this->response->setJSON([
            'error' => 'No',
            'data'  => [
                'id'               => (int) $row['id'],
                'alias_name'       => $row['alias_name'],
                'email'            => $row['email'],
                'contact_number'   => $row['contact_number'],
                'accreditation_no' => $row['accreditation_no'],
                'unique_url'       => $row['unique_url'],
                'url_status'       => $row['url_status'] ?? '',
                'url_version'      => (int) ($row['url_version'] ?? 0),
                'full_url'         => !empty($row['unique_url']) ? site_url('job-schedule/' . $row['unique_url']) : '',
            ],
        ]);
    }

    // ─── Dashboard widget: expiring licenses ─────────────

    public function expiringLicenses()
    {
        $rows = $this->db->table($this->table)
            ->select('id, alias_name, accreditation_no, license_no, license_expiry_date, email, contact_number')
            ->where('status', 1)
            ->where('license_expiry_date IS NOT NULL', null, false)
            ->where('license_expiry_date <=', date('Y-m-d', strtotime('+30 days')))
            ->where('license_expiry_date >=', date('Y-m-d', strtotime('-7 days'))) // include recently expired (up to 7 days)
            ->orderBy('license_expiry_date', 'ASC')
            ->get()->getResultArray();

        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $expiry = $r['license_expiry_date'];
            $diff   = (int) ((strtotime($expiry) - strtotime($today)) / 86400);
            $r['days_remaining'] = $diff;
            $r['is_expired']     = $diff < 0;
        }
        unset($r);

        return $this->response->setJSON(['error' => 'No', 'data' => $rows]);
    }

    // ─── Helpers ─────────────────────────────────────────

    private function buildShareEmailBody(string $name, string $url, string $appName): string
    {
        return <<<HTML
        <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;">
            <h2 style="color:#1e293b;margin-bottom:8px;">Job Scheduler Access</h2>
            <p style="color:#475569;font-size:14px;line-height:1.6;">
                Hi <strong>{$name}</strong>,
            </p>
            <p style="color:#475569;font-size:14px;line-height:1.6;">
                You have been granted access to the job scheduler. Use the link below to view and manage your scheduled installations.
            </p>
            <p style="text-align:center;margin:28px 0;">
                <a href="{$url}" style="display:inline-block;padding:12px 32px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">
                    Open Job Scheduler
                </a>
            </p>
            <p style="color:#94a3b8;font-size:12px;line-height:1.5;">
                If the button doesn't work, copy and paste this URL into your browser:<br>
                <a href="{$url}" style="color:#4f46e5;">{$url}</a>
            </p>
            <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">
            <p style="color:#cbd5e1;font-size:11px;">This is an automated message from {$appName}.</p>
        </div>
        HTML;
    }
}
