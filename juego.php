<?php
declare(strict_types=1);

require __DIR__ . '/funciones.php';
require_once __DIR__ . '/vistas/ascii.php';
iniciarSesion();

if (!hayPartidaActiva()) {
    redirigir('index.php');
}

// PRG: cada POST termina en redirección, así F5 no reenvía la letra.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = is_string($_POST['accion'] ?? null) ? $_POST['accion'] : 'enviar';

    if ($accion === 'nueva') {
        reiniciarPartida();
    } else {
        procesarLetra(is_string($_POST['letra'] ?? null) ? $_POST['letra'] : '');
    }
    redirigir('juego.php');
}

$partida = obtenerPartida();
$mensaje = leerMensaje();
$terminada = $partida['estado'] !== 'jugando';
$titulo = 'Juego del Ahorcado';
require __DIR__ . '/vistas/cabecera.php';
?>
<pre class="arte"><?= e(asciiTexto('JUEGO DEL') . "\n\n" . asciiTexto('AHORCADO')) ?></pre>

<p class="info">
    Nivel <?= e(NOMBRES_NIVEL[$partida['nivel']]) ?> ·
    La palabra tiene <?= count($partida['mascara']) ?> caracteres ·
    Vidas iniciales: <?= $partida['vidas_iniciales'] ?>
</p>

<p class="pista">Pista: <span><?= e(mascaraComoTexto($partida['mascara'])) ?></span></p>

<?php if (!$terminada): ?>
    <p class="info"><?= e(textoVidas($partida['vidas'])) ?></p>

    <?php if ($mensaje !== null): ?>
        <p class="mensaje"><?= e($mensaje) ?></p>
    <?php endif; ?>

    <form method="post" action="juego.php" class="formulario">
        <label for="letra">Introduce una letra:</label>
        <input type="text" id="letra" name="letra" autocomplete="off" autofocus>
        <div class="botones">
            <button type="submit" name="accion" value="enviar">Enviar</button>
            <button type="reset">Borrar</button>
        </div>
    </form>

    <form method="post" action="despedida.php" class="botones">
        <button type="submit">Salir</button>
    </form>
<?php else: ?>
    <pre class="arte"><?= e(asciiTexto($partida['estado'] === 'ganada' ? 'YOU WIN' : 'YOU LOSE')) ?></pre>

    <p class="palabra">La palabra era: <strong><?= e($partida['palabra']) ?></strong></p>

    <div class="fila">
        <form method="post" action="juego.php">
            <button type="submit" name="accion" value="nueva">Jugar otra vez</button>
        </form>
        <form method="post" action="despedida.php">
            <button type="submit">Salir</button>
        </form>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/vistas/pie.php'; ?>
