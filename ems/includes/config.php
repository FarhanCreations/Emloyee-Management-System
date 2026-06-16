<?php
ob_start(); // Must be FIRST — buffers all output so headers/sessions always work

// ─── Session ──────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Database Configuration ───────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ems_db');

// ─── BASE_URL (AUTO-DETECTED) ─────────────────────────────────────────────
(function () {
    $protocol    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host        = $_SERVER['HTTP_HOST'];
    $docRoot     = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '/');
    $projectRoot = rtrim(str_replace('\\', '/', realpath(dirname(dirname(__FILE__)))), '/');
    $basePath    = str_replace($docRoot, '', $projectRoot);
    define('BASE_URL', $protocol . '://' . $host . $basePath . '/');
})();

define('SITE_NAME', 'EMS Pro');

// ─── Database Connection ──────────────────────────────────────────────────
function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// ─── Sanitize ─────────────────────────────────────────────────────────────
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// ─── Redirect ─────────────────────────────────────────────────────────────
function redirect($url) {
    if (ob_get_level()) ob_end_clean(); // flush buffer before redirecting
    if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
        header('Location: ' . $url);
    } else {
        header('Location: ' . BASE_URL . ltrim($url, '/'));
    }
    exit();
}

// ─── Auth Guards ──────────────────────────────────────────────────────────
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function isEmployeeLoggedIn() {
    return isset($_SESSION['employee_id']);
}

// ─── Flash Messages ───────────────────────────────────────────────────────
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ─── Helpers ──────────────────────────────────────────────────────────────
function formatCurrency($amount) {
    return 'PKR ' . number_format($amount, 0);
}

function generateEmpId($conn) {
    $result = $conn->query("SELECT MAX(id) as max_id FROM employees");
    $row    = $result->fetch_assoc();
    $next   = ($row['max_id'] ?? 0) + 1;
    return 'EMP' . str_pad($next, 3, '0', STR_PAD_LEFT);
}
