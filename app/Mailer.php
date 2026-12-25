<?php
declare(strict_types=1);

namespace Sd;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    /**
     * SMTP is used only when enabled and the basic fields are present.
     */
    public static function isEnabled(): bool
    {
        $c = \sd_config()['smtp'];
        return !empty($c['enabled'])
            && trim((string)($c['host'] ?? '')) !== ''
            && trim((string)($c['from_email'] ?? '')) !== ''
            && trim((string)($c['to_email'] ?? '')) !== '';
    }

    /**
     * Send the new-enquiry notification to the site owner.
     *
     * @param array{name:string,email:string,phone:string,service:string,message:string} $data
     * @return array{0:bool,1:string} [sent, error message]
     */
    public static function sendInquiry(array $data): array
    {
        if (!self::isEnabled()) {
            return [false, 'SMTP is disabled or not configured.'];
        }

        $c = \sd_config()['smtp'];

        require_once SD_ROOT . '/lib/PHPMailer/src/Exception.php';
        require_once SD_ROOT . '/lib/PHPMailer/src/PHPMailer.php';
        require_once SD_ROOT . '/lib/PHPMailer/src/SMTP.php';

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->Host = trim((string)$c['host']);
            $mail->Port = (int)($c['port'] ?? 465);
            $mail->Timeout = (int)($c['timeout'] ?? 15);

            $secure = strtolower(trim((string)($c['secure'] ?? '')));
            if ($secure === 'ssl' || $secure === 'smtps') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($secure === 'tls' || $secure === 'starttls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }

            $user = trim((string)($c['user'] ?? ''));
            if ($user !== '') {
                $mail->SMTPAuth = true;
                $mail->Username = $user;
                $mail->Password = (string)($c['pass'] ?? '');
            } else {
                $mail->SMTPAuth = false;
            }

            $mail->setFrom(trim((string)$c['from_email']), (string)($c['from_name'] ?? ''));
            foreach (explode(',', (string)$c['to_email']) as $address) {
                $address = trim($address);
                if ($address !== '') {
                    $mail->addAddress($address, (string)($c['to_name'] ?? ''));
                }
            }

            if ($data['email'] !== '' && filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($data['email'], str_replace(["\r", "\n"], ' ', $data['name']));
            }

            $mail->isHTML(true);
            $mail->Subject = 'New enquiry from ' . str_replace(["\r", "\n"], ' ', $data['name']) . ' - ' . (string)(\sd_config()['site']['name'] ?? 'Website');
            $mail->Body = self::htmlBody($data);
            $mail->AltBody = self::textBody($data);

            $mail->send();
            return [true, ''];
        } catch (MailException $e) {
            return [false, 'Mailer: ' . $e->getMessage()];
        } catch (\Throwable $e) {
            return [false, 'Mail error: ' . $e->getMessage()];
        }
    }

    private static function htmlBody(array $data): string
    {
        $site = (string)(\sd_config()['site']['name'] ?? 'Website');
        $rows = [
            'Name' => $data['name'],
            'Email' => $data['email'],
            'Phone' => $data['phone'] !== '' ? $data['phone'] : '-',
            'Service' => $data['service'] !== '' ? $data['service'] : '-',
            'Received' => date('d M Y, h:i A'),
        ];

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>New enquiry</title></head>';
        $html .= '<body style="margin:0;padding:24px;background:#f4f1ea;color:#141414;font-family:Arial,Helvetica,sans-serif;">';
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:14px;padding:28px;">';
        $html .= '<tr><td><h1 style="margin:0 0 4px;font-size:22px;line-height:1.2;">New website enquiry</h1>';
        $html .= '<p style="margin:0 0 22px;color:#6f6a62;font-size:14px;">' . \sd_h($site) . '</p>';
        $html .= '<table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="font-size:15px;line-height:1.45;">';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td style="width:110px;color:#6f6a62;vertical-align:top;">' . \sd_h($label) . '</td><td style="font-weight:bold;">' . \sd_h($value) . '</td></tr>';
        }
        $html .= '</table>';
        $html .= '<div style="margin-top:20px;padding-top:18px;border-top:1px solid #e5e0d5;font-size:15px;line-height:1.55;">';
        $html .= '<div style="color:#6f6a62;margin-bottom:6px;">Message</div>';
        $html .= nl2br(\sd_h($data['message']));
        $html .= '</div></td></tr></table></body></html>';

        return $html;
    }

    private static function textBody(array $data): string
    {
        $lines = [
            'New website enquiry',
            '-------------------',
            'Name: ' . $data['name'],
            'Email: ' . $data['email'],
            'Phone: ' . ($data['phone'] !== '' ? $data['phone'] : '-'),
            'Service: ' . ($data['service'] !== '' ? $data['service'] : '-'),
            '',
            'Message:',
            $data['message'],
        ];

        return implode("\r\n", $lines);
    }
}
