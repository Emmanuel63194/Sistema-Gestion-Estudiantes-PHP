<?php
require_once 'Connection.php';
requireLogin();

$pdo    = getDB();
$accion = $_GET['accion'] ?? 'listar';
$codigo_sel = trim($_GET['codigo'] ?? '');

// ── CREAR ──────────────────────────────────────────────────────────────────
if ($accion === 'crear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo   = trim($_POST['codigo'] ?? '');
    $nombre   = trim($_POST['nombre'] ?? '');
    $creditos = (int)($_POST['creditos'] ?? 3);

    if (!$codigo || !$nombre) {
        flash('error', 'El código y nombre son obligatorios.');
    } else {
        try {
            $pdo->prepare("INSERT INTO materias (codigo, nombre, creditos) VALUES (?,?,?)")
                ->execute([$codigo, $nombre, $creditos]);
            flash('success', "Materia «$nombre» creada correctamente.");
        } catch (PDOException $e) {
            $msg = str_contains($e->getMessage(), 'Duplicate') ? 'El código ya existe.' : $e->getMessage();
            flash('error', "Error: $msg");
        }
    }
    header('Location: materias.php');
    exit;
}

// ── EDITAR ─────────────────────────────────────────────────────────────────
if ($accion === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $creditos    = (int)($_POST['creditos'] ?? 3);
    $codigo_orig = trim($_POST['codigo_orig'] ?? '');

    try {
        $pdo->prepare("UPDATE materias SET creditos=? WHERE codigo=?")
            ->execute([$creditos, $codigo_orig]);
        flash('success', 'Materia actualizada correctamente.');
    } catch (PDOException $e) {
        flash('error', 'Error al actualizar: ' . $e->getMessage());
    }
    header('Location: materias.php');
    exit;
}

// ── ELIMINAR ───────────────────────────────────────────────────────────────
if ($accion === 'eliminar' && $codigo_sel) {
    try {
        $pdo->prepare("DELETE FROM materias WHERE codigo = ?")->execute([$codigo_sel]);
        flash('success', 'Materia eliminada.');
    } catch (PDOException $e) {
        flash('error', 'No se puede eliminar: está asignada a estudiantes.');
    }
    header('Location: materias.php');
    exit;
}

// ── DATOS PARA EDITAR ──────────────────────────────────────────────────────
$materia = null;
if ($accion === 'editar' && $codigo_sel) {
    $stmt = $pdo->prepare("SELECT * FROM materias WHERE codigo=?");
    $stmt->execute([$codigo_sel]);
    $materia = $stmt->fetch();
    if (!$materia) {
        flash('error', 'Materia no encontrada.');
        header('Location: materias.php');
        exit;
    }
}

// ── LISTAR con N° inscritos ────────────────────────────────────────────────
$lista = $pdo->query("
    SELECT m.codigo,
       m.nombre,
       m.creditos,
       COUNT(em.materia_codigo) AS inscritos
       FROM materias m
       LEFT JOIN estudiante_materia em ON em.materia_codigo = m.codigo
       GROUP BY m.codigo, m.nombre, m.creditos
       ORDER BY m.nombre
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materias — CRUD</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'MenuSuperior.php'; ?>
<main class="container">
    <?= showFlash() ?>

    <?php if ($accion === 'editar' && $materia): ?>

        <!-- ══ EDITAR MATERIA ════════════════════════════════════════════════ -->
        <div class="page-header">
            <h2>Editar Materia</h2>
            <a href="materias.php" class="btn btn-secondary">← Volver</a>
        </div>

        <div class="card">
            <h3>Editar materia</h3>
            <form method="POST"
                  action="materias.php?accion=editar&codigo=<?= urlencode($materia['codigo']) ?>"
                  onsubmit="return validarEditar()">

                <input type="hidden" name="codigo_orig" value="<?= e($materia['codigo']) ?>">

                <!-- Campos de solo lectura (no se envían) -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Código</label>
                        <input type="text" value="<?= e($materia['codigo']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label>Nombre</label>
                        <input type="text" value="<?= e($materia['nombre']) ?>" disabled>
                    </div>
                </div>

                <!-- Único campo editable -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Créditos (1 – 10) *</label>
                        <input type="number" name="creditos" id="edit-creditos"
                               min="1" max="10"
                               value="<?= e($materia['creditos']) ?>">
                        <span class="field-error" id="err-edit-creditos"></span>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Guardar materia</button>
                    <a href="materias.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>

    <?php else: ?>

        <!-- ══ FORMULARIO INGRESAR MATERIA ════════════════════════════════════ -->
        <div class="card">
            <h3>Ingresar materia</h3>
            <form method="POST"
                  action="materias.php?accion=crear"
                  onsubmit="return validarMateria()">
                <div class="form-row">
                    <div class="form-group">
                        <label>Código *</label>
                        <input type="text" name="codigo" id="mat-codigo"
                               placeholder="MAT101">
                        <span class="field-error" id="err-codigo"></span>
                    </div>
                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" name="nombre" id="mat-nombre"
                               placeholder="Nombre de la materia">
                        <span class="field-error" id="err-mat-nombre"></span>
                    </div>
                    <div class="form-group">
                        <label>Créditos</label>
                        <input type="number" name="creditos" min="1" max="10" value="3">
                    </div>
                </div>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Agregar materia</button>
                </div>
            </form>
        </div>

        <!-- ══ TABLA PRINCIPAL DE MATERIAS ═══════════════════════════════════ -->
        <div class="page-header">
            <h2>Gestión de Materias</h2>
        </div>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Materia</th>
                            <th>Créditos</th>
                            <th>N° Inscritos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lista as $row): ?>
                        <tr>
                            <td><code><?= e($row['codigo']) ?></code></td>
                            <td><?= e($row['nombre']) ?></td>
                            <td><?= $row['creditos'] ?></td>
                            <td><?= $row['inscritos'] ?></td>
                            <td class="actions">
                                <a href="materias.php?accion=editar&codigo=<?= urlencode($row['codigo']) ?>"
                                   class="btn btn-sm btn-warning">✏️</a>
                                <a href="materias.php?accion=eliminar&codigo=<?= urlencode($row['codigo']) ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('¿Eliminar la materia <?= e($row['nombre']) ?>?')">🗑️</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="table-count">Total: <?= count($lista) ?> materia(s)</p>
        </div>

    <?php endif; ?>
</main>

<script>
function validarMateria() {
    let ok = true;
    [['mat-codigo',  'err-codigo',     'El código es obligatorio.'],
     ['mat-nombre',  'err-mat-nombre', 'El nombre es obligatorio.']
    ].forEach(([fid, eid, msg]) => {
        const el = document.getElementById(fid);
        const er = document.getElementById(eid);
        er.textContent = '';
        if (el && el.value.trim() === '') { er.textContent = msg; ok = false; }
    });
    return ok;
}

function validarEditar() {
    const el = document.getElementById('edit-creditos');
    const er = document.getElementById('err-edit-creditos');
    er.textContent = '';
    if (!el.value || el.value < 1 || el.value > 10) {
        er.textContent = 'Ingresa un valor entre 1 y 10 créditos.';
        return false;
    }
    return true;
}
</script>
</body>
</html>