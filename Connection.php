<?php
// ============================================
// CONFIGURACIÓN DE BASE DE DATOS Y SESIÓN
// ============================================

date_default_timezone_set('America/Bogota');
define('DB_HOST', 'localhost');
define('DB_NAME', 'estudiantes_db');
define('DB_USER', 'root');       // Cambia según tu configuración
define('DB_PASS', '');           // Cambia según tu configuración
define('DB_CHARSET', 'utf8mb4');

// Iniciar sesión de forma segura
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Retorna la conexión PDO (Singleton simple)
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div class="alert error">❌ Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</div>');
        }
    }
    return $pdo;
}

/**
 * Verifica si el usuario ha iniciado sesión; redirige al login si no.
 */
function requireLogin(): void {
    if (empty($_SESSION['correo'])) { // ✅
        header('Location: login.php');
        exit;
    }
}

/**
 * Escapa HTML para output seguro.
 */
function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

/**
 * Guarda mensaje flash en sesión.
 */
function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

/**
 * Muestra y elimina mensaje flash.
 */
function showFlash(): string {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $icon = $f['type'] === 'success' ? '✅' : '❌';
        return '<div class="alert ' . e($f['type']) . '">' . $icon . ' ' . e($f['msg']) . '</div>';
    }
    return '';
}