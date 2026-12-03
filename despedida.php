<?php
declare(strict_types=1);

require __DIR__ . '/funciones.php';
require_once __DIR__ . '/vistas/ascii.php';

// Leer antes de destruir nada: las cookies de preferencias sobreviven a Salir.
$prefs = leerPreferencias();
terminarPartida();

$titulo = 'Hasta luego';
require __DIR__ . '/vistas/cabecera.php';
?>
<pre class="arte"><?= e(asciiTexto('ADIOS')) ?></pre>

<p class="info">
    <?php if ($prefs['nombre'] !== null): ?>
        Hasta pronto, <?= e($prefs['nombre']) ?>.
    <?php else: ?>
        Gracias por jugar.
    <?php endif; ?>
</p>

<div class="botones">
    <a class="boton" href="index.php">Volver a jugar</a>
</div>
<?php require __DIR__ . '/vistas/pie.php'; ?>
