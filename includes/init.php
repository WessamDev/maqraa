<?php
ob_start();
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
require __DIR__ . '/../config.php';
if (is_file(__DIR__ . '/../config.integrations.php')) require __DIR__ . '/../config.integrations.php';
if (is_file(__DIR__ . '/../config.payments.php')) require __DIR__ . '/../config.payments.php';
if (!defined('APP_TIMEZONE')) define('APP_TIMEZONE', 'Africa/Cairo');
date_default_timezone_set(APP_TIMEZONE);
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('تعذر الاتصال بقاعدة البيانات. راجع ملف config.php واستورد install.sql');
}
require __DIR__ . '/crud.php';
require __DIR__ . '/cfg.php';
require __DIR__ . '/integrations.php';
require __DIR__ . '/payments.php';
require __DIR__ . '/profile.php';
require __DIR__ . '/student_page.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/certificates.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function root_url() {
    $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array(basename($d), ['admin', 'portal'], true)) $d = dirname($d);
    return rtrim($d, '/');
}
function redirect($u) { header('Location: ' . $u); exit; }
function flash($m, $t = 'success') { $_SESSION['flash'] = [$m, $t]; }
function csrf_token() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf() { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); die('طلب غير صالح'); } }
function require_login() { if (empty($_SESSION['user'])) redirect(root_url() . '/login.php'); }
function require_role(array $roles) {
    require_login();
    $r = $_SESSION['user']['role'];
    if ($r !== 'admin' && !in_array($r, $roles, true)) { http_response_code(403); die('ليس لديك صلاحية للوصول لهذه الصفحة'); }
}
function scalar($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
function money($n) { return number_format((float)$n, 2); }
function monthly($table, $dcol, $year) {
    global $pdo;
    $s = $pdo->prepare("SELECT MONTH($dcol) m, SUM(amount) s FROM `$table` WHERE YEAR($dcol)=? GROUP BY m");
    $s->execute([$year]);
    $r = array_fill(1, 12, 0);
    foreach ($s as $x) $r[(int)$x['m']] = (float)$x['s'];
    return array_values($r);
}

function wa_link($phone, $text = '') {
    $d = preg_replace('/\D+/', '', (string)$phone);
    if (strpos($d, '00') === 0) $d = substr($d, 2);
    elseif (strpos($d, '0') === 0) $d = (defined('COUNTRY_CODE') ? COUNTRY_CODE : '20') . substr($d, 1);
    return 'https://wa.me/' . $d . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

// بدائل احتياطية إذا لم يكن امتداد mbstring مفعّلاً على الاستضافة
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null) { preg_match_all('/./us', (string)$s, $m); return implode('', array_slice($m[0], $start, $len)); }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return preg_match_all('/./us', (string)$s); }
}

// حارس المناطق: لوحة الإدارة للمدير والمحاسب فقط، والواجهة الأمامية للشيخ والطالب وولي الأمر
(function () {
    if (empty($_SESSION['user'])) return;
    $dir = basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $staff = in_array($_SESSION['user']['role'], ['admin', 'accountant'], true);
    if ($dir === 'admin' && !$staff) redirect(root_url() . '/portal/index.php');
    if ($dir === 'portal' && $staff) redirect(root_url() . '/admin/index.php');
})();
