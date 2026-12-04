<?php
// includes/auth.php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

function attempt_login(string $emailOrUser, string $password): bool {
    $pdo = db();
    $st = $pdo->prepare("
        SELECT u.*, r.role_name
        FROM users u JOIN roles r ON r.id = u.role_id
        WHERE (u.email = ? OR u.username = ?) AND u.is_active = 1
        LIMIT 1
    ");
    $st->execute([$emailOrUser, $emailOrUser]);
    $user = $st->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) return false;

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'         => (int)$user['id'],
        'full_name'  => $user['full_name'],
        'email'      => $user['email'],
        'role_id'    => (int)$user['role_id'],
        'role_name'  => $user['role_name'],
    ];
    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
    log_activity('login', 'user', (int)$user['id'], 'User logged in');
    return true;
}

function logout(): void {
    log_activity('logout', 'user', current_user()['id'] ?? null);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}