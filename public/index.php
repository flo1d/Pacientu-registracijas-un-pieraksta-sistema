<?php
/**
 * PRS prototips – ieejas punkts un maršrutēšana (PPA 4.1. nodaļa, 11. tabula).
 * Prototipā autorizācija aizstāta ar demonstrācijas lietotāja izvēli (parametrs ?as=p1|p2|admin|arsts).
 */
declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use PRS\ConflictException;
use PRS\Database;
use PRS\Service\BookingService;
use PRS\Service\ScheduleService;
use PRS\Service\SlotService;
use PRS\Repository\CatalogRepository;

$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['timezone']);
Database::configure($config);
session_start();

// ---------- demonstrācijas lietotāji (iekodēti) ----------
const DEMO = [
    'p1'    => ['label' => 'Pacients 1 (Jānis Bērziņš)', 'role' => 'pacients',       'patient_id' => 1,    'user_id' => 2],
    'p2'    => ['label' => 'Pacients 2 (Anna Liepa)',    'role' => 'pacients',       'patient_id' => 2,    'user_id' => 3],
    'admin' => ['label' => 'Administrators',             'role' => 'administrators', 'patient_id' => null, 'user_id' => 1],
    'arsts' => ['label' => 'Ārsts (demonstrācija)',      'role' => 'arsts',          'patient_id' => null, 'user_id' => 4],
];
$asKey = $_REQUEST['as'] ?? $_SESSION['as'] ?? 'p1';
if (!isset(DEMO[$asKey])) {
    $asKey = 'p1';
}
$_SESSION['as'] = $asKey;
$user = DEMO[$asKey];

