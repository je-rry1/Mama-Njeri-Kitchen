<?php
/**
 * Database connection (PDO) and shared helper functions.
 */
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        // DB_DSN environment variable is only used for automated testing.
        $dsn = getenv('DB_DSN') ?: sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** True when the request came from JavaScript fetch(). */
function is_ajax(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/**
 * Sends the result back: JSON for fetch() requests, or a simple HTML page
 * for normal form posts (when JavaScript is disabled).
 */
function respond(bool $success, string $message, array $extra = [], int $status = 200): void
{
    http_response_code($status);
    if (is_ajax()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $success, 'message' => $message] + $extra);
    } else {
        $title = $success ? 'Thank you!' : 'Please check your details';
        $list = '';
        if (!empty($extra['errors'])) {
            $list = '<ul><li>' . implode('</li><li>', array_map('e', $extra['errors'])) . '</li></ul>';
        }
        $ref = isset($extra['reference']) ? '<p>Your reference: <strong>' . e($extra['reference']) . '</strong></p>' : '';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
           . '<title>' . $title . ' | Savanna Grill</title><link rel="stylesheet" href="../css/style.css"></head>'
           . '<body style="background:#fbf6f0;display:grid;place-items:center;min-height:100vh;padding:20px">'
           . '<div class="reservation-form" style="max-width:520px"><h2 class="section-title">' . $title . '</h2>'
           . '<p>' . e($message) . '</p>' . $ref . $list
           . '<p style="margin-top:20px"><a class="btn btn-primary" href="../html/index.html">Back to website</a></p></div></body></html>';
    }
    exit;
}

/** Escape output for HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Read and trim a POST field. */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}
