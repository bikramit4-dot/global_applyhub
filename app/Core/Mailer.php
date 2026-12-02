<?php

declare(strict_types=1);

namespace ApplyHub\Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Email sending via PHPMailer, configured from the website settings table.
 *
 * When SMTP is not configured (local development) messages are written to
 * storage/mail/ instead of being sent, so nothing is lost and nothing leaks.
 */
final class Mailer
{
    private static bool $loaded = false;

    /**
     * Send an HTML email.
     *
     * @param array<int,array{email:string,name?:string}> $to
     */
    public static function send(array $to, string $subject, string $htmlBody, ?string $replyTo = null): bool
    {
        self::loadLibrary();

        $host = trim((string) Setting::get('smtp_host', ''));
        $fromEmail = trim((string) Setting::get('mail_from_email', ''));
        $fromName = trim((string) Setting::get('mail_from_name', (string) Setting::get('company_name', 'Apply Hub')));

        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = 'no-reply@' . self::hostName();
        }

        if ($host === '') {
            return self::writeToDisk($to, $subject, $htmlBody, $fromEmail, $fromName);
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int) Setting::get('smtp_port', 587);
            $mail->SMTPAuth = true;
            $mail->Username = (string) Setting::get('smtp_username', '');
            $mail->Password = (string) Setting::get('smtp_password', '');
            $encryption = strtolower((string) Setting::get('smtp_encryption', 'tls'));
            $mail->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;

            $mail->setFrom($fromEmail, $fromName);
            foreach ($to as $recipient) {
                if (filter_var($recipient['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                    $mail->addAddress($recipient['email'], (string) ($recipient['name'] ?? ''));
                }
            }

            if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyTo);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = self::wrap($htmlBody);
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '</p>'], "\n", $htmlBody)));

            return $mail->send();
        } catch (\Throwable $e) {
            error_log('[ApplyHub] Mail send failed: ' . $e->getMessage());
            self::writeToDisk($to, $subject, $htmlBody, $fromEmail, $fromName, $e->getMessage());
            return false;
        }
    }

    /**
     * Render a template from email_templates with {{placeholder}} replacement.
     *
     * @param array<string,string> $vars
     */
    public static function fromTemplate(string $templateKey, array $vars): ?array
    {
        $template = Database::first(
            'SELECT * FROM email_templates WHERE template_key = :k LIMIT 1',
            ['k' => $templateKey]
        );

        if ($template === null || (int) $template['is_enabled'] !== 1) {
            return null;
        }

        $replace = static function (string $text) use ($vars): string {
            foreach ($vars as $key => $value) {
                $text = str_replace('{{' . $key . '}}', (string) $value, $text);
            }
            return $text;
        };

        return [
            'subject' => $replace((string) $template['subject']),
            'body' => $replace((string) $template['body']),
        ];
    }

    /**
     * Send an admin notification to the configured address.
     *
     * @param array<string,string> $vars
     */
    public static function notifyAdmin(string $templateKey, array $vars): void
    {
        $template = self::fromTemplate($templateKey, $vars);
        if ($template === null) {
            return;
        }

        $adminEmail = (string) Setting::get('admin_notification_email', Setting::get('email', ''));
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        self::send([['email' => $adminEmail]], $template['subject'], $template['body']);
    }

    /**
     * Verify SMTP credentials without sending a real message.
     */
    public static function testConnection(): array
    {
        self::loadLibrary();

        $host = trim((string) Setting::get('smtp_host', ''));
        if ($host === '') {
            return ['ok' => false, 'message' => 'No SMTP host is configured. Emails will be written to storage/mail instead.'];
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int) Setting::get('smtp_port', 587);
            $mail->SMTPAuth = true;
            $mail->Username = (string) Setting::get('smtp_username', '');
            $mail->Password = (string) Setting::get('smtp_password', '');
            $mail->SMTPDebug = SMTP::DEBUG_OFF;
            $mail->Timeout = 10;
            $encryption = strtolower((string) Setting::get('smtp_encryption', 'tls'));
            $mail->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;

            $mail->smtpConnect();
            $mail->smtpClose();

            return ['ok' => true, 'message' => 'Connected to ' . $host . ' successfully.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Connection failed: ' . $e->getMessage()];
        }
    }

    /**
     * @param array<int,array{email:string,name?:string}> $to
     */
    private static function writeToDisk(array $to, string $subject, string $body, string $fromEmail, string $fromName, ?string $note = null): bool
    {
        $dir = STORAGE_PATH . 'mail';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $recipients = implode(', ', array_map(static fn (array $r): string => (string) ($r['email'] ?? ''), $to));
        $content = "To: {$recipients}\nFrom: {$fromName} <{$fromEmail}>\nSubject: {$subject}\nDate: " . date('r') . "\n";
        if ($note !== null) {
            $content .= "Note: {$note}\n";
        }
        $content .= "\n" . $body . "\n";

        return @file_put_contents($dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml', $content) !== false;
    }

    private static function wrap(string $html): string
    {
        if (str_contains($html, '<html')) {
            return $html;
        }

        $name = e((string) Setting::get('company_name', 'Apply Hub Educational Network'));

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . $name . '</title></head>'
            . '<body style="margin:0;padding:0;background:#F5F8FC;font-family:Arial,Helvetica,sans-serif;color:#263445">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F8FC;padding:24px 12px">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-radius:12px;overflow:hidden">'
            . '<tr><td style="background:#123B65;color:#FFFFFF;padding:20px 28px;font-size:18px;font-weight:bold">' . $name . '</td></tr>'
            . '<tr><td style="padding:28px;font-size:15px;line-height:1.6">' . $html . '</td></tr>'
            . '<tr><td style="background:#F5F8FC;padding:16px 28px;font-size:12px;color:#6B7B8C">This message was sent by ' . $name . '.</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    private static function hostName(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return preg_replace('/:\d+$/', '', $host) ?: 'localhost';
    }

    private static function loadLibrary(): void
    {
        if (self::$loaded) {
            return;
        }

        require_once BASE_PATH . 'vendor/phpmailer/Exception.php';
        require_once BASE_PATH . 'vendor/phpmailer/PHPMailer.php';
        require_once BASE_PATH . 'vendor/phpmailer/SMTP.php';

        self::$loaded = true;
    }

    private function __construct()
    {
    }
}
