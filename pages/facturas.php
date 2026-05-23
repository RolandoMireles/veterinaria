<?php
$titulo_pagina = 'Facturas';
require_once '../includes/db.php';

$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $id_cons  = (int)$_POST['id_consulta'];
    $id_prop  = (int)$_POST['id_propietario'];
    $subtotal = (float)$_POST['subtotal'];
    $descuento= (float)$_POST['descuento'];
    $total    = round($subtotal - $descuento, 2);
    $metodo   = $conn->real_escape_string($_POST['metodo_pago']);
    $estado   = $conn->real_escape_string($_POST['estado']);

    if (!$id_cons || !$id_prop) {
        $err = 'Consulta y propietario son obligatorios.';
    } else {
        $sql = "INSERT INTO Facturas (id_consulta, id_propietario, emision, subtotal, descuento, total, metodo_pago, estado)
                VALUES ($id_cons, $id_prop, NOW(), $subtotal, $descuento, $total, '$metodo', '$estado')";
        if ($conn->query($sql)) {
            $msg = "Factura por $" . number_format($total, 2) . " registrada.";
        } else {
            $err = 'Error: ' . $conn->error;
        }
    }
}

if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $conn->query("DELETE FROM Facturas WHERE id_factura = $id");
    $msg = 'Factura eliminada.';
}

$consultas    = $conn->query("SELECT co.id_consulta, m.nombre AS mascota, co.fecha FROM Consultas co JOIN Mascotas m ON co.id_mascota = m.id_mascota ORDER BY co.fecha DESC LIMIT 50");
$propietarios = $conn->query("SELECT id_propietario, nombre, apellido FROM Propietarios ORDER BY nombre");
$facturas     = $conn->query("
    SELECT f.*, CONCAT(p.nombre,' ',p.apellido) AS propietario, m.nombre AS mascota
    FROM Facturas f
    JOIN Propietarios p ON f.id_propietario = p.id_propietario
    JOIN Consultas co ON f.id_consulta = co.id_consulta
    JOIN Mascotas m ON co.id_mascota = m.id_mascota
    ORDER BY f.emision DESC LIMIT 50
");

require_once '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Facturas</div>
            <div class="page-sub">Cobros y pagos de la clínica</div>
        </div>
    </div>

    <?php if ($msg): ?><div class="alert alert-success">✔ <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= $err ?></div><?php endif; ?>

    <div class="card">
        <div class="card-title">➕ Nueva factura</div>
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
                    <label>Subtotal ($)</label>
                    <input type="number" name="subtotal" id="subtotal" step="0.01" min="0" value="0" oninput="calcTotal()">
                </div>
                <div class="form-group">
                    <label>Descuento ($)</label>
                    <input type="number" name="descuento" id="descuento" step="0.01" min="0" value="0" oninput="calcTotal()">
                </div>
                <div class="form-group">
                    <label>Total calculado</label>
                    <input type="text" id="total_display" value="$0.00" readonly style="background:var(--gris); font-weight:600; color:var(--verde);">
                </div>
                <div class="form-group">
                    <label>Método de pago</label>
                    <select name="metodo_pago">
                        <option value="efectivo">Efectivo</option>
                        <option value="tarjeta_debito">Tarjeta débito</option>
                        <option value="tarjeta_credito">Tarjeta crédito</option>
                        <option value="transferencia">Transferencia</option>
                        <option value="otro">Otro</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="pagada">Pagada</option>
                        <option value="pendiente">Pendiente</option>
                        <option value="parcial">Pago parcial</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">💾 Emitir factura</button>
                <button type="reset" class="btn btn-secondary" onclick="setTimeout(calcTotal,10)">Limpiar</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">🧾 Facturas emitidas</div>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Fecha</th><th>Mascota</th><th>Propietario</th><th>Subtotal</th><th>Descuento</th><th>Total</th><th>Método</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
            <?php if ($facturas->num_rows === 0): ?>
                <tr><td colspan="10" style="text-align:center; color:var(--texto-suave); padding:2rem;">Sin facturas registradas</td></tr>
            <?php else: while ($r = $facturas->fetch_assoc()): ?>
                <tr>
                    <td style="color:var(--texto-suave)"><?= $r['id_factura'] ?></td>
                    <td><?= date('d/m/Y', strtotime($r['emision'])) ?></td>
                    <td><strong><?= htmlspecialchars($r['mascota']) ?></strong></td>
                    <td><?= htmlspecialchars($r['propietario']) ?></td>
                    <td>$<?= number_format($r['subtotal'], 2) ?></td>
                    <td>$<?= number_format($r['descuento'], 2) ?></td>
                    <td style="font-weight:600; color:var(--verde);">$<?= number_format($r['total'], 2) ?></td>
                    <td><span class="badge badge-gris"><?= htmlspecialchars($r['metodo_pago']) ?></span></td>
                    <td><span class="badge <?= $r['estado'] === 'pagada' ? 'badge-verde' : 'badge-gris' ?>"><?= $r['estado'] ?></span></td>
                    <td>
                        <a href="?eliminar=<?= $r['id_factura'] ?>" class="btn btn-danger"
                           style="font-size:12px; padding:5px 12px;"
                           onclick="return confirm('¿Eliminar esta factura?')">🗑</a>
                    </td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
function calcTotal() {
    const sub  = parseFloat(document.getElementById('subtotal').value) || 0;
    const desc = parseFloat(document.getElementById('descuento').value) || 0;
    const total = Math.max(0, sub - desc);
    document.getElementById('total_display').value = '$' + total.toFixed(2);
}
</script>

<?php require_once '../includes/footer.php'; ?>
