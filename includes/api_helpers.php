<?php
function apiRespond(int $status, ?array $payload = null, array $headers = [])
{
    http_response_code($status);
    foreach ($headers as $h) header($h);
    if ($payload !== null) {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function apiBearerToken(): ?string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($h === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) $h = $v;
        }
    }
    return preg_match('/^Bearer\s+([A-Za-z0-9._~+\/=-]{16,256})$/', trim($h), $m) ? $m[1] : null;
}

function apiRequireUser(PDO $pdo): array
{
    $token = apiBearerToken();
    if ($token) {
        $stmt = $pdo->prepare(
            'SELECT id, name, role FROM users
             WHERE api_token_hash = ? AND token_expires_at > NOW()'
        );
        $stmt->execute([hash('sha256', $token)]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($u) return $u;
    }
    apiRespond(401, ['error' => 'Token tidak valid atau kedaluwarsa.'], ['WWW-Authenticate: Bearer']);
}

function apiReadJson(): array
{
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        apiRespond(415, ['error' => 'Content-Type harus application/json.']);
    }
    $raw = file_get_contents('php://input', false, null, 0, 65537);
    if (strlen($raw) > 65536) apiRespond(413, ['error' => 'Body terlalu besar.']);

    $data = json_decode($raw, true);
    if (!is_array($data)) apiRespond(400, ['error' => 'Body bukan JSON yang valid.']);
    return $data;
}

function apiScalar($v)
{
    return (is_scalar($v) || $v === null) ? $v : '';
}