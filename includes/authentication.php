<?php
require_once __DIR__ . '/bootstrap.php';

function authenticate_credentials(string $identifier, string $password): array
{
    $identifier = trim($identifier);
    $mobile = norm_mobile($identifier);
    $sql = 'SELECT u.*, r.code AS role, (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS locked
            FROM users u JOIN roles r ON r.id = u.role_id WHERE ';
    $account = $mobile
        ? row($sql . 'u.mobile = ?', [$mobile])
        : row($sql . 'u.email = ?', [mb_strtolower($identifier)]);

    if (!$account) {
        return ['status' => 'not_found', 'user' => null];
    }
    if ($account['locked']) {
        return ['status' => 'locked', 'user' => $account];
    }
    if (!password_verify(trim($password), $account['password_hash'])) {
        return ['status' => 'wrong_password', 'user' => $account];
    }
    if ($account['role'] === 'resident' && !$account['mobile_verified_at']) {
        return ['status' => 'unverified', 'user' => $account];
    }
    if (!$account['is_active']) {
        return ['status' => 'pending', 'user' => $account];
    }
    return ['status' => 'authenticated', 'user' => $account];
}
