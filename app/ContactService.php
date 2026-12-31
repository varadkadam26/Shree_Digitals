<?php
declare(strict_types=1);

namespace Sd;

final class ContactService
{
    public const SERVICES = ['Safety Poster', 'Quality Poster', 'EHS Digital Board', 'Sunboard', 'Star Flex', 'Star Flex with Metal Frame', 'Photo Frame Safety Poster'];

    /**
     * Validate, store and (optionally) email a website enquiry.
     *
     * @param array<string,mixed> $input Raw decoded request data.
     * @return array{ok:bool,status:int,message:string,errors?:array<string,string>}
     */
    public static function submit(array $input, string $ip, string $userAgent): array
    {
        // Honeypot: bots fill hidden fields. Pretend success and store nothing.
        if (trim((string)($input['website'] ?? '')) !== '') {
            return self::success();
        }

        $errors = [];

        $name = self::cleanLine((string)($input['name'] ?? ''));
        if (self::len($name) < 2 || self::len($name) > 100) {
            $errors['name'] = 'Enter your name (2 to 100 characters).';
        }

        $email = trim((string)($input['email'] ?? ''));
        if ($email === '' || self::len($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        $phone = self::cleanLine((string)($input['phone'] ?? ''));
        if ($phone !== '') {
            $digits = preg_replace('/\D+/', '', $phone) ?? '';
            if (self::len($phone) > 30 || !preg_match('/^[0-9+()\-.\s]+$/', $phone) || strlen($digits) < 7 || strlen($digits) > 15) {
                $errors['phone'] = 'Enter a valid phone number, or leave it empty.';
            }
        }

        $service = self::cleanLine((string)($input['service'] ?? ''));
        if ($service !== '' && !in_array($service, self::SERVICES, true)) {
            $errors['service'] = 'Choose a valid service.';
        }

        $message = self::cleanMessage((string)($input['message'] ?? ''));
        if (self::len($message) < 10 || self::len($message) > 3000) {
            $errors['message'] = 'Enter a message between 10 and 3000 characters.';
        }

        if ($errors !== []) {
            return [
                'ok' => false,
                'status' => 422,
                'message' => 'Please check the form and try again.',
                'errors' => $errors,
            ];
        }

        $pdo = Database::pdo();

        // Simple rate limit: max N stored enquiries per IP inside the window.
        $security = \sd_config()['security'];
        $max = max(1, (int)($security['rate_limit_max'] ?? 5));
        $window = max(1, (int)($security['rate_limit_window'] ?? 15));
        $now = new \DateTimeImmutable('now');
        $since = $now->modify('-' . $window . ' minutes')->format('Y-m-d H:i:s');

        $rate = $pdo->prepare('SELECT COUNT(*) FROM inquiries WHERE ip_address = ? AND created_at >= ?');
        $rate->execute([$ip, $since]);
        if ((int)$rate->fetchColumn() >= $max) {
            return [
                'ok' => false,
                'status' => 429,
                'message' => 'Too many messages from this connection. Please try again in a few minutes.',
            ];
        }

        $createdAt = $now->format('Y-m-d H:i:s');
        $agent = self::cut($userAgent, 255);

        $stmt = $pdo->prepare(
            'INSERT INTO inquiries (name, email, phone, service, message, status, mail_sent, mail_error, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $name,
            $email,
            $phone,
            $service,
            $message,
            'new',
            '',
            self::cut($ip, 45),
            $agent,
            $createdAt,
        ]);
        $id = (int)$pdo->lastInsertId();

        // Send the SMTP notification. A mail failure must not lose the enquiry.
        [$sent, $mailError] = Mailer::sendInquiry([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'service' => $service,
            'message' => $message,
        ]);

        if ($sent) {
            $update = $pdo->prepare('UPDATE inquiries SET mail_sent = 1, mail_error = ? WHERE id = ?');
            $update->execute(['', $id]);
        } else {
            $mailError = self::cut($mailError !== '' ? $mailError : 'Unknown mail error.', 255);
            $update = $pdo->prepare('UPDATE inquiries SET mail_sent = 0, mail_error = ? WHERE id = ?');
            $update->execute([$mailError, $id]);
            if (Mailer::isEnabled()) {
                error_log('[SD mail] enquiry #' . $id . ' mail not sent: ' . $mailError);
            }
        }

        return self::success();
    }

    private static function success(): array
    {
        return [
            'ok' => true,
            'status' => 200,
            'message' => 'Thank you for reaching out. We will get back to you soon.',
        ];
    }

    private static function cleanLine(string $value): string
    {
        $value = str_replace(["\r", "\n", "\t"], ' ', $value);
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = preg_replace('/\s{2,}/u', ' ', $value) ?? '';
        return trim($value);
    }

    private static function cleanMessage(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $value) ?? '';
        return trim($value);
    }

    private static function len(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private static function cut(string $value, int $max): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
    }
}
