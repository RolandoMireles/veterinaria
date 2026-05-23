<?php
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VetClinic — <?= $titulo_pagina ?? 'Panel' ?></title>
    <link rel="stylesheet" href="/veterinaria/assets/css/style.css">
</head>
<body>
<nav>
    <a class="brand" href="/veterinaria/index.php">🐾 VetClinic</a>
    <a href="/veterinaria/pages/propietarios.php"     class="<?= $pagina_actual === 'propietarios.php' ? 'active' : '' ?>">Propietarios</a>
    <a href="/veterinaria/pages/mascotas.php"         class="<?= $pagina_actual === 'mascotas.php' ? 'active' : '' ?>">Mascotas</a>
    <a href="/veterinaria/pages/citas.php"            class="<?= $pagina_actual === 'citas.php' ? 'active' : '' ?>">Citas</a>
    <a href="/veterinaria/pages/consultas.php"        class="<?= $pagina_actual === 'consultas.php' ? 'active' : '' ?>">Consultas</a>
    <a href="/veterinaria/pages/medicamentos.php"     class="<?= $pagina_actual === 'medicamentos.php' ? 'active' : '' ?>">Medicamentos</a>
    <a href="/veterinaria/pages/recetas.php"          class="<?= $pagina_actual === 'recetas.php' ? 'active' : '' ?>">Recetas</a>
    <a href="/veterinaria/pages/facturas.php"         class="<?= $pagina_actual === 'facturas.php' ? 'active' : '' ?>">Facturas</a>
</nav>
