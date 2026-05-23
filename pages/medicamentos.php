<?php
$titulo_pagina = 'Medicamentos';
require_once '../includes/db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $nombre    = $conn->real_escape_string(trim($_POST['nombre']));
    $present   = $conn->real_escape_string(trim($_POST['presentacion']));
    $categ     = $conn->real_escape_string($_POST['categoria']);
    $stock     = (int)$_POST['stock'];
    $precio    = (float)$_POST['precio_unitario'];
    $receta    = isset($_POST['requiere_receta']) ? 1 : 0;

    if (!$nombre) {
        $err = 'El nombre del medicamento es obligatorio.';
    } else {
        $sql = "INSERT INTO Medicamentos (nombre, presentacion, categoria, stock, precio_unitario, requiere_receta)
                VALUES ('$nombre','$present','$categ',$stock,$precio,$receta)";
        if ($conn->query($sql)) {
            $msg = "Medicamento <strong>$nombre</strong> registrado.";
        } else {
            $err = 'Error: ' . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($conn->query("DELETE FROM Medicamentos WHERE id_medicamento = $id")) {
        $msg = 'Medicamento eliminado.';
    } else {
        $err = 'No se puede eliminar: está en recetas activas.';
    }
}

$medicamentos = $conn->query("SELECT * FROM Medicamentos ORDER BY nombre");
require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Medicamentos</div>
            <div class="page-sub">Inventario del consultorio</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">➕ Nuevo medicamento</div>
        <form method="POST">
            <input type="hidden" name="accion" value="guardar">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" maxlength="50" required placeholder="Ej: Amoxicilina">
                </div>
                <div class="form-group">
                    <label>Presentación</label>
                    <input type="text" name="presentacion" maxlength="30" placeholder="Ej: Tabletas 500mg">
                </div>
                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria">
                        <option value="">— Seleccionar —</option>
                        <option value="antibiotico">Antibiótico</option>
                        <option value="antiparasitario">Antiparasitario</option>
                        <option value="antiinflamatorio">Antiinflamatorio</option>
                        <option value="analgesico">Analgésico</option>
                        <option value="vacuna">Vacuna</option>
                        <option value="suplemento">Suplemento</option>
                        <option value="dermatologico">Dermatológico</option>
                        <option value="oftalmologico">Oftalmológico</option>
                        <option value="otro">Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Stock (unidades)</label>
                    <input type="number" name="stock" min="0" value="0">
                </div>
                <div class="form-group">
                    <label>Precio unitario ($)</label>
                    <input type="number" name="precio_unitario" step="0.01" min="0" placeholder="0.00">
                </div>
                <div class="form-group" style="justify-content:flex-end; padding-bottom:4px;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:14px; color:var(--texto);">
                        <input type="checkbox" name="requiere_receta" style="width:auto; accent-color:var(--verde);">
                        Requiere receta
                    </label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Guardar medicamento</button>
                <button type="reset" class="btn btn-secondary">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">💊 Inventario</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Nombre</th><th>Presentación</th><th>Categoría</th><th>Stock</th><th>Precio</th><th>Receta</th><th></th></tr>
            </thead>
            <tbody>
            <?php if ($medicamentos->num_rows === 0): ?>
                <tr><td colspan="8" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin medicamentos registrados</td></tr>
            <?php else: while ($r = $medicamentos->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_medicamento'] ?></td>
                    <td><strong><?= htmlspecialchars($r['nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($r['presentacion'] ?? '—') ?></td>
                    <td><span class="badge badge-gris"><?= htmlspecialchars($r['categoria'] ?? '—') ?></span></td>
                    <td><?= $r['stock'] ?? 0 ?> uds.</td>
                    <td>$<?= number_format($r['precio_unitario'], 2) ?></td>
                    <td><?= $r['requiere_receta'] ? '<span class="badge badge-verde">Sí</span>' : '<span class="badge badge-gris">No</span>' ?></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_medicamento'] ?>" class="btn btn-danger"
                           style="font-size:12px; padding:5px 12px;"
                           onclick="return confirm('¿Eliminar este medicamento?')">🗑</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
