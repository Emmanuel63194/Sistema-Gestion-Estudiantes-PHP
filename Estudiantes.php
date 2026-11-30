<?php
require_once 'Connection.php';
requireLogin();

$pdo    = getDB();
$accion = $_GET['accion'] ?? 'listar';
$cedula = trim($_GET['cedula'] ?? '');

// ── CREAR ──────────────────────────────────────────────────────────────────
if ($accion === 'crear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ced = trim($_POST['cedula']   ?? '');
    $n   = trim($_POST['nombre']   ?? '');
    $ap  = trim($_POST['apellido'] ?? '');
    $em  = trim($_POST['email']    ?? '');
    $tf  = trim($_POST['telefono'] ?? '');
    $cid = (int)($_POST['carrera_id'] ?? 0);

    // Materias enviadas como arrays
    $mat_codigos = $_POST['mat_codigos'] ?? [];
    $mat_notas   = $_POST['mat_notas']   ?? [];

    if (!$ced || !$n || !$ap || !$em || !$tf || !$cid) {
        flash('error', 'Todos los campos del estudiante son obligatorios.');
    } else {
        try {
            $pdo->beginTransaction();

            $pdo->prepare("
                INSERT INTO estudiantes (cedula, nombre, apellido, email, telefono, carrera_id)
                VALUES (?, ?, ?, ?, ?, ?)
            ")->execute([$ced, $n, $ap, $em, $tf, $cid]);

            // Insertar materias opcionales
            $stmtM = $pdo->prepare("
                INSERT INTO estudiante_materia (estudiante_cedula, materia_codigo, nota, periodo)
                VALUES (?, ?, ?, '2026-1')
            ");
            foreach ($mat_codigos as $i => $mc) {
                $mc = trim($mc);
                if ($mc === '') continue;
                $nota = isset($mat_notas[$i]) && $mat_notas[$i] !== '' ? (float)$mat_notas[$i] : null;
                $stmtM->execute([$ced, $mc, $nota]);
            }

            $pdo->commit();
            flash('success', "Estudiante $n $ap guardado correctamente.");
        } catch (PDOException $e) {
            $pdo->rollBack();
            $msg = str_contains($e->getMessage(), 'Duplicate') ? 'La cédula o email ya están registrados.' : $e->getMessage();
            flash('error', "Error al guardar: $msg");
        }
    }
    header('Location: estudiantes.php');
    exit;
}

// ── EDITAR ─────────────────────────────────────────────────────────────────
if ($accion === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $n   = trim($_POST['nombre']   ?? '');
    $ap  = trim($_POST['apellido'] ?? '');
    $tf  = trim($_POST['telefono'] ?? '');
    $ced = trim($_POST['cedula']   ?? '');

    $mat_codigos = $_POST['mat_codigos'] ?? [];
    $mat_notas   = $_POST['mat_notas']   ?? [];

    if (!$n || !$ap || !$tf) {
        flash('error', 'Nombre, apellido y teléfono son obligatorios.');
    } else {
        try {
            $pdo->beginTransaction();

            $pdo->prepare("
                UPDATE estudiantes SET nombre=?, apellido=?, telefono=? WHERE cedula=?
            ")->execute([$n, $ap, $tf, $ced]);

            // Reemplazar materias: borrar las actuales e insertar las nuevas
            $pdo->prepare("DELETE FROM estudiante_materia WHERE estudiante_cedula=?")->execute([$ced]);

            $stmtM = $pdo->prepare("
                INSERT INTO estudiante_materia (estudiante_cedula, materia_codigo, nota, periodo)
                VALUES (?, ?, ?, '2026-1')
            ");
            foreach ($mat_codigos as $i => $mc) {
                $mc = trim($mc);
                if ($mc === '') continue;
                $nota = isset($mat_notas[$i]) && $mat_notas[$i] !== '' ? (float)$mat_notas[$i] : null;
                $stmtM->execute([$ced, $mc, $nota]);
            }

            $pdo->commit();
            flash('success', 'Estudiante actualizado correctamente.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            flash('error', 'Error al actualizar: ' . $e->getMessage());
        }
    }
    header('Location: estudiantes.php');
    exit;
}

// ── ELIMINAR ───────────────────────────────────────────────────────────────
if ($accion === 'eliminar' && $cedula) {
    try {
        $pdo->prepare("DELETE FROM estudiantes WHERE cedula = ?")->execute([$cedula]);
        flash('success', 'Estudiante eliminado correctamente.');
    } catch (PDOException $e) {
        flash('error', 'No se pudo eliminar: ' . $e->getMessage());
    }
    header('Location: estudiantes.php');
    exit;
}

// ── DATOS AUXILIARES ───────────────────────────────────────────────────────
$carreras = $pdo->query("SELECT id, nombre FROM carreras ORDER BY nombre")->fetchAll();
$materias = $pdo->query("SELECT codigo, nombre FROM materias ORDER BY nombre")->fetchAll();

// ── DATOS PARA EDITAR / VER ────────────────────────────────────────────────
$estudiante      = null;
$materias_alumno = [];
if (($accion === 'editar' || $accion === 'ver') && $cedula) {
    $stmt = $pdo->prepare("
        SELECT e.*, c.nombre AS carrera_nombre
        FROM estudiantes e
        JOIN carreras c ON e.carrera_id = c.id
        WHERE e.cedula = ?
    ");
    $stmt->execute([$cedula]);
    $estudiante = $stmt->fetch();
    if (!$estudiante) {
        flash('error', 'Estudiante no encontrado.');
        header('Location: estudiantes.php');
        exit;
    }

    $stmtM = $pdo->prepare("
        SELECT em.materia_codigo, m.nombre AS materia_nombre, em.nota
        FROM estudiante_materia em
        JOIN materias m ON m.codigo = em.materia_codigo
        WHERE em.estudiante_cedula = ?
        ORDER BY m.nombre
    ");
    $stmtM->execute([$cedula]);
    $materias_alumno = $stmtM->fetchAll();
}

// ── LISTAR ─────────────────────────────────────────────────────────────────
$lista = $pdo->query("
    SELECT e.cedula, e.nombre, e.apellido, e.email, c.nombre AS carrera
    FROM estudiantes e
    JOIN carreras c ON e.carrera_id = c.id
    ORDER BY e.apellido, e.nombre
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudiantes — CRUD</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'MenuSuperior.php'; ?>
<main class="container">
    <?= showFlash() ?>

    <?php if ($accion === 'ver' && $estudiante): ?>
    <!-- ══ VER ESTUDIANTE ════════════════════════════════════════════════ -->
    <div class="page-header">
        <h2>Ver Estudiante</h2>
        <a href="estudiantes.php" class="btn btn-secondary">← Volver</a>
    </div>

    <div class="card">
        <h3><?= e($estudiante['nombre'] . ' ' . $estudiante['apellido']) ?></h3>
        <p><strong>Cédula:</strong> <?= e($estudiante['cedula']) ?></p>
        <p><strong>Email:</strong> <?= e($estudiante['email']) ?></p>
        <p><strong>Teléfono:</strong> <?= e($estudiante['telefono'] ?? '—') ?></p>
        <p><strong>Carrera:</strong> <?= e($estudiante['carrera_nombre']) ?></p>
    </div>

    <div class="card">
        <h3>Materias cursadas</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Materia</th>
                        <th>Nota</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($materias_alumno)): ?>
                    <tr><td colspan="2" class="text-center text-muted">Sin materias registradas.</td></tr>
                <?php endif; ?>
                <?php foreach ($materias_alumno as $m): ?>
                    <tr>
                        <td><?= e($m['materia_nombre']) ?></td>
                        <td><?= $m['nota'] !== null ? number_format($m['nota'], 1) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php elseif ($accion === 'editar' && $estudiante): ?>
    <!-- ══ EDITAR ESTUDIANTE ═════════════════════════════════════════════ -->
    <div class="page-header">
        <h2>Editar Estudiante</h2>
        <a href="estudiantes.php" class="btn btn-secondary">← Volver</a>
    </div>

    <form method="POST" action="estudiantes.php?accion=editar&cedula=<?= urlencode($estudiante['cedula']) ?>"
          onsubmit="return validarEditar()">
        <input type="hidden" name="cedula" value="<?= e($estudiante['cedula']) ?>">

        <!-- Datos del estudiante -->
        <div class="card">
            <h3>Editar estudiante</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" id="edit-nombre"
                           value="<?= e($estudiante['nombre']) ?>">
                    <span class="field-error" id="err-edit-nombre"></span>
                </div>
                <div class="form-group">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" id="edit-apellido"
                           value="<?= e($estudiante['apellido']) ?>">
                    <span class="field-error" id="err-edit-apellido"></span>
                </div>
                <div class="form-group">
                    <label>Teléfono *</label>
                    <input type="text" name="telefono" id="edit-telefono"
                           value="<?= e($estudiante['telefono'] ?? '') ?>">
                    <span class="field-error" id="err-edit-telefono"></span>
                </div>
            </div>
        </div>

        <!-- Materias cursadas -->
        <div class="card">
            <h3>Materias cursadas</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Materia</label>
                    <select id="edit-materia-sel">
                        <option value="">— Selecciona —</option>
                        <?php foreach ($materias as $mat): ?>
                            <option value="<?= e($mat['codigo']) ?>" data-nombre="<?= e($mat['nombre']) ?>">
                                <?= e($mat['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nota (0.0 – 5.0)</label>
                    <input type="number" id="edit-nota-inp" min="0.0" max="5.0" step="0.1" placeholder="0.0">
                </div>
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-primary" onclick="agregarMateriaEditar()">Agregar materia</button>
            </div>

            <!-- Campos ocultos dinámicos -->
            <div id="edit-materias-hidden"></div>

            <div class="table-wrap" style="margin-top:1rem;">
                <table id="edit-tabla-materias">
                    <thead>
                        <tr>
                            <th>Materia</th>
                            <th>Nota</th>
                            <th>Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="edit-tbody">
                        <?php foreach ($materias_alumno as $m): ?>
                        <tr data-codigo="<?= e($m['materia_codigo']) ?>">
                            <td><?= e($m['materia_nombre']) ?></td>
                            <td><?= $m['nota'] !== null ? number_format($m['nota'], 1) : '—' ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-danger"
                                        onclick="eliminarFilaEditar(this)">🗑️</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="btn-group">
            <button type="submit" class="btn btn-primary">Guardar estudiante</button>
            <a href="estudiantes.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>

    <?php else: ?>
    <!-- ══ FORMULARIO INGRESAR ESTUDIANTE ════════════════════════════════ -->
    <form method="POST" action="estudiantes.php?accion=crear" onsubmit="return validarCrear()">

        <div class="card">
            <h3>Ingresar estudiante</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Cédula *</label>
                    <input type="text" name="cedula" id="cedula" placeholder="1058601000">
                    <span class="field-error" id="err-cedula"></span>
                </div>
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" id="nombre" placeholder="Nombre">
                    <span class="field-error" id="err-nombre"></span>
                </div>
                <div class="form-group">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" id="apellido" placeholder="Apellido">
                    <span class="field-error" id="err-apellido"></span>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="email" placeholder="correo@unicauca.edu.co">
                    <span class="field-error" id="err-email"></span>
                </div>
                <div class="form-group">
                    <label>Teléfono *</label>
                    <input type="text" name="telefono" id="telefono" placeholder="3001234567">
                    <span class="field-error" id="err-telefono"></span>
                </div>
                <div class="form-group">
                    <label>Carrera *</label>
                    <select name="carrera_id" id="carrera_id">
                        <option value="">— Selecciona —</option>
                        <?php foreach ($carreras as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" id="err-carrera"></span>
                </div>
            </div>
        </div>

        <!-- Materias cursadas -->
        <div class="card">
            <h3>Materias cursadas</h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Materia</label>
                    <select id="materia-sel">
                        <option value="">— Selecciona —</option>
                        <?php foreach ($materias as $mat): ?>
                            <option value="<?= e($mat['codigo']) ?>" data-nombre="<?= e($mat['nombre']) ?>">
                                <?= e($mat['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nota (0.0 – 5.0)</label>
                    <input type="number" id="nota-inp" min="0.0" max="5.0" step="0.1" placeholder="0.0">
                </div>
            </div>
            <div class="btn-group">
                <button type="button" class="btn btn-primary" onclick="agregarMateria()">Agregar materia</button>
            </div>

            <!-- Campos ocultos generados dinámicamente -->
            <div id="materias-hidden"></div>

            <div class="table-wrap" style="margin-top:1rem;">
                <table>
                    <thead>
                        <tr>
                            <th>Materia</th>
                            <th>Nota</th>
                            <th>Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-materias">
                        <tr id="fila-vacia"><td colspan="3" class="text-center text-muted">No se han agregado materias.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="btn-group">
            <button type="submit" class="btn btn-primary">Guardar estudiante</button>
        </div>
    </form>

    <!-- ══ TABLA PRINCIPAL ═══════════════════════════════════════════════ -->
    <div class="card" style="margin-top:2rem;">
        <div class="page-header">
            <h2>Gestión de Estudiantes</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Cédula</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Carrera</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($lista)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No hay estudiantes registrados.</td></tr>
                <?php endif; ?>
                <?php foreach ($lista as $row): ?>
                    <tr>
                        <td><?= e($row['cedula']) ?></td>
                        <td><?= e($row['nombre'] . ' ' . $row['apellido']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= e($row['carrera']) ?></td>
                        <td class="actions">
                            <a href="estudiantes.php?accion=ver&cedula=<?= urlencode($row['cedula']) ?>"
                               class="btn btn-sm btn-info" title="Ver">👁️</a>
                            <a href="estudiantes.php?accion=editar&cedula=<?= urlencode($row['cedula']) ?>"
                               class="btn btn-sm btn-warning" title="Editar">✏️</a>
                            <a href="estudiantes.php?accion=eliminar&cedula=<?= urlencode($row['cedula']) ?>"
                               class="btn btn-sm btn-danger" title="Eliminar"
                               onclick="return confirm('¿Eliminar a <?= e($row['nombre'] . ' ' . $row['apellido']) ?>?')">🗑️</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="table-count">Total: <?= count($lista) ?> estudiante(s)</p>
    </div>
    <?php endif; ?>
</main>

<script>
/* ── Crear: agregar materia a la tabla ───────────────────────────────────── */
let materiaCount = 0;

function agregarMateria() {
    const sel   = document.getElementById('materia-sel');
    const notaI = document.getElementById('nota-inp');
    const codigo = sel.value;
    const nombre = sel.options[sel.selectedIndex]?.dataset.nombre ?? '';
    const nota   = notaI.value;

    if (!codigo) { alert('Selecciona una materia.'); return; }
    if (nota !== '' && (parseFloat(nota) < 0 || parseFloat(nota) > 5)) {
        alert('La nota debe estar entre 0.0 y 5.0.'); return; }

    // Evitar duplicados
    if (document.querySelector(`#tbody-materias tr[data-codigo="${codigo}"]`)) {
        alert('Esa materia ya fue agregada.'); return; }

    // Eliminar fila vacía
    const filaVacia = document.getElementById('fila-vacia');
    if (filaVacia) filaVacia.remove();

    const idx = materiaCount++;
    const hidden = document.getElementById('materias-hidden');
    hidden.insertAdjacentHTML('beforeend', `
        <input type="hidden" name="mat_codigos[]" value="${codigo}" id="hc-${idx}">
        <input type="hidden" name="mat_notas[]"   value="${nota}"   id="hn-${idx}">
    `);

    const tbody = document.getElementById('tbody-materias');
    const tr = document.createElement('tr');
    tr.dataset.codigo = codigo;
    tr.dataset.idx    = idx;
    tr.innerHTML = `
        <td>${nombre}</td>
        <td>${nota !== '' ? parseFloat(nota).toFixed(1) : '—'}</td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="eliminarFila(this)">🗑️</button></td>
    `;
    tbody.appendChild(tr);

    sel.value   = '';
    notaI.value = '';
}

function eliminarFila(btn) {
    const tr  = btn.closest('tr');
    const idx = tr.dataset.idx;
    document.getElementById('hc-' + idx)?.remove();
    document.getElementById('hn-' + idx)?.remove();
    tr.remove();
    if (!document.querySelectorAll('#tbody-materias tr').length) {
        document.getElementById('tbody-materias').innerHTML =
            '<tr id="fila-vacia"><td colspan="3" class="text-center text-muted">No se han agregado materias.</td></tr>';
    }
}

/* ── Editar: manejar materias ────────────────────────────────────────────── */
// Al cargar la página de edición, sincronizar las filas existentes con campos ocultos
document.addEventListener('DOMContentLoaded', () => {
    const tbody = document.getElementById('edit-tbody');
    if (!tbody) return;
    tbody.querySelectorAll('tr[data-codigo]').forEach((tr, i) => {
        const codigo = tr.dataset.codigo;
        const nota   = tr.querySelector('td:nth-child(2)')?.textContent?.trim();
        const notaVal = (nota && nota !== '—') ? nota : '';
        agregarHiddenEditar(codigo, notaVal, i);
    });
});

let editIdx = 1000; // offset para no colisionar con los PHP-generados

function agregarHiddenEditar(codigo, nota, idx) {
    const cont = document.getElementById('edit-materias-hidden');
    if (!cont) return;
    cont.insertAdjacentHTML('beforeend', `
        <input type="hidden" name="mat_codigos[]" value="${codigo}" id="ehc-${idx}">
        <input type="hidden" name="mat_notas[]"   value="${nota}"   id="ehn-${idx}">
    `);
}

function agregarMateriaEditar() {
    const sel    = document.getElementById('edit-materia-sel');
    const notaI  = document.getElementById('edit-nota-inp');
    const codigo = sel.value;
    const nombre = sel.options[sel.selectedIndex]?.dataset.nombre ?? '';
    const nota   = notaI.value;

    if (!codigo) { alert('Selecciona una materia.'); return; }
    if (nota !== '' && (parseFloat(nota) < 0 || parseFloat(nota) > 5)) {
        alert('La nota debe estar entre 0.0 y 5.0.'); return; }
    if (document.querySelector(`#edit-tbody tr[data-codigo="${codigo}"]`)) {
        alert('Esa materia ya fue agregada.'); return; }

    const idx = editIdx++;
    agregarHiddenEditar(codigo, nota, idx);

    const tbody = document.getElementById('edit-tbody');
    const tr = document.createElement('tr');
    tr.dataset.codigo = codigo;
    tr.dataset.idx    = idx;
    tr.innerHTML = `
        <td>${nombre}</td>
        <td>${nota !== '' ? parseFloat(nota).toFixed(1) : '—'}</td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="eliminarFilaEditar(this)">🗑️</button></td>
    `;
    tbody.appendChild(tr);

    sel.value   = '';
    notaI.value = '';
}

function eliminarFilaEditar(btn) {
    const tr  = btn.closest('tr');
    const idx = tr.dataset.idx;
    document.getElementById('ehc-' + idx)?.remove();
    document.getElementById('ehn-' + idx)?.remove();
    tr.remove();
}

/* ── Validaciones ────────────────────────────────────────────────────────── */
function validarCrear() {
    let ok = true;
    [['cedula','err-cedula','La cédula es obligatoria.'],
     ['nombre','err-nombre','El nombre es obligatorio.'],
     ['apellido','err-apellido','El apellido es obligatorio.'],
     ['email','err-email','El email es obligatorio.'],
     ['telefono','err-telefono','El teléfono es obligatorio.'],
     ['carrera_id','err-carrera','Selecciona una carrera.'],
    ].forEach(([fid, eid, msg]) => {
        const el = document.getElementById(fid);
        const er = document.getElementById(eid);
        if (er) er.textContent = '';
        if (el && el.value.trim() === '') { if (er) er.textContent = msg; ok = false; }
    });
    return ok;
}

function validarEditar() {
    let ok = true;
    [['edit-nombre','err-edit-nombre','El nombre es obligatorio.'],
     ['edit-apellido','err-edit-apellido','El apellido es obligatorio.'],
     ['edit-telefono','err-edit-telefono','El teléfono es obligatorio.'],
    ].forEach(([fid, eid, msg]) => {
        const el = document.getElementById(fid);
        const er = document.getElementById(eid);
        if (er) er.textContent = '';
        if (el && el.value.trim() === '') { if (er) er.textContent = msg; ok = false; }
    });
    return ok;
}
</script>
</body>
</html>