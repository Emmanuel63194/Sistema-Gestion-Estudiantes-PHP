<?php
require_once 'Connection.php';

// Destruir sesión completamente
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

// Mantener cookies de "recuerdo" (último_usuario, último_acceso) — intencional
// Redirigir al login
header('Location: login.php');
exit;