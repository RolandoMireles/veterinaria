<?php
$titulo_pagina = 'Propietarios';
require_once '../includes/db.php';

$msg = $err = '';

// INSERT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $nombre   = $conn->real_escape_string(trim($_POST['nombre']));
    $apellido = $conn->real_escape_string(trim($_POST['apellido']));
    $telefono = $conn->real_escape_string(trim($_POST['telefono']));
    $correo   = $conn->real_escape_string(trim($_POST['correo']));
    $notas    = $conn->real_escape_string(trim($_POST['notas']));

    if (!$nombre || !$apellido) {
        $err = 'Nombre y apellido son obligatorios.';
    } else {
        $sql = "INSERT INTO Propietarios (nombre, apellido, telefono, correo, fecha_registro, notas)
                VALUES ('$nombre','$apellido','$telefono','$correo', NOW(), '$notas')";
        if ($conn->query($sql)) {
            $msg = "Propietario <strong>$nombre $apellido</strong> registrado correctamente.";
        } else {
            $err = 'Error al guardar: ' . $conn->error;
        }
    }
}

// DELETE
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($conn->query("DELETE FROM Propietarios WHERE id_propietario = $id")) {
        $msg = 'Propietario eliminado.';
    } else {
        $err = 'No se puede eliminar: tiene mascotas o citas asociadas.';
    }
}

$propietarios = $conn->query("SELECT * FROM Propietarios ORDER BY id_propietario DESC");
require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Propietarios</div>
            <div class="page-sub">Registro de dueños de mascotas</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">➕ Nuevo propietario</div>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" maxlength="30" required placeholder="Ej: María">
                </div>
                <div class="form-group">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" maxlength="30" required placeholder="Ej: González">
                </div>
                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="tel" name="telefono" maxlength="30" placeholder="Ej: 444 123 4567">
                </div>
                <div class="form-group">
                    <label>Correo electrónico</label>
                    <input type="email" name="correo" maxlength="100" placeholder="correo@ejemplo.com">
                </div>
                <div class="form-group full">
                    <label>Notas</label>
                    <textarea name="notas" placeholder="Observaciones adicionales..."></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar propietario</button>
                <button type="reset" class="btn btn-secondary">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">👥 Propietarios registrados</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                    <th>Registro</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($propietarios->num_rows === 0): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin registros aún</td></tr>
            <?php else: while ($r = $propietarios->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_propietario'] ?></td>
                    <td><strong><?= htmlspecialchars($r['nombre'] . ' ' . $r['apellido']) ?></strong></td>
                    <td><?= htmlspecialchars($r['telefono'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($r['correo'] ?? '—') ?></td>
                    <td><?= $r['fecha_registro'] ? date('d/m/Y', strtotime($r['fecha_registro'])) : '—' ?></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_propietario'] ?>"
                           class="btn btn-danger"
                           style="font-size:12px; padding:5px 12px;"
                           onclick="return confirm('¿Eliminar a <?= htmlspecialchars($r['nombre']) ?>?')">
                           🗑 Eliminar
                        </a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
