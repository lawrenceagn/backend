<?php
require __DIR__ . '/cors.php';
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['success' => false, 'message' => 'POST requests only.']);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    respond(400, ['success' => false, 'message' => 'Invalid JSON.']);
}

$email = strtolower(trim($data['email'] ?? ''));
$otp = trim((string)($data['otp'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $otp)) {
    respond(422, ['success' => false, 'message' => 'Enter your email and the 6-digit code.']);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, email_verified, email_otp_hash, email_otp_expires_at
         FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        respond(400, ['success' => false, 'message' => 'Invalid or expired code.']);
    }

    if ((int)$user['email_verified'] === 1) {
        respond(200, ['success' => true, 'message' => 'Email already verified.']);
    }

    $expires = $user['email_otp_expires_at']
        ? new DateTime($user['email_otp_expires_at'], new DateTimeZone('UTC'))
        : null;

    if (
        !$user['email_otp_hash'] ||
        !$expires ||
        $expires < new DateTime('now', new DateTimeZone('UTC')) ||
        !password_verify($otp, $user['email_otp_hash'])
    ) {
        respond(400, ['success' => false, 'message' => 'Invalid or expired code.']);
    }

    $upd = $pdo->prepare(
        'UPDATE users
         SET email_verified = 1, email_otp_hash = NULL, email_otp_expires_at = NULL
         WHERE id = ?'
    );
    $upd->execute([$user['id']]);

    respond(200, ['success' => true, 'message' => 'Email verified. You can now log in.']);
} catch (Throwable $e) {
    error_log('Verify error: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Verification failed. Please try again.']);
}