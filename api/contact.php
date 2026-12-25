<?php
declare(strict_types=1);

/**
 * Public contact-form endpoint.
 * POST /api/contact.php  (JSON body or normal form POST)
 * Returns JSON: {"ok":true|false,"message":"...","errors":{...}}
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function sd_api_json(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
    header('Allow: POST');
    sd_api_json(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

try {
    $contentType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));

    if ($contentType === 'application/json') {
        $raw = file_get_contents('php://input');
        $input = json_decode((string)$raw, true);
        if (!is_array($input)) {
            sd_api_json(400, ['ok' => false, 'message' => 'Invalid request data.']);
        }
    } else {
        $input = $_POST;
    }

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

    $result = \Sd\ContactService::submit($input, $ip, $userAgent);

    $status = (int)($result['status'] ?? 200);
    unset($result['status']);
    sd_api_json($status, $result);
} catch (\Throwable $e) {
    error_log('[SD contact] ' . $e->getMessage());
    sd_api_json(500, [
        'ok' => false,
        'message' => 'Could not send your message right now. Please try again or email us directly.',
    ]);
}
