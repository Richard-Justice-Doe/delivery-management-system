<?php
require_once __DIR__ . '/db.php';

const STATUSES = ['pending', 'picked_up', 'in_transit', 'delivered', 'failed'];

const STATUS_LABELS = [
    'pending'    => 'Pending',
    'picked_up'  => 'Picked up',
    'in_transit' => 'In transit',
    'delivered'  => 'Delivered',
    'failed'     => 'Failed',
];

const PACKAGE_SIZES = ['Small', 'Medium', 'Large', 'Extra Large'];

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = rtrim($scriptDir, '/');
    if ($base === '' || $base === '\\') {
        $base = '';
    }
    $path = ltrim($path, '/');
    return ($path === '') ? ($base === '' ? '/' : $base . '/') : $base . '/' . $path;
}

function redirect(string $path): void
{
    header('Location: ' . app_url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        exit('Invalid request token. Please go back and try again.');
    }
}

function generate_tracking_id(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $rand = '';
        for ($i = 0; $i < 4; $i++) {
            $rand .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $id = 'SR-' . date('Ymd') . '-' . $rand;
        $stmt = db()->prepare('SELECT id FROM deliveries WHERE tracking_id = :tid LIMIT 1');
        $stmt->execute([':tid' => $id]);
    } while ($stmt->fetch());

    return $id;
}

function generate_driver_token(): string
{
    do {
        $token = bin2hex(random_bytes(32));
        $stmt = db()->prepare('SELECT id FROM deliveries WHERE driver_token = :t LIMIT 1');
        $stmt->execute([':t' => $token]);
    } while ($stmt->fetch());

    return $token;
}

function status_label(string $status): string
{
    return STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function allowed_next_statuses(string $current): array
{
    return match ($current) {
        'pending'    => ['picked_up', 'failed'],
        'picked_up'  => ['in_transit', 'failed'],
        'in_transit' => ['delivered', 'failed'],
        'failed'     => ['pending'],
        default      => [],
    };
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $stmt = db()->prepare('SELECT id, username, full_name, email, role FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $_SESSION['return_to'] = $_SERVER['REQUEST_URI'] ?? app_url('dashboard.php');
        redirect('login.php');
    }
    return $user;
}

function post_string(string $key, int $max = 255): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    $len = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    if ($len > $max) {
        $value = function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }
    return $value;
}

function log_status_change(int $deliveryId, string $status, ?string $location = null, ?string $notes = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO status_history (delivery_id, status, location, notes)
         VALUES (:id, :status, :location, :notes)'
    );
    $stmt->execute([
        ':id'       => $deliveryId,
        ':status'   => $status,
        ':location' => $location !== '' ? $location : null,
        ':notes'    => $notes !== '' ? $notes : null,
    ]);
}

function get_delivery_by_tracking(string $trackingId): ?array
{
    $sql = 'SELECT d.*, dr.name AS driver_name, dr.phone AS driver_phone, dr.vehicle_info
            FROM deliveries d
            LEFT JOIN drivers dr ON dr.id = d.driver_id
            WHERE d.tracking_id = :tid
            LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([':tid' => strtoupper(trim($trackingId))]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_delivery_by_id(int $id): ?array
{
    $sql = 'SELECT d.*, dr.name AS driver_name, dr.phone AS driver_phone, dr.vehicle_info, dr.email AS driver_email
            FROM deliveries d
            LEFT JOIN drivers dr ON dr.id = d.driver_id
            WHERE d.id = :id
            LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_status_history(int $deliveryId): array
{
    $stmt = db()->prepare(
        'SELECT status, location, notes, created_at
         FROM status_history
         WHERE delivery_id = :id
         ORDER BY created_at ASC, id ASC'
    );
    $stmt->execute([':id' => $deliveryId]);
    return $stmt->fetchAll();
}

function active_drivers(): array
{
    return db()->query(
        'SELECT id, name, phone, vehicle_info FROM drivers WHERE active_status = 1 ORDER BY name'
    )->fetchAll();
}

function all_drivers(): array
{
    return db()->query(
        'SELECT * FROM drivers ORDER BY active_status DESC, name'
    )->fetchAll();
}

function emailjs_configured(): bool
{
    return EMAILJS_PUBLIC_KEY !== 'YOUR_EMAILJS_PUBLIC_KEY'
        && EMAILJS_SERVICE_ID !== 'YOUR_EMAILJS_SERVICE_ID';
}

function emailjs_config_json(): string
{
    return json_encode([
        'publicKey'            => EMAILJS_PUBLIC_KEY,
        'serviceId'            => EMAILJS_SERVICE_ID,
        'templateConfirmation' => EMAILJS_TEMPLATE_CONFIRMATION,
        'templateStatus'       => EMAILJS_TEMPLATE_STATUS,
        'configured'           => emailjs_configured(),
        'fromName'             => APP_NAME,
    ], JSON_UNESCAPED_SLASHES);
}
