<?php
declare(strict_types=1);

error_reporting(E_ALL);

/* ---------- Configuración ---------- */

const NIVELES = ['facil' => 7, 'intermedio' => 6, 'dificil' => 5];
const NOMBRES_NIVEL = ['facil' => 'Fácil', 'intermedio' => 'Intermedio', 'dificil' => 'Difícil'];
const NIVEL_POR_DEFECTO = 'facil';
const NOMBRE_MAX = 30;
const COOKIE_NOMBRE = 'ahorcado_nombre';
const COOKIE_NIVEL = 'ahorcado_nivel';
const COOKIE_DURACION = 7 * 24 * 60 * 60; // 1 semana

class CaracterNoPermitidoException extends InvalidArgumentException {}

/* ---------- Utilidades generales ---------- */

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function textoVidas(int $vidas): string
{
    return $vidas === 1 ? 'Te queda 1 vida.' : "Te quedan {$vidas} vidas.";
}

/* ---------- Palabras y niveles ---------- */

function cargarPalabras(): array
{
    return require __DIR__ . '/palabras.php';
}

function elegirPalabraAleatoria(array $palabras): string
{
    return $palabras[random_int(0, count($palabras) - 1)];
}

function nivelValido(string $nivel): bool
{
    return array_key_exists($nivel, NIVELES);
}

function vidasPorNivel(string $nivel): int
{
    return NIVELES[nivelValido($nivel) ? $nivel : NIVEL_POR_DEFECTO];
}

/* ---------- Validación del nombre ---------- */

function nombreValido(string $nombre): ?string
{
    $limpio = trim($nombre);
    if ($limpio === '' || mb_strlen($limpio, 'UTF-8') > NOMBRE_MAX) {
        return null;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $limpio) === 1) {
        return null;
    }
    return $limpio;
}

/* ---------- Cookies de preferencias (1 semana) ---------- */

