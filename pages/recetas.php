<?php
$titulo_pagina = 'Recetas';
require_once '../includes/db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $id_cons = (int)$_POST['id_consulta'];
    $id_med  = (int)$_POST['id_medicamento'];
    $dosis   = $conn->real_escape_string(trim($_POST['dosis']));
    $frec    = $conn->real_escape_string(trim($_POST['frecuencia']));
    $dias    = (int)$_POST['durante_dias'];
    $inst    = $conn->real_escape_string(trim($_POST['instrucciones']));

    if (!$id_cons || !$id_med) {
        $err = 'Consulta y medicamento son obligatorios.';
    } else {
        $sql = "INSERT INTO Recetas (id_consulta, id_medicamento, dosis, frecuencia, durante_dias, instrucciones)
                VALUES ($id_cons, $id_med, '$dosis', '$frec', $dias, '$inst')";
        if ($conn->query($sql)) {
            $msg = 'Receta guardada correctamente.';
        } else {
            $err = 'Error: ' . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $conn->query("DELETE FROM Recetas WHERE id_receta = $id");
    $msg = 'Receta eliminada.';
}

$consultas    = $conn->query("SELECT co.id_consulta, m.nombre AS mascota, co.fecha FROM Consultas co JOIN Mascotas m ON co.id_mascota = m.id_mascota ORDER BY co.fecha DESC LIMIT 50");
$medicamentos = $conn->query("SELECT id_medicamento, nombre FROM Medicamentos ORDER BY nombre");
$recetas      = $conn->query("
    SELECT r.*, med.nombre AS medicamento, m.nombre AS mascota, co.fecha AS fecha_consulta
    FROM Recetas r
    JOIN Consultas co ON r.id_consulta = co.id_consulta
    JOIN Mascotas m ON co.id_mascota = m.id_mascota
    JOIN Medicamentos med ON r.id_medicamento = med.id_medicamento
    ORDER BY r.id_receta DESC LIMIT 50
");

require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Recetas</div>
            <div class="page-sub">Medicamentos recetados por consulta</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">➕ Nueva receta</div>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <div class="form-grid">
                <div class="form-group">
                    <label>Consulta *</label>
                    <select name="id_consulta" required>
                        <option value="">— Seleccionar —</option>
                        <?php while ($c = $consultas->fetch_assoc()): ?>
                        <option value="<?= $c['id_consulta'] ?>">
                            #<?= $c['id_consulta'] ?> — <?= htmlspecialchars($c['mascota']) ?> — <?= date('d/m/Y', strtotime($c['fecha'])) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Medicamento *</label>
                    <select name="id_medicamento" required>
                        <option value="">— Seleccionar —</option>
                        <?php while ($m = $medicamentos->fetch_assoc()): ?>
                        <option value="<?= $m['id_medicamento'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Dosis</label>
                    <input type="text" name="dosis" maxlength="30" placeholder="Ej: 1 tableta">
                </div>
                <div class="form-group">
                    <label>Frecuencia</label>
                    <input type="text" name="frecuencia" maxlength="30" placeholder="Ej: Cada 12 horas">
                </div>
                <div class="form-group">
                    <label>Duración (días)</label>
                    <input type="number" name="durante_dias" min="1" placeholder="Ej: 7">
                </div>
                <div class="form-group full">
                    <label>Instrucciones especiales</label>
                    <textarea name="instrucciones" placeholder="Ej: Administrar con alimento..."></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar receta</button>
                <button type="reset" class="btn btn-secondary">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">📝 Recetas emitidas</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Mascota</th><th>Medicamento</th><th>Dosis</th><th>Frecuencia</th><th>Días</th><th>Consulta</th><th></th></tr>
            </thead>
            <tbody>
            <?php if ($recetas->num_rows === 0): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin recetas registradas</td></tr>
            <?php else: while ($r = $recetas->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_receta'] ?></td>
                    <td><strong><?= htmlspecialchars($r['mascota']) ?></strong></td>
                    <td><?= htmlspecialchars($r['medicamento']) ?></td>
                    <td><?= htmlspecialchars($r['dosis'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($r['frecuencia'] ?? '—') ?></td>
                    <td><?= $r['durante_dias'] ? $r['durante_dias'] . ' días' : '—' ?></td>
                    <td><?= date('d/m/Y', strtotime($r['fecha_consulta'])) ?></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_receta'] ?>" class="btn btn-danger"
                           style="font-size:12px; padding:5px 12px;"
                           onclick="return confirm('¿Eliminar esta receta?')">🗑</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
