<?php

namespace App\Util;

/**
 * Deduce el supermercado de la URL de una ficha de producto de su tienda
 * online. No hay una lista cerrada: las cadenas conocidas se reconocen por
 * su nombre en el dominio (tienda.froiz.com y froiz.es son «Froiz»); el resto
 * se identifica por su dominio («ejemplo.es»).
 */
final class Supermercado
{
    /** Nombre en el dominio => nombre para mostrar. */
    private const CONOCIDOS = [
        'froiz' => 'Froiz',
        'gadis' => 'Gadis',
        'vegalsa' => 'Vegalsa-Eroski',
        'eroski' => 'Eroski',
        'mercadona' => 'Mercadona',
        'carrefour' => 'Carrefour',
        'alcampo' => 'Alcampo',
        'elcorteingles' => 'El Corte Inglés',
        'hipercor' => 'Hipercor',
        'lidl' => 'Lidl',
        'dia' => 'Dia',
        'consum' => 'Consum',
        'familia' => 'Familia',
    ];

    /** Clave del supermercado de una URL, o null si no es una URL web. */
    public static function clave(?string $url): ?string
    {
        $host = $url !== null ? parse_url(trim($url), PHP_URL_HOST) : null;
        if (!\is_string($host) || !str_contains($host, '.')) {
            return null;
        }
        $etiquetas = explode('.', mb_strtolower($host));
        array_pop($etiquetas); // .es, .com...

        foreach ($etiquetas as $etiqueta) {
            foreach (array_keys(self::CONOCIDOS) as $clave) {
                // «gadisline» es Gadis; las claves cortas («dia») solo si coinciden enteras
                if ($etiqueta === $clave || (\strlen($clave) >= 4 && str_starts_with($etiqueta, $clave))) {
                    return $clave;
                }
            }
        }

        // Desconocido: el dominio sin subdominios (tienda.ejemplo.es → ejemplo.es)
        return implode('.', \array_slice(explode('.', mb_strtolower($host)), -2));
    }

    public static function nombre(string $clave): string
    {
        return self::CONOCIDOS[$clave] ?? $clave;
    }
}
