<?php
/**
 * Core Helper Functions
 * Community Resource Manager System
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

require_once __DIR__ . '/db.php';

// ── Language ─────────────────────────────────────────────────────────────────
function getLang(): array {
    $lang = $_SESSION['lang'] ?? 'en';
    static $strings = [];
    if (empty($strings[$lang])) {
        $file = __DIR__ . "/lang/{$lang}.php";
        $strings[$lang] = file_exists($file) ? require $file : require __DIR__ . '/lang/en.php';
    }
    return $strings[$lang];
}

function t(string $key, string $fallback = ''): string {
    $lang = getLang();
    return htmlspecialchars($lang[$key] ?? $fallback ?: $key, ENT_QUOTES, 'UTF-8');
}

function setLang(string $lang): void {
    $allowed = ['en', 'sw'];
    $_SESSION['lang'] = in_array($lang, $allowed) ? $lang : 'en';
    // Persist in DB if logged in
    if (!empty($_SESSION['user_id'])) {
        $pdo = getDB();
        $stmt = $pdo->prepare('UPDATE users SET language=? WHERE id=?');
        $stmt->execute([$_SESSION['lang'], $_SESSION['user_id']]);
    }
}

// ── CSRF ──────────────────────────────────────────────────────────────────────
function generateCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . generateCsrf() . '">';
}

// ── Auth helpers ──────────────────────────────────────────────────────────────
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function requireLogin(string $redirect = '/login.php'): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . ltrim($redirect, '/'));
        exit;
    }
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . 'dashboard.php');
        exit;
    }
}

function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['lang']      = $user['language'];
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'],
            $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

// ── Flash messages ────────────────────────────────────────────────────────────
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function showFlash(): void {
    $flash = getFlash();
    if ($flash) {
        $cls = $flash['type'] === 'success' ? 'alert-success'
             : ($flash['type'] === 'error'   ? 'alert-danger'
             : ($flash['type'] === 'warning' ? 'alert-warning' : 'alert-info'));
        echo '<div class="alert ' . $cls . ' alert-dismissible">'
           . '<button class="alert-close" onclick="this.parentElement.remove()">×</button>'
           . htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8')
           . '</div>';
    }
}

// ── Validation ────────────────────────────────────────────────────────────────
function validateEmail(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassword(string $pwd): bool {
    return strlen($pwd) >= 8
        && preg_match('/[A-Z]/', $pwd)
        && preg_match('/[a-z]/', $pwd)
        && preg_match('/[0-9]/', $pwd)
        && preg_match('/[\W_]/', $pwd);
}

function validatePhone(string $phone): bool {
    return (bool) preg_match('/^[+0-9\s\-]{7,20}$/', trim($phone));
}

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function clean(string $val): string {
    return trim(strip_tags($val));
}

// ── Format helpers ────────────────────────────────────────────────────────────
function formatMoney(float $amount): string {
    return 'KES ' . number_format($amount, 2);
}

function formatDate(string $date, string $format = 'd M Y'): string {
    if (!$date || $date === '0000-00-00') return '—';
    return date($format, strtotime($date));
}

function statusBadge(string $status): string {
    $map = [
        'pending'   => 'badge-warning',
        'approved'  => 'badge-success',
        'rejected'  => 'badge-danger',
        'completed' => 'badge-info',
        'cancelled' => 'badge-secondary',
        'active'    => 'badge-success',
        'inactive'  => 'badge-secondary',
        'paid'      => 'badge-success',
        'overdue'   => 'badge-danger',
        'available' => 'badge-success',
        'unavailable' => 'badge-danger',
        'suspended' => 'badge-danger',
    ];
    $cls = $map[$status] ?? 'badge-secondary';
    $lang = getLang();
    $label = $lang[$status] ?? ucfirst($status);
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($label) . '</span>';
}

function pluralize(int $n, string $singular, string $plural): string {
    return $n === 1 ? $singular : $plural;
}

// ── Notifications ─────────────────────────────────────────────────────────────
function createNotification(int $userId, string $typeKey, string $msgEn, string $msgSw, ?int $bookingId = null): void {
    $pdo = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, type, message_en, message_sw, booking_id)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $typeKey, $msgEn, $msgSw, $bookingId]);
}

function countUnreadNotifications(int $userId): int {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

// ── Booking helpers ───────────────────────────────────────────────────────────
function calcBookingCost(float $costPerDay, string $startDate, string $endDate, int $qty = 1): float {
    $days = max(1, (strtotime($endDate) - strtotime($startDate)) / 86400);
    return round($costPerDay * $days * $qty, 2);
}

function calcOverdue(?string $returnedDate, string $endDate, float $overduePerDay, int $qty = 1): float {
    $returned = $returnedDate ?? date('Y-m-d');
    if (strtotime($returned) <= strtotime($endDate)) return 0.0;
    $days = (strtotime($returned) - strtotime($endDate)) / 86400;
    return round($overduePerDay * $days * $qty, 2);
}

function checkResourceConflict(int $resourceId, string $start, string $end, ?int $excludeBookingId = null): int {
    $pdo = getDB();
    $sql = 'SELECT COUNT(*) FROM bookings
            WHERE resource_id=? AND status IN (\'pending\',\'approved\')
            AND start_date <= ? AND end_date >= ?';
    $params = [$resourceId, $end, $start];
    if ($excludeBookingId) {
        $sql .= ' AND id != ?';
        $params[] = $excludeBookingId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

// ── Activity log ──────────────────────────────────────────────────────────────
function logActivity(?int $userId, string $action, string $details = ''): void {
    $pdo = getDB();
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $pdo->prepare('INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?,?,?,?)')
        ->execute([$userId, $action, $details, $ip]);
}

// ── Upload helper ─────────────────────────────────────────────────────────────
function uploadImage(array $file, string $folder = 'uploads'): ?string {
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null;
    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = uniqid('img_', true) . '.' . $ext;
    $dest = UPLOAD_PATH . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) return $name;
    return null;
}

// ── Pagination ────────────────────────────────────────────────────────────────
function paginate(int $total, int $perPage, int $currentPage): array {
    $totalPages = (int) ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    return ['total' => $total, 'per_page' => $perPage, 'current_page' => $currentPage,
            'total_pages' => $totalPages, 'offset' => $offset];
}

function paginationLinks(array $pg, string $baseUrl): string {
    if ($pg['total_pages'] <= 1) return '';
    $html = '<div class="pagination">';
    for ($i = 1; $i <= $pg['total_pages']; $i++) {
        $active = $i === $pg['current_page'] ? ' active' : '';
        $html .= '<a href="' . $baseUrl . '&page=' . $i . '" class="page-link' . $active . '">' . $i . '</a>';
    }
    return $html . '</div>';
}
