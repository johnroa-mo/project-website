<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $url): void { header("Location: $url"); exit; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_verify(?string $token): void {
    if (!$token || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(419); die("Invalid CSRF token");
    }
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!current_user()) redirect(base_url('login.php'));
}

function require_role(array $roles): void {
    require_login();
    $role = current_user()['role_name'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        die("Access denied. Insufficient permissions.");
    }
}

function is_admin(): bool { return (current_user()['role_name'] ?? '') === 'Administrator'; }
function is_staff(): bool { return in_array(current_user()['role_name'] ?? '', ['Administrator','Pharmacist'], true); }

function base_url(string $path = ''): string {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    // If called from a subfolder (e.g. /medicines/index.php), fall back to project root
    if (strpos($base, '/admin') !== false || strpos($base, '/medicines') !== false ||
        strpos($base, '/inventory') !== false || strpos($base, '/suppliers') !== false ||
        strpos($base, '/reports') !== false || strpos($base, '/notifications') !== false) {
        $base = dirname($base);
    }
    return $base . '/' . ltrim($path, '/');
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type'=>$type,'msg'=>$msg]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function log_activity(string $action, ?string $entity = null, ?int $entityId = null, ?string $desc = null): void {
    try {
        $st = db()->prepare("INSERT INTO activity_logs (user_id, action, entity, entity_id, description, ip_address) VALUES (?,?,?,?,?,?)");
        $st->execute([current_user()['id'] ?? null, $action, $entity, $entityId, $desc, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {}
}

function notify(?int $userId, string $type, string $title, string $msg, ?string $link = null): void {
    try {
        $st = db()->prepare("INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)");
        $st->execute([$userId, $type, $title, $msg, $link]);
    } catch (Throwable $e) {}
}

/** Recompute quantity_available for a medicine from active non-expired batches. */
function refresh_medicine_stock(int $medicineId): void {
    $st = db()->prepare("
        UPDATE medicines m
        SET m.min_stock_level = m.min_stock_level
        WHERE m.id = ?
    ");
    // quantity is not stored on medicines; we derive from batches. Trigger below.
    db()->prepare("
        UPDATE medicine_batches
        SET status = CASE
            WHEN quantity_available <= 0 THEN 'depleted'
            WHEN expiry_date < CURDATE() THEN 'expired'
            ELSE 'active' END
        WHERE medicine_id = ?
    ")->execute([$medicineId]);
}

function medicine_total_stock(int $medicineId): int {
    $st = db()->prepare("SELECT COALESCE(SUM(quantity_available),0) FROM medicine_batches WHERE medicine_id=? AND status='active' AND expiry_date >= CURDATE()");
    $st->execute([$medicineId]);
    return (int)$st->fetchColumn();
}

function generate_code(string $prefix): string {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}