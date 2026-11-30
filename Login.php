<?php
require_once 'Connection.php';

if (!empty($_SESSION['correo'])) {
    header('Location: Estudiantes.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = trim($_POST['contrasena'] ?? '');

    if ($correo === '' || $contrasena === '') {
        $error = 'Por favor completa todos los campos.';
    } else {
        try {
            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE correo = ? AND contrasena = ?");
            $stmt->execute([$correo, $contrasena]);
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['correo'] = $user['correo'];
                $_SESSION['nombre_usuario'] = $user['nombre_usuario'];

                // Cookies de ejemplo
                setcookie('ultimo_usuario', $user['nombre_usuario'], time() + 3600, '/');
                setcookie('ultimo_acceso', date('Y-m-d H:i:s'), time() + 3600, '/');

                header('Location: Estudiantes.php');
                exit;
            } else {
                $error = 'Correo o contraseña incorrectos.';
            }
        } catch (PDOException $e) {
            $error = 'Error de base de datos: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistema de Estudiantes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
<div class="login-box">
    <div class="login-header">
        <div class="logo">🎓</div>
        <h1>Sistema de Estudiantes</h1>
    </div>

    <?php if ($error): ?>
        <div class="alert error">❌ <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" onsubmit="return validarLogin()">
        <div class="form-group">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo"
                   placeholder="Escribe tu correo" autocomplete="email">
            <span class="field-error" id="err-correo"></span>
        </div>
        <div class="form-group">
            <label for="contrasena">Contraseña</label>
            <input type="password" id="contrasena" name="contrasena"
                   placeholder="Escribe tu contraseña" autocomplete="current-password">
            <span class="field-error" id="err-contrasena"></span>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Iniciar Sesión</button>
    </form>
</div>

<script>
function validarLogin() {
    let ok = true;
    const c = document.getElementById('correo');
    const p = document.getElementById('contrasena');
    document.getElementById('err-correo').textContent = '';
    document.getElementById('err-contrasena').textContent = '';

    if (c.value.trim() === '') {
        document.getElementById('err-correo').textContent = 'El correo es obligatorio.';
        ok = false;
    }
    if (p.value.trim() === '') {
        document.getElementById('err-contrasena').textContent = 'La contraseña es obligatoria.';
        ok = false;
    }
    return ok;
}
</script>
</body>
</html>