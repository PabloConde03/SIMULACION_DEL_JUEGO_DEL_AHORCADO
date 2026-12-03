<?php
declare(strict_types=1);

require __DIR__ . '/funciones.php';
require_once __DIR__ . '/vistas/ascii.php';
iniciarSesion();

$prefs = leerPreferencias();
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$nombre = $prefs['nombre'] ?? '';
$nivel = $prefs['nivel'] ?? NIVEL_POR_DEFECTO;
$error = null;

if ($esPost) {
    $nombreEnviado = is_string($_POST['nombre'] ?? null) ? $_POST['nombre'] : '';
    $nivelEnviado = is_string($_POST['nivel'] ?? null) ? $_POST['nivel'] : '';
    $nombreLimpio = nombreValido($nombreEnviado);

    if ($nombreLimpio === null) {
        $error = 'Escribe un nombre (entre 1 y ' . NOMBRE_MAX . ' caracteres).';
    } elseif (!nivelValido($nivelEnviado)) {
        $error = 'Selecciona un nivel de dificultad válido.';
    } else {
        guardarPreferencias($nombreLimpio, $nivelEnviado);
        iniciarPartida($nivelEnviado);
        redirigir('juego.php');
    }

    // Se repinta el formulario con lo que escribió el usuario (escapado en la vista).
    $nombre = $nombreEnviado;
    $nivel = nivelValido($nivelEnviado) ? $nivelEnviado : NIVEL_POR_DEFECTO;
}

$mostrarBienvenida = !$esPost && $prefs['nombre'] !== null;
$titulo = 'Juego del Ahorcado';
require __DIR__ . '/vistas/cabecera.php';
?>
<pre class="arte"><?= e(asciiTexto('AHORCADO')) ?></pre>

<?php if ($mostrarBienvenida): ?>
    <p class="saludo">Bienvenido de nuevo <?= e($nombre) ?></p>
<?php endif; ?>

<?php if ($error !== null): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<form method="post" action="index.php" class="formulario">
    <label for="nombre">Nombre:</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>"
           maxlength="<?= NOMBRE_MAX ?>" autocomplete="given-name" autofocus>

    <label for="nivel">Selecciona dificultad:</label>
    <select id="nivel" name="nivel">
        <?php foreach (NIVELES as $clave => $vidas): ?>
            <option value="<?= e($clave) ?>"<?= $clave === $nivel ? ' selected' : '' ?>>
                <?= e(NOMBRES_NIVEL[$clave]) ?> (<?= $vidas ?> vidas)
            </option>
        <?php endforeach; ?>
    </select>

    <div class="botones">
        <button type="submit">Jugar</button>
    </div>
</form>

<form method="post" action="despedida.php" class="botones">
    <button type="submit">Salir</button>
</form>
<?php require __DIR__ . '/vistas/pie.php'; ?>
