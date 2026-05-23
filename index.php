<?php
$titulo_pagina = 'Inicio';
require_once 'includes/db.php';
require_once 'includes/header.php';

$propietarios = $conn->query("SELECT COUNT(*) AS total FROM Propietarios")->fetch_assoc()['total'];
$mascotas     = $conn->query("SELECT COUNT(*) AS total FROM Mascotas")->fetch_assoc()['total'];
$citas_hoy    = $conn->query("SELECT COUNT(*) AS total FROM Citas WHERE DATE(fecha_hora) = CURDATE()")->fetch_assoc()['total'];
$consultas    = $conn->query("SELECT COUNT(*) AS total FROM Consultas")->fetch_assoc()['total'];
?>

<div class="container">
    <div class="page-header">
        <div>
            <div class="page-title">Panel general</div>
            <div class="page-sub"><?= date('l, d \d\e F \d\e Y') ?></div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px,1fr)); gap:1rem; margin-bottom:2rem;">
        <?php
        $stats = [
            ['Propietarios', $propietarios, '👤', 'pages/propietarios.php'],
            ['Mascotas',     $mascotas,     '🐾', 'pages/mascotas.php'],
            ['Citas hoy',    $citas_hoy,    '📅', 'pages/citas.php'],
            ['Consultas',    $consultas,    '🩺', 'pages/consultas.php'],
        ];
        foreach ($stats as [$label, $val, $icon, $link]): ?>
        <a href="<?= $link ?>" style="text-decoration:none;">
            <div class="card" style="text-align:center; padding:1.5rem; cursor:pointer; transition:box-shadow 0.15s;" onmouseover="this.style.boxShadow='0 4px 20px rgba(0,0,0,0.12)'" onmouseout="this.style.boxShadow=''">
                <div style="font-size:28px; margin-bottom:8px;"><?= $icon ?></div>
                <div style="font-size:28px; font-weight:700; color:var(--verde);"><?= $val ?></div>
                <div style="font-size:13px; color:var(--texto-suave); margin-top:4px;"><?= $label ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-title">📋 Próximas citas</div>
        <?php
        $citas = $conn->query("
            SELECT c.fecha_hora, c.tipo_cita, c.estado,
                   m.nombre AS mascota,
                   CONCAT(p.nombre, ' ', p.apellido) AS propietario
            FROM Citas c
            JOIN Mascotas m ON c.id_mascota = m.id_mascota
            JOIN Propietarios p ON c.id_propietario = p.id_propietario
            WHERE c.fecha_hora >= NOW()
            ORDER BY c.fecha_hora ASC
            LIMIT 8
        ");
        ?>
        <div class="tabla-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha y hora</th>
                    <th>Mascota</th>
                    <th>Propietario</th>
                    <th>Tipo</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($citas->num_rows === 0): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--texto-suave); padding:2rem;">No hay citas próximas</td></tr>
            <?php else: while ($r = $citas->fetch_assoc()): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($r['fecha_hora'])) ?></td>
                    <td><?= htmlspecialchars($r['mascota']) ?></td>
                    <td><?= htmlspecialchars($r['propietario']) ?></td>
                    <td><span class="badge badge-gris"><?= htmlspecialchars($r['tipo_cita']) ?></span></td>
                    <td><span class="badge badge-verde"><?= htmlspecialchars($r['estado']) ?></span></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
