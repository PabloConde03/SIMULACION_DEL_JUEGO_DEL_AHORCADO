<?php
declare(strict_types=1);

// Fuente de bloque de 5 filas (estilo del enunciado). Cada glifo tiene 5 columnas.
const FUENTE_ASCII = [
    ' ' => ['     ', '     ', '     ', '     ', '     '],
    'A' => [' AAA ', 'A   A', 'AAAAA', 'A   A', 'A   A'],
    'C' => [' CCCC', 'C    ', 'C    ', 'C    ', ' CCCC'],
    'D' => ['DDDD ', 'D   D', 'D   D', 'D   D', 'DDDD '],
    'E' => ['EEEEE', 'E    ', 'EEEE ', 'E    ', 'EEEEE'],
    'G' => [' GGG ', 'G    ', 'G  GG', 'G   G', ' GGG '],
    'H' => ['H   H', 'H   H', 'HHHHH', 'H   H', 'H   H'],
    'I' => ['IIIII', '  I  ', '  I  ', '  I  ', 'IIIII'],
    'J' => ['JJJJJ', '   J ', '   J ', 'J  J ', ' JJ  '],
    'L' => ['L    ', 'L    ', 'L    ', 'L    ', 'LLLLL'],
    'N' => ['N   N', 'NN  N', 'N N N', 'N  NN', 'N   N'],
    'O' => [' OOO ', 'O   O', 'O   O', 'O   O', ' OOO '],
    'R' => ['RRRR ', 'R   R', 'RRRR ', 'R  R ', 'R   R'],
    'S' => [' SSSS', 'S    ', ' SSS ', '    S', 'SSSS '],
    'U' => ['U   U', 'U   U', 'U   U', 'U   U', ' UUU '],
    'W' => ['W   W', 'W   W', 'W W W', 'W W W', ' W W '],
    'Y' => ['Y   Y', ' Y Y ', '  Y  ', '  Y  ', '  Y  '],
];

/** Convierte un texto en arte ASCII de 5 filas. Solo admite los caracteres de FUENTE_ASCII. */
function asciiTexto(string $texto): string
{
    $filas = array_fill(0, 5, '');
    foreach (str_split(strtoupper($texto)) as $caracter) {
        $glifo = FUENTE_ASCII[$caracter] ?? FUENTE_ASCII[' '];
        foreach ($glifo as $i => $fila) {
            $filas[$i] .= str_pad($fila, 5) . '  ';
        }
    }
    return implode("\n", array_map('rtrim', $filas));
}
