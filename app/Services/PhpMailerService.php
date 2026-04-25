<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PhpMailerException;
use RuntimeException;

class PhpMailerService
{
    public function send(array $payload): array
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = (string) env('mail.smtp_host');
            $mail->SMTPAuth   = true;
            $mail->Username   = (string) env('mail.smtp_user');
            $mail->Password   = (string) env('mail.smtp_pass');
            $mail->Port       = (int) env('mail.smtp_port', 587);
            $mail->CharSet    = 'UTF-8';

            $crypto = strtolower((string) env('mail.smtp_crypto', 'tls'));
            if ($crypto === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($crypto === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = false;
                $mail->SMTPAutoTLS = false;
            }

            // Optional SMTP debugging
            // $mail->SMTPDebug = 2;

            // From
            $fromEmail = $payload['fromEmail'] ?? env('mail.from_email');
            $fromName  = $payload['fromName']  ?? env('mail.from_name');

            if (empty($fromEmail)) {
                throw new RuntimeException('From email not configured (mail.from_email).');
            }

            $mail->setFrom((string) $fromEmail, (string) $fromName);

            // Reply-To
            if (!empty($payload['replyTo']['email'])) {
                $mail->addReplyTo(
                    (string) $payload['replyTo']['email'],
                    (string) ($payload['replyTo']['name'] ?? '')
                );
            } elseif (env('mail.reply_to_email')) {
                $mail->addReplyTo(
                    (string) env('mail.reply_to_email'),
                    (string) env('mail.reply_to_name')
                );
            }

            // In development, redirect all emails to dev address
            if (env('CI_ENVIRONMENT') === 'development') {
                $devEmail = 'er.abhikum@gmail.com';
                $payload['to']  = [['email' => $devEmail, 'name' => 'Dev Redirect']];
                $payload['cc']  = [];
                $payload['bcc'] = [];
            }

            // Recipients
            $this->addRecipients($mail, 'to',  $payload['to']  ?? null);
            $this->addRecipients($mail, 'cc',  $payload['cc']  ?? []);
            $this->addRecipients($mail, 'bcc', $payload['bcc'] ?? []);

            if (count($mail->getToAddresses()) === 0) {
                throw new RuntimeException('No valid TO recipients found.');
            }

            $subject = (string) ($payload['subject'] ?? '');
            $html    = (string) ($payload['html'] ?? '');
            $text    = (string) ($payload['text'] ?? '');

            if ($subject === '' || ($html === '' && $text === '')) {
                throw new RuntimeException('Email subject/body is empty.');
            }

            $mail->Subject = $subject;

            if ($html !== '') {
                $mail->isHTML(true);
                $mail->Body    = $html;
                $mail->AltBody = $text !== '' ? $text : strip_tags($html);
            } else {
                $mail->isHTML(false);
                $mail->Body = $text;
            }

            // Message-ID
            if (!empty($payload['message_id'])) {
                $mail->MessageID = (string) $payload['message_id'];
            }

            // Custom headers
            if (!empty($payload['headers']) && is_array($payload['headers'])) {
                foreach ($payload['headers'] as $k => $v) {
                    $k = trim((string) $k);
                    if ($k === '') {
                        continue;
                    }
                    $mail->addCustomHeader($k, (string) $v);
                }
            }

            // Attachments
            $this->attachFiles($mail, $payload['attachments'] ?? []);

            $mail->send();

            return [
                'ok'         => true,
                'message_id' => $mail->getLastMessageID() ?: ($payload['message_id'] ?? null),
                'error'      => null,
                'debug'      => null,
            ];
        } catch (PhpMailerException $e) {
            throw new RuntimeException('PHPMailer error: ' . $e->getMessage(), 0, $e);
        } catch (\Throwable $e) {
            throw new RuntimeException('Mail send failed: ' . $e->getMessage(), 0, $e);
        }
    }

    private function addRecipients(PHPMailer $mail, string $type, $value): void
    {
        if (empty($value)) {
            return;
        }

        $list = is_array($value) ? $value : [$value];

        foreach ($list as $item) {
            $email = '';
            $name  = '';

            if (is_string($item)) {
                $email = trim($item);
            } elseif (is_array($item)) {
                $email = trim((string) ($item['email'] ?? ''));
                $name  = trim((string) ($item['name'] ?? ''));
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            if ($type === 'to') {
                $mail->addAddress($email, $name);
            } elseif ($type === 'cc') {
                $mail->addCC($email, $name);
            } elseif ($type === 'bcc') {
                $mail->addBCC($email, $name);
            }
        }
    }

    /**
     * Attach local files or remote URLs.
     *
     * Supported format:
     * [
     *   ['path' => '/local/file.pdf', 'name' => 'file.pdf'],
     *   ['path' => 'https://example.com/file.pdf', 'name' => 'file.pdf'],
     * ]
     */
    private function attachFiles(PHPMailer $mail, array $attachments): void
    {
        foreach ($attachments as $att) {
            if (!is_array($att)) {
                continue;
            }

            $path = trim((string) ($att['path'] ?? ''));
            $name = trim((string) ($att['name'] ?? ''));

            if ($path === '') {
                continue;
            }

            if ($name === '') {
                $name = $this->resolveAttachmentName($path);
            }

            // Remote URL attachment
            if ($this->isRemoteUrl($path)) {
                $content = $this->downloadRemoteFile($path);

                if ($content === '') {
                    throw new RuntimeException('Downloaded remote attachment is empty: ' . $path);
                }

                $mimeType = $this->detectMimeTypeFromName($name);
                $mail->addStringAttachment($content, $name, PHPMailer::ENCODING_BASE64, $mimeType);
                continue;
            }

            // Local file attachment
            if (!is_file($path) || !is_readable($path)) {
                throw new RuntimeException('Could not access file: ' . $path);
            }

            $mail->addAttachment($path, $name);
        }
    }

    private function isRemoteUrl(string $path): bool
    {
        return (bool) filter_var($path, FILTER_VALIDATE_URL);
    }

    private function resolveAttachmentName(string $path): string
    {
        $urlPath = parse_url($path, PHP_URL_PATH);

        if (is_string($urlPath) && $urlPath !== '') {
            $base = basename($urlPath);
            if ($base !== '') {
                return $base;
            }
        }

        return basename($path);
    }

    /**
     * Download remote file content.
     * Uses cURL when available, falls back to file_get_contents.
     */
    private function downloadRemoteFile(string $url): string
    {
        if (function_exists('curl_init')) {
            return $this->downloadRemoteFileByCurl($url);
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 30,
                'follow_location' => 1,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $content = @file_get_contents($url, false, $context);

        if ($content === false) {
            throw new RuntimeException('Could not access remote attachment: ' . $url);
        }

        return $content;
    }

    private function downloadRemoteFileByCurl(string $url): string
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADER         => false,
        ]);

        $content  = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);

        curl_close($ch);

        if ($content === false || $httpCode >= 400) {
            $message = 'Could not access remote attachment: ' . $url;
            if ($error !== '') {
                $message .= ' | ' . $error;
            }
            if ($httpCode > 0) {
                $message .= ' | HTTP ' . $httpCode;
            }
            throw new RuntimeException($message);
        }

        return (string) $content;
    }

    private function detectMimeTypeFromName(string $name): string
    {
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf'  => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'csv'  => 'text/csv',
            'txt'  => 'text/plain',
            'zip'  => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}