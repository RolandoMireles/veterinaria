<?php
$titulo_pagina = 'Consultas';
require_once '../includes/db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $id_cita  = $_POST['id_cita'] ? (int)$_POST['id_cita'] : 'NULL';
    $id_masc  = (int)$_POST['id_mascota'];
    $temp     = (float)$_POST['temperatura'];
    $peso     = (float)$_POST['peso'];
    $diag     = $conn->real_escape_string(trim($_POST['diagnostico']));
    $trat     = $conn->real_escape_string(trim($_POST['tratamiento']));
    $obs      = $conn->real_escape_string(trim($_POST['observaciones']));

    if (!$id_masc) {
        $err = 'La mascota es obligatoria.';
    } else {
        $sql = "INSERT INTO Consultas (id_cita, id_mascota, fecha, temperatura, peso, diagnostico, tratamiento, observaciones)
                VALUES ($id_cita, $id_masc, NOW(), $temp, $peso, '$diag', '$trat', '$obs')";
        if ($conn->query($sql)) {
            $msg = 'Consulta registrada correctamente.';
        } else {
            $err = 'Error: ' . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $conn->query("DELETE FROM Consultas WHERE id_consulta = $id");
    $msg = 'Consulta eliminada.';
}

$mascotas  = $conn->query("SELECT id_mascota, nombre FROM Mascotas ORDER BY nombre");
$citas_pen = $conn->query("SELECT c.id_cita, m.nombre AS mascota, c.fecha_hora FROM Citas c JOIN Mascotas m ON c.id_mascota = m.id_mascota WHERE c.estado != 'cancelada' ORDER BY c.fecha_hora DESC LIMIT 30");
$consultas = $conn->query("
    SELECT co.*, m.nombre AS mascota,
           CASE WHEN co.id_cita IS NULL THEN 'Directa' ELSE CONCAT('Cita #', co.id_cita) END AS origen
    FROM Consultas co
    JOIN Mascotas m ON co.id_mascota = m.id_mascota
    ORDER BY co.fecha DESC LIMIT 50
");

require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Consultas</div>
            <div class="page-sub">Historia clínica de pacientes</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">🩺 Nueva consulta</div>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <div class="form-grid">
                <div class="form-group">
                    <label>Mascota *</label>
                    <select name="id_mascota" required>
                        <option value="">— Seleccionar —</option>
                        <?php while ($m = $mascotas->fetch_assoc()): ?>
                        <option value="<?= $m['id_mascota'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Cita asociada <small style="color:var(--texto-suave)">(opcional)</small></label>
                    <select name="id_cita">
                        <option value="">— Sin cita (entrada directa) —</option>
                        <?php while ($c = $citas_pen->fetch_assoc()): ?>
                        <option value="<?= $c['id_cita'] ?>">
                            #<?= $c['id_cita'] ?> — <?= htmlspecialchars($c['mascota']) ?> — <?= date('d/m/Y H:i', strtotime($c['fecha_hora'])) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Temperatura (°C)</label>
                    <input type="number" name="temperatura" step="0.1" min="30" max="45" placeholder="Ej: 38.5">
                </div>
                <div class="form-group">
                    <label>Peso actual (kg)</label>
                    <input type="number" name="peso" step="0.01" min="0" placeholder="Ej: 5.20">
                </div>
                <div class="form-group full">
                    <label>Diagnóstico</label>
                    <textarea name="diagnostico" placeholder="Descripción del diagnóstico clínico..."></textarea>
                </div>
                <div class="form-group full">
                    <label>Tratamiento</label>
                    <textarea name="tratamiento" placeholder="Plan de tratamiento indicado..."></textarea>
                </div>
                <div class="form-group full">
                    <label>Observaciones</label>
                    <textarea name="observaciones" placeholder="Notas adicionales..."></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar consulta</button>
                <button type="reset" class="btn btn-secondary">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">📋 Consultas recientes</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Fecha</th><th>Mascota</th><th>Origen</th><th>Temp.</th><th>Peso</th><th>Diagnóstico</th><th></th></tr>
            </thead>
            <tbody>
            <?php if ($consultas->num_rows === 0): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin consultas registradas</td></tr>
            <?php else: while ($r = $consultas->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_consulta'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td>
                    <td><strong><?= htmlspecialchars($r['mascota']) ?></strong></td>
                    <td><span class="badge <?= $r['id_cita'] ? 'badge-verde' : 'badge-gris' ?>"><?= $r['origen'] ?></span></td>
                    <td><?= $r['temperatura'] ? $r['temperatura'] . '°C' : '—' ?></td>
                    <td><?= $r['peso'] ? $r['peso'] . ' kg' : '—' ?></td>
                    <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($r['diagnostico'] ?? '—') ?></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_consulta'] ?>" class="btn btn-danger"
                           style="font-size:12px; padding:5px 12px;"
                           onclick="return confirm('¿Eliminar esta consulta?')">🗑</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
