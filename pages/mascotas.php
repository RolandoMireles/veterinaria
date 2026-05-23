<?php
$titulo_pagina = 'Mascotas';
require_once '../includes/db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $id_prop   = (int)$_POST['id_propietario'];
    $nombre    = $conn->real_escape_string(trim($_POST['nombre']));
    $especie   = $conn->real_escape_string($_POST['especie']);
    $raza      = $conn->real_escape_string(trim($_POST['raza']));
    $color     = $conn->real_escape_string(trim($_POST['color']));
    $sexo      = $conn->real_escape_string($_POST['sexo']);
    $peso      = (float)$_POST['peso'];
    $fnac      = $conn->real_escape_string($_POST['fecha_nacimiento']);
    $esteril   = isset($_POST['esterilizado']) ? 1 : 0;
    $alergias  = $conn->real_escape_string(trim($_POST['alergias']));

    if (!$nombre || !$id_prop) {
        $err = 'Nombre y propietario son obligatorios.';
    } else {
        $fnac_val = $fnac ? "'$fnac'" : 'NULL';
        $sql = "INSERT INTO Mascotas (id_propietario, nombre, especie, raza, color, sexo, peso, fecha_nacimiento, esterilizado, alergias)
                VALUES ($id_prop, '$nombre', '$especie', '$raza', '$color', '$sexo', $peso, $fnac_val, $esteril, '$alergias')";
        if ($conn->query($sql)) {
            $msg = "Mascota <strong>$nombre</strong> registrada correctamente.";
        } else {
            $err = 'Error al guardar: ' . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($conn->query("DELETE FROM Mascotas WHERE id_mascota = $id")) {
        $msg = 'Mascota eliminada.';
    } else {
        $err = 'No se puede eliminar: tiene citas o consultas asociadas.';
    }
}

$propietarios = $conn->query("SELECT id_propietario, nombre, apellido FROM Propietarios ORDER BY nombre");
$mascotas = $conn->query("
    SELECT m.*, CONCAT(p.nombre,' ',p.apellido) AS dueno
    FROM Mascotas m
    JOIN Propietarios p ON m.id_propietario = p.id_propietario
    ORDER BY m.id_mascota DESC
");

require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Mascotas</div>
            <div class="page-sub">Pacientes registrados en la clínica</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">➕ Nueva mascota</div>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <div class="form-grid">
                <div class="form-group">
                    <label>Propietario *</label>
                    <select name="id_propietario" required>
                        <option value="">— Seleccionar —</option>
                        <?php while ($p = $propietarios->fetch_assoc()): ?>
                        <option value="<?= $p['id_propietario'] ?>">
                            <?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nombre de la mascota *</label>
                    <input type="text" name="nombre" maxlength="50" required placeholder="Ej: Luna">
                </div>
                <div class="form-group">
                    <label>Especie</label>
                    <select name="especie">
                        <option value="">— Seleccionar —</option>
                        <option value="perro">Perro</option>
                        <option value="gato">Gato</option>
                        <option value="ave">Ave</option>
                        <option value="conejo">Conejo</option>
                        <option value="reptil">Reptil</option>
                        <option value="roedor">Roedor</option>
                        <option value="otro">Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Raza</label>
                    <input type="text" name="raza" maxlength="30" placeholder="Ej: Labrador">
                </div>
                <div class="form-group">
                    <label>Color</label>
                    <input type="text" name="color" maxlength="30" placeholder="Ej: Negro con blanco">
                </div>
                <div class="form-group">
                    <label>Sexo</label>
                    <select name="sexo">
                        <option value="">— Seleccionar —</option>
                        <option value="M">Macho</option>
                        <option value="H">Hembra</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Peso (kg)</label>
                    <input type="number" name="peso" step="0.01" min="0" max="999" placeholder="Ej: 4.50">
                </div>
                <div class="form-group">
                    <label>Fecha de nacimiento</label>
                    <input type="date" name="fecha_nacimiento">
                </div>
                <div class="form-group full">
                    <label>Alergias conocidas</label>
                    <textarea name="alergias" placeholder="Describe alergias o escribe 'Ninguna'..."></textarea>
                </div>
                <div class="form-group full">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:14px; color:var(--texto);">
                        <input type="checkbox" name="esterilizado" style="width:auto; accent-color:var(--verde);">
                        Esterilizado / castrado
                    </label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar mascota</button>
                <button type="reset" class="btn btn-secondary">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">🐾 Mascotas registradas</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Especie / Raza</th>
                    <th>Sexo</th>
                    <th>Peso</th>
                    <th>Dueño</th>
                    <th>Esterilizado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($mascotas->num_rows === 0): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin mascotas registradas</td></tr>
            <?php else: while ($r = $mascotas->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_mascota'] ?></td>
                    <td><strong><?= htmlspecialchars($r['nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($r['especie'] ?? '—') ?><?= $r['raza'] ? ' / ' . htmlspecialchars($r['raza']) : '' ?></td>
                    <td><?= $r['sexo'] === 'M' ? '♂ Macho' : ($r['sexo'] === 'H' ? '♀ Hembra' : '—') ?></td>
                    <td><?= $r['peso'] ? $r['peso'] . ' kg' : '—' ?></td>
                    <td><?= htmlspecialchars($r['dueno']) ?></td>
                    <td><?= $r['esterilizado'] ? '<span class="badge badge-verde">Sí</span>' : '<span class="badge badge-gris">No</span>' ?></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_mascota'] ?>"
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