// ---------- palīgfunkcijas ----------
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function url(string $path, array $params = []): string
{
    global $asKey;
    $params['as'] = $asKey;
    return $path . '?' . http_build_query($params);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function form_fields(): string
{
    global $asKey;
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
         . '<input type="hidden" name="as" value="' . e($asKey) . '">';
}

function fmt_dt(?string $s): string { return $s ? date('d.m.Y H:i', strtotime($s)) : ''; }
function fmt_time(?string $s): string { return $s ? date('H:i', strtotime($s)) : ''; }

function status_label(string $s): string
{
    return ['aktivs' => 'Aktīvs', 'atcelts' => 'Atcelts', 'notikusi' => 'Notikusi', 'neierasanas' => 'Neierašanās'][$s] ?? $s;
}

function render(string $view, array $vars = [], int $status = 200): void
{
    global $user, $asKey;
    http_response_code($status);
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function flash(string $type, string $msg): void { $_SESSION['flash'] = [$type, $msg]; }

function require_role(array $roles): void
{
    global $user;
    if (!in_array($user['role'], $roles, true)) {
        render('forbidden', ['roles' => $roles], 403);
        exit;
    }
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        render('forbidden', ['roles' => [], 'csrf' => true], 403);
        exit;
    }
}

// ---------- maršrutēšana ----------
$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';

try {
    // Sākums
    if ($path === '/') {
        redirect(url(['pacients' => '/booking/new', 'administrators' => '/admin/schedules', 'arsts' => '/doctor/appointments'][$user['role']]));
    }

    // ===== Tikai vizuālās sadaļas ar iekodētiem datiem =====
    if ($path === '/login' && $method === 'GET') {
        render('login');
        exit;
    }
    if ($path === '/doctor/appointments' && $method === 'GET') {
        require_role(['arsts', 'administrators']);
        render('doctor_day');
        exit;
    }
    if ($path === '/admin/reports/workload' && $method === 'GET') {
        require_role(['administrators']);
        render('report');
        exit;
    }

    // ===== P3.1–P3.3 Pieraksta izveide =====
    if ($path === '/booking/new' && $method === 'GET') {
        require_role(['pacients']);
        $vars = booking_vars($_GET);
        render('booking', $vars);
        exit;
    }
    if ($path === '/booking/confirm' && $method === 'POST') {
        require_role(['pacients']);
        check_csrf();
        $vars = booking_vars($_POST);
        try {
            $slotId = isset($_POST['laiks_id']) && $_POST['laiks_id'] !== '' ? (int) $_POST['laiks_id'] : null;
            $done = (new BookingService())->create(
                (int) $user['patient_id'], (int) $user['user_id'], $slotId, (int) ($_POST['pakalpojums_id'] ?? 0), $_POST['piezimes'] ?? null
            );
            $vars['done'] = $done;
            render('booking', $vars);
        } catch (ConflictException $ex) {
            $vars = booking_vars($_POST);           // atjauno brīvo laiku sarakstu (aizņemtais laiks pazūd)
            $vars['error'] = $ex->getMessage();
            $vars['notes'] = $_POST['piezimes'] ?? '';
            render('booking', $vars, $ex->status === 403 ? 403 : 200);
        }
        exit;
    }

    // ===== P3.5, P3.6 Pierakstu apskate un atcelšana =====
    if (($path === '/appointments' || $path === '/admin/appointments') && $method === 'GET') {
        require_role(['pacients', 'administrators']);
        render('appointments', appointments_vars());
        exit;
    }
    if (preg_match('#^/appointments/(\d+)/cancel$#', $path, $m) && $method === 'POST') {
        require_role(['pacients', 'administrators']);
        check_csrf();
        try {
            (new BookingService())->cancel((int) $m[1], $user['role'], $user['patient_id'], (int) $user['user_id'], $_POST['iemesls'] ?? null);
            flash('ok', 'Pieraksts ir atcelts.');
            redirect(url($user['role'] === 'administrators' ? '/admin/appointments' : '/appointments'));
        } catch (ConflictException $ex) {
            $vars = appointments_vars();
            $vars['error'] = $ex->getMessage();
            render('appointments', $vars, in_array($ex->status, [403, 404], true) ? $ex->status : 200);
        }
        exit;
    }

    // ===== P2.4 Ārsta grafika izveide =====
    if (in_array($path, ['/admin/schedules', '/admin/schedules/new'], true)) {
        require_role(['administrators']);
        $catalog = new CatalogRepository();
        $vars = ['doctors' => $catalog->activeDoctors(), 'rooms' => $catalog->rooms(), 'form' => [], 'errors' => [], 'error' => null, 'ok' => null];
        if ($method === 'POST') {
            check_csrf();
            $vars['form'] = $_POST;
            try {
                $count = (new ScheduleService())->create($_POST);
                $vars['ok'] = "Grafiks saglabāts. Izveidoto brīvo laiku skaits: {$count}.";
                $vars['form'] = [];
            } catch (ConflictException $ex) {
                $vars['error'] = $ex->getMessage();
                $vars['errors'] = $ex->details;
            }
        }
        $vars['schedules'] = (new ScheduleService())->all();
        render('schedule_form', $vars);
        exit;
    }

    render('notfound', [], 404);
} catch (Throwable $ex) {
    error_log((string) $ex);
    render('error', ['message' => $ex->getMessage()], 500);
}

// ---------- palīgfunkcijas lapām ----------
function booking_vars(array $in): array
{
    $booking = new BookingService();
    $serviceId = (int) ($in['pakalpojums'] ?? $in['pakalpojums_id'] ?? 0);
    $doctorId = (int) ($in['arsts'] ?? $in['arsts_id'] ?? 0);
    $date = trim((string) ($in['datums'] ?? ''));
    $vars = [
        'services' => $booking->listServices(), 'serviceId' => $serviceId, 'doctors' => [], 'doctorId' => $doctorId,
        'date' => $date, 'slots' => null, 'error' => null, 'done' => null, 'notes' => '',
    ];
    if ($serviceId > 0) {
        $vars['doctors'] = $booking->listDoctors($serviceId);
    }
    if ($serviceId > 0 && $doctorId > 0 && $date !== '') {
        try {
            $vars['slots'] = (new SlotService())->freeSlots($doctorId, $serviceId, $date);
        } catch (ConflictException $ex) {
            $vars['error'] = $ex->getMessage();
        }
    }
    return $vars;
}

function appointments_vars(): array
{
    global $user;
    $isAdmin = $user['role'] === 'administrators';
    $rows = (new BookingService())->list($isAdmin ? null : (int) $user['patient_id']);
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return ['rows' => $rows, 'isAdmin' => $isAdmin, 'flash' => $flash, 'error' => null];
}