function opcionesCookie(int $expira): array
{
    return [
        'expires'  => $expira,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function guardarPreferencias(string $nombre, string $nivel): void
{
    $expira = time() + COOKIE_DURACION;
    setcookie(COOKIE_NOMBRE, $nombre, opcionesCookie($expira));
    setcookie(COOKIE_NIVEL, $nivel, opcionesCookie($expira));
}

/** Devuelve ['nombre' => ?string, 'nivel' => ?string], ya validado. */
function leerPreferencias(): array
{
    $nombre = null;
    $nivel = null;

    if (isset($_COOKIE[COOKIE_NOMBRE]) && is_string($_COOKIE[COOKIE_NOMBRE])) {
        $nombre = nombreValido($_COOKIE[COOKIE_NOMBRE]);
    }
    if (isset($_COOKIE[COOKIE_NIVEL]) && is_string($_COOKIE[COOKIE_NIVEL])
        && nivelValido($_COOKIE[COOKIE_NIVEL])) {
        $nivel = $_COOKIE[COOKIE_NIVEL];
    }

    return ['nombre' => $nombre, 'nivel' => $nivel];
}

/* ---------- Partida en $_SESSION['partida'] ---------- */

function hayPartidaActiva(): bool
{
    return isset($_SESSION['partida']) && is_array($_SESSION['partida']);
}

function obtenerPartida(): array
{
    return hayPartidaActiva() ? $_SESSION['partida'] : [];
}

function iniciarPartida(string $nivel): void
{
    $palabra = elegirPalabraAleatoria(cargarPalabras());
    $vidas = vidasPorNivel($nivel);

    $_SESSION['partida'] = [
        'palabra'         => $palabra,
        'mascara'         => crearMascara($palabra),
        'vidas'           => $vidas,
        'vidas_iniciales' => $vidas,
        'nivel'           => nivelValido($nivel) ? $nivel : NIVEL_POR_DEFECTO,
        'estado'          => 'jugando',
        'mensaje'         => null,
    ];
}

function reiniciarPartida(): void
{
    $nivel = obtenerPartida()['nivel'] ?? NIVEL_POR_DEFECTO;
    iniciarPartida($nivel);
}

/** Lee el mensaje flash y lo borra, para que F5 no lo repita. */
function leerMensaje(): ?string
{
    if (!hayPartidaActiva()) {
        return null;
    }
    $mensaje = $_SESSION['partida']['mensaje'] ?? null;
    $_SESSION['partida']['mensaje'] = null;
    return is_string($mensaje) ? $mensaje : null;
}

/** Salir: destruye la sesión de juego. NO borra las cookies de preferencias. */
function terminarPartida(): void
{
    iniciarSesion();
    $nombreSesion = session_name();
    session_unset();
    session_destroy();
    setcookie($nombreSesion, '', opcionesCookie(time() - 3600));
}

/* ---------- Normalización multibyte ---------- */

function normalizarLetra(string $c): string
{
    $c = mb_strtolower($c, 'UTF-8');
    // 'ñ' NO se toca: es una letra distinta de 'n'.
    return strtr($c, [
        'á' => 'a', 'à' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u',
    ]);
}

/**
 * Primer carácter de la entrada. Si no es una letra (R25) lanza excepción
 * y la letra no cuenta como intento.
 */
function primeraLetra(string $entrada): string
{
    $c = mb_substr(trim($entrada), 0, 1, 'UTF-8');

    if ($c === '') {
        throw new CaracterNoPermitidoException('Introduce una letra.');
    }
    if (preg_match('/^\p{L}$/u', $c) !== 1) {
        throw new CaracterNoPermitidoException(
            "El carácter «{$c}» está fuera de los caracteres permitidos. Introduce una letra."
        );
    }
    return $c;
}

function crearMascara(string $palabra): array
{
    return array_fill(0, mb_strlen($palabra, 'UTF-8'), '_');
}

/** Devuelve [mascara, acierto]. Destapa el carácter ORIGINAL de la palabra. */
function destaparLetra(string $palabra, array $mascara, string $letra): array
{
    $objetivo = normalizarLetra($letra);
    $acierto = false;

    foreach (mb_str_split($palabra, 1, 'UTF-8') as $i => $caracter) {
        if (normalizarLetra($caracter) === $objetivo) {
            $mascara[$i] = $caracter;
            $acierto = true;
        }
    }
    return [$mascara, $acierto];
}

function palabraCompleta(array $mascara): bool
{
    return !in_array('_', $mascara, true);
}

function mascaraComoTexto(array $mascara): string
{
    return implode(' ', $mascara);
}

/* ---------- Lógica de juego ---------- */

function procesarLetra(string $entrada): void
{
    if (!hayPartidaActiva() || $_SESSION['partida']['estado'] !== 'jugando') {
        return;
    }

    try {
        $letra = primeraLetra($entrada);
    } catch (CaracterNoPermitidoException $ex) {
        $_SESSION['partida']['mensaje'] = $ex->getMessage();
        return; // no cuenta como intento: no resta vida
    }

    $partida = $_SESSION['partida'];
    [$mascara, $acierto] = destaparLetra($partida['palabra'], $partida['mascara'], $letra);
    $_SESSION['partida']['mascara'] = $mascara;

    if ($acierto) {
        if (palabraCompleta($mascara)) {
            $_SESSION['partida']['estado'] = 'ganada';
            $_SESSION['partida']['mensaje'] = '¡Enhorabuena! Has adivinado la palabra.';
        } else {
            $_SESSION['partida']['mensaje'] = "¡Bien! La letra «{$letra}» está en la palabra.";
        }
        return;
    }

    // Fallo: R06/R07. Repetir una letra fallada vuelve a restar vida.
    $vidas = max(0, $partida['vidas'] - 1);
    $_SESSION['partida']['vidas'] = $vidas;

    if ($vidas === 0) {
        $_SESSION['partida']['estado'] = 'perdida';
        $_SESSION['partida']['mensaje'] = 'Te has quedado sin vidas.';
    } else {
        $_SESSION['partida']['mensaje'] = 'Has perdido una vida.';
    }
}
