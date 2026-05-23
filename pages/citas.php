<?php
$titulo_pagina = 'Citas';
require_once '../includes/db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $id_prop  = (int)$_POST['id_propietario'];
    $id_masc  = (int)$_POST['id_mascota'];
    $fecha    = $conn->real_escape_string($_POST['fecha_hora']);
    $tipo     = $conn->real_escape_string($_POST['tipo_cita']);
    $motivo   = $conn->real_escape_string(trim($_POST['motivo']));
    $estado   = $conn->real_escape_string($_POST['estado']);

    if (!$id_prop || !$id_masc || !$fecha) {
        $err = 'Propietario, mascota y fecha son obligatorios.';
    } else {
        $sql = "INSERT INTO Citas (id_propietario, id_mascota, fecha_hora, tipo_cita, motivo, estado)
                VALUES ($id_prop, $id_masc, '$fecha', '$tipo', '$motivo', '$estado')";
        if ($conn->query($sql)) {
            $msg = 'Cita registrada para el ' . date('d/m/Y H:i', strtotime($fecha)) . '.';
        } else {
            $err = 'Error al guardar: ' . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $conn->query("DELETE FROM Citas WHERE id_cita = $id");
    $msg = 'Cita eliminada.';
}

$propietarios = $conn->query("SELECT id_propietario, nombre, apellido FROM Propietarios ORDER BY nombre");
$mascotas_all = $conn->query("SELECT id_mascota, id_propietario, nombre FROM Mascotas ORDER BY nombre");
$mascotas_json = [];
while ($m = $mascotas_all->fetch_assoc()) {
    $mascotas_json[$m['id_propietario']][] = $m;
}

$citas = $conn->query("
    SELECT c.*, m.nombre AS mascota, CONCAT(p.nombre,' ',p.apellido) AS propietario
    FROM Citas c
    JOIN Mascotas m ON c.id_mascota = m.id_mascota
    JOIN Propietarios p ON c.id_propietario = p.id_propietario
    ORDER BY c.fecha_hora DESC
    LIMIT 50
");

require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Citas</div>
            <div class="page-sub">Agenda de la clínica</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">➕ Nueva cita</div>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <div class="form-grid">
                <div class="form-group">
                    <label>Propietario *</label>
                    <select name="id_propietario" id="sel_propietario" required onchange="filtrarMascotas()">
                        <option value="">— Seleccionar —</option>
                        <?php $propietarios->data_seek(0); while ($p = $propietarios->fetch_assoc()): ?>
                        <option value="<?= $p['id_propietario'] ?>">
                            <?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Mascota *</label>
                    <select name="id_mascota" id="sel_mascota" required>
                        <option value="">— Primero selecciona propietario —</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Fecha y hora *</label>
                    <input type="datetime-local" name="fecha_hora" required>
                </div>
                <div class="form-group">
                    <label>Tipo de cita</label>
                    <select name="tipo_cita">
                        <option value="consulta_general">Consulta general</option>
                        <option value="vacunacion">Vacunación</option>
                        <option value="revision">Revisión</option>
                        <option value="urgencia">Urgencia</option>
                        <option value="cirugia">Cirugía</option>
                        <option value="estetica">Estética</option>
                        <option value="desparasitacion">Desparasitación</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Motivo</label>
                    <input type="text" name="motivo" maxlength="50" placeholder="Ej: Revisión anual">
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="programada">Programada</option>
                        <option value="confirmada">Confirmada</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar cita</button>
                <button type="reset" class="btn btn-secondary">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">📅 Citas recientes</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Fecha</th><th>Mascota</th><th>Propietario</th><th>Tipo</th><th>Motivo</th><th>Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php if ($citas->num_rows === 0): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin citas registradas</td></tr>
            <?php else: while ($r = $citas->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_cita'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($r['fecha_hora'])) ?></td>
                    <td><strong><?= htmlspecialchars($r['mascota']) ?></strong></td>
                    <td><?= htmlspecialchars($r['propietario']) ?></td>
                    <td><span class="badge badge-gris"><?= htmlspecialchars($r['tipo_cita'] ?? '—') ?></span></td>
                    <td><?= htmlspecialchars($r['motivo'] ?? '—') ?></td>
                    <td><span class="badge badge-verde"><?= htmlspecialchars($r['estado'] ?? '—') ?></span></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_cita'] ?>" class="btn btn-danger"
                           style="font-size:12px; padding:5px 12px;"
                           onclick="return confirm('¿Eliminar esta cita?')">🗑</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
const mascotas = <?= json_encode($mascotas_json) ?>;

function filtrarMascotas() {
    const idProp = document.getElementById('sel_propietario').value;
    const sel = document.getElementById('sel_mascota');
    sel.innerHTML = '<option value="">— Seleccionar mascota —</option>';
    if (mascotas[idProp]) {
        mascotas[idProp].forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.id_mascota;
            opt.textContent = m.nombre;
            sel.appendChild(opt);
        });
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
