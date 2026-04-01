<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/src/Db.php';
require_once __DIR__ . '/src/DatabaseSessionHandler.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);

    try {
        $sessionDb = Db::get();
        if (Db::isPostgres($sessionDb)) {
            $sessionHandler = new DatabaseSessionHandler($sessionDb);
            session_set_save_handler($sessionHandler, true);
        }
    } catch (Throwable $e) {
        error_log('Session handler fallback: ' . $e->getMessage());
    }

    session_start();
}

require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Menu.php';
require_once __DIR__ . '/src/Upload.php';
require_once __DIR__ . '/src/Order.php';
require_once __DIR__ . '/src/User.php';
require_once __DIR__ . '/src/Permission.php';
require_once __DIR__ . '/src/AuditLog.php';
require_once __DIR__ . '/src/Shift.php';
require_once __DIR__ . '/src/PaymentChannel.php';
require_once __DIR__ . '/src/QrisPayment.php';

$db = Db::get();
$Settings = new Settings($db);
$MenuRepo = new Menu($db);
$OrderRepo = new Order($db);
$Upload = new Upload(); // Initialize Upload class
$PermissionRepo = new Permission($db);
$AuditLogRepo = new AuditLog($db);
$ShiftRepo = new Shift($db);
$UserRepo = new User($db, $PermissionRepo);
$PaymentChannelRepo = new PaymentChannel($Settings);
$QrisPaymentRepo = new QrisPayment($db);

function app_asset_version(): string
{
    static $version = null;
    if ($version !== null) {
        return $version;
    }

    $seed = getenv('VERCEL_DEPLOYMENT_ID')
        ?: getenv('VERCEL_GIT_COMMIT_SHA')
        ?: (string)@filemtime(__FILE__)
        ?: '1';

    $version = substr(sha1((string)$seed), 0, 12);
    return $version;
}

function enforceCashierFlow(string $currentPage, Shift $shiftRepo): ?array
{
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Kasir' || !isset($_SESSION['user_id'])) {
        return null;
    }

    $openShift = $shiftRepo->getOpenShiftForUser((int)$_SESSION['user_id']);
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $isInsideKasirDir = str_contains($scriptName, '/kasir/');
    $shiftPath = $isInsideKasirDir ? 'shift.php' : 'kasir/shift.php';
    $stockPath = $isInsideKasirDir ? 'set_availability.php' : 'kasir/set_availability.php';

    if (!$openShift && $currentPage !== 'shift.php') {
        header('Location: ' . $shiftPath);
        exit;
    }

    if ($openShift && empty($openShift['stock_prepared_at']) && !in_array($currentPage, ['shift.php', 'set_availability.php'], true)) {
        header('Location: ' . $stockPath);
        exit;
    }

    return $openShift;
}
