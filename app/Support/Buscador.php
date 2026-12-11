<?php

namespace App\Support;

class Buscador
{
    /** Minúsculas, sin tildes ni símbolos. */
    public static function normalizar(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return trim(preg_replace('/[^a-z0-9 ]+/', ' ', $s));
    }

    /** ¿La palabra buscada se parece a alguna palabra del texto? */
    private static function palabraSimilar(string $p, array $palabras): bool
    {
        $largo = strlen($p);
        $max = $largo <= 3 ? 0 : ($largo <= 6 ? 1 : 2);   // errores permitidos según el largo

        foreach ($palabras as $w) {
            if (str_contains($w, $p)) {
                return true;                               // "piz" encuentra "pizza"
            }
            if ($max === 0) {
                continue;
            }
            if (abs(strlen($w) - $largo) <= $max && levenshtein($p, $w) <= $max) {
                return true;                               // "sushy" ~ "sushi"
            }
            if (strlen($w) > $largo && levenshtein($p, substr($w, 0, $largo)) <= 1) {
                return true;                               // "piza" ~ "pizzeria"
            }
        }

        return false;
    }

    /** ¿Todas las palabras de la búsqueda aparecen (o se parecen) en los textos del local? */
    public static function coincide(string $busqueda, array $textos): bool
    {
        $buscadas = array_filter(explode(' ', self::normalizar($busqueda)));
        if (! $buscadas) {
            return true;
        }
        $palabras = array_filter(explode(' ', self::normalizar(implode(' ', $textos))));

        foreach ($buscadas as $p) {
            if (! self::palabraSimilar($p, $palabras)) {
                return false;
            }
        }

        return true;
    }
}