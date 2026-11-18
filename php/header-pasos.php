<?php
/**
 * Header del flujo de compra con los pasos (ENTRADAS > ASIENTOS > PAGO > CONFIRMACIÓN).
 * Uso en la vista:  $pasoActual = 3;  include 'php/header-pasos.php';
 * Los pasos previos son enlaces; el actual resalta con la clase "activo".
 */
$pasoActual = $pasoActual ?? 1;

$pasos = [
    ['etiqueta' => 'ENTRADAS',     'href' => 'index.php'],
    ['etiqueta' => 'ASIENTOS',     'href' => 'reserva.php'],
    ['etiqueta' => 'PAGO',         'href' => 'pago.php'],
    ['etiqueta' => 'CONFIRMACIÓN', 'href' => 'confirmar.php'],
];
?>
<header class="header-reserva">
    <div class="contenedor-nav-reserva">
        <a href="index.php" class="logo">CINE<span>FILO</span></a>
        <div class="pasos-compra-header">
            <?php foreach ($pasos as $indice => $paso): ?>
                <?php if ($indice > 0): ?>
                <span class="flecha">&gt;</span>
                <?php endif; ?>
                <?php if ($indice + 1 < $pasoActual): ?>
                <a href="<?= $paso['href'] ?>" class="paso-item"><?= $paso['etiqueta'] ?></a>
                <?php elseif ($indice + 1 === $pasoActual): ?>
                <span class="paso-item activo"><?= $paso['etiqueta'] ?></span>
                <?php else: ?>
                <span class="paso-item"><?= $paso['etiqueta'] ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</header>
