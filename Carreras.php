<?php
require_once 'Connection.php';
requireLogin();

$pdo    = getDB();
$accion = $_GET['accion'] ?? 'listar';
$id     = (int)($_GET['id'] ?? 0);

if ($accion === 'crear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $facultad = trim($_POST['facultad'] ?? '');
    $dur      = (int)($_POST['duracion_semestres'] ?? 8);
    if (!$nombre || !$facultad) {
        flash('error', 'Nombre y facultad son obligatorios.');
    } else {
        try {
            $pdo->prepare("INSERT INTO carreras (nombre, facultad, duracion_semestres) VALUES (?,?,?)")
                ->execute([$nombre, $facultad, $dur]);
            flash('success', "Carrera «$nombre» creada correctamente.");
        } catch (PDOException $e) { flash('error', $e->getMessage()); }
    }
    header('Location: carreras.php'); exit;
}

if ($accion === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $dur = (int)($_POST['duracion_semestres'] ?? 8);
    try {
        $pdo->prepare("UPDATE carreras SET duracion_semestres=? WHERE id=?")
            ->execute([$dur, $id]);
        flash('success', 'Carrera actualizada.');
    } catch (PDOException $e) { flash('error', $e->getMessage()); }
    header('Location: carreras.php'); exit;
}

if ($accion === 'eliminar' && $id) {
    try {
        $pdo->prepare("DELETE FROM carreras WHERE id=?")->execute([$id]);
        flash('success', 'Carrera eliminada.');
    } catch (PDOException $e) {
        flash('error', 'No se puede eliminar: tiene estudiantes asociados.');
    }
    header('Location: carreras.php'); exit;
}

$carrera = null;
if ($accion === 'editar' && $id) {
    $s = $pdo->prepare("SELECT * FROM carreras WHERE id=?");
    $s->execute([$id]);
    $carrera = $s->fetch();
    if (!$carrera) { flash('error', 'No encontrada.'); header('Location: carreras.php'); exit; }
}

// Listar con conteo de estudiantes (JOIN)
$lista = $pdo->query("
    SELECT c.*, COUNT(e.cedula) AS total_estudiantes
    FROM carreras c
    LEFT JOIN estudiantes e ON e.carrera_id = c.id
    GROUP BY c.id
    ORDER BY c.facultad, c.nombre
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carreras</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'MenuSuperior.php'; ?>
<main class="container">
    <?= showFlash() ?>

    <?php if ($accion === 'editar' && $carrera): ?>

        <!-- ══ EDITAR CARRERA ════════════════════════════════════════════════ -->
        <div class="page-header">
            <h2>Editar Carrera</h2>
            <a href="carreras.php" class="btn btn-secondary">← Volver</a>
        </div>

        <div class="card">
            <h3>Editar carrera</h3>
            <form method="POST"
                  action="carreras.php?accion=editar&id=<?= $id ?>"
                  onsubmit="return validarEditar()">

                <!-- Campos de solo lectura (no editables) -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre de la carrera</label>
                        <input type="text" value="<?= e($carrera['nombre']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label>Facultad</label>
                        <input type="text" value="<?= e($carrera['facultad']) ?>" disabled>
                    </div>
                </div>

                <!-- Único campo editable -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Duración en semestres *</label>
                        <input type="number" name="duracion_semestres" id="edit-semestres"
                               min="4" max="14"
                               value="<?= e($carrera['duracion_semestres']) ?>">
                        <span class="field-error" id="err-edit-semestres"></span>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Guardar carrera</button>
                    <a href="carreras.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>

    <?php else: ?>

        <!-- ══ FORMULARIO INGRESAR ════════════════════════════════════════════ -->
        <div class="card">
            <h3>Ingresar carrera</h3>
            <form method="POST" action="carreras.php?accion=crear" onsubmit="return validarCarrera()">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre de la carrera *</label>
                        <input type="text" name="nombre" id="car-nombre"
                               placeholder="Nombre de la carrera">
                        <span class="field-error" id="err-car-nombre"></span>
                    </div>
                    <div class="form-group">
                        <label>Facultad *</label>
                        <input type="text" name="facultad" id="car-facultad"
                               placeholder="Facultad">
                        <span class="field-error" id="err-car-facultad"></span>
                    </div>
                    <div class="form-group">
                        <label>Duración en semestres</label>
                        <input type="number" name="duracion_semestres" min="4" max="14" value="8">
                    </div>
                </div>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Agregar carrera</button>
                </div>
            </form>
        </div>

        <!-- ══ TABLA ══════════════════════════════════════════════════════════ -->
        <div class="page-header">
            <h2>Gestión de Carreras</h2>
        </div>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Facultad</th>
                            <th>N° Semestres</th>
                            <th>N° Estudiantes</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lista as $r): ?>
                        <tr>
                            <td><strong><?= e($r['nombre']) ?></strong></td>
                            <td><?= e($r['facultad']) ?></td>
                            <td><?= $r['duracion_semestres'] ?></td>
                            <td><?= $r['total_estudiantes'] ?></td>
                            <td class="actions">
                                <a href="carreras.php?accion=editar&id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">✏️</a>
                                <a href="carreras.php?accion=eliminar&id=<?= $r['id'] ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('¿Eliminar la carrera <?= e($r['nombre']) ?>?')">🗑️</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="table-count">Total: <?= count($lista) ?> carrera(s)</p>
        </div>

    <?php endif; ?>
</main>

<script>
function validarCarrera() {
    let ok = true;
    [['car-nombre',   'err-car-nombre',   'El nombre es obligatorio.'],
     ['car-facultad', 'err-car-facultad', 'La facultad es obligatoria.']
    ].forEach(([fid, eid, msg]) => {
        const el = document.getElementById(fid), er = document.getElementById(eid);
        er.textContent = '';
        if (el && el.value.trim() === '') { er.textContent = msg; ok = false; }
    });
    return ok;
}

function validarEditar() {
    const el = document.getElementById('edit-semestres');
    const er = document.getElementById('err-edit-semestres');
    er.textContent = '';
    if (!el.value || el.value < 4 || el.value > 14) {
        er.textContent = 'Ingresa un valor entre 4 y 14 semestres.';
        return false;
    }
    return true;
}
</script>
</body>
</html>