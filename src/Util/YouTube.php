<?php

namespace App\Util;

/**
 * Utilidades para enlaces de YouTube.
 */
final class YouTube
{
    /**
     * Identificador del vídeo si la URL es de YouTube (youtube.com/watch?v=,
     * youtu.be/, /shorts/, /embed/, /live/); null en otro caso.
     *
     * Sólo devuelve identificadores con el formato de YouTube (11 caracteres
     * [A-Za-z0-9_-]), por lo que es seguro usarlo para construir un iframe.
     */
    public static function id(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $partes = parse_url($url);
        $host = strtolower($partes['host'] ?? '');
        $host = preg_replace('/^(www\.|m\.|music\.)/', '', $host);
        $ruta = $partes['path'] ?? '';
        $id = null;

        if ($host === 'youtu.be') {
            $id = explode('/', ltrim($ruta, '/'))[0] ?? null;
        } elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            if ($ruta === '/watch') {
                parse_str($partes['query'] ?? '', $query);
                $id = \is_string($query['v'] ?? null) ? $query['v'] : null;
            } elseif (preg_match('#^/(?:shorts|embed|live|v)/([^/?]+)#', $ruta, $m)) {
                $id = $m[1];
            }
        }

        return ($id !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) ? $id : null;
    }

    /**
     * Texto para mostrar un enlace: la descripción o, si no hay, el dominio.
     */
    public static function etiqueta(?string $url, ?string $descripcion): string
    {
        if ($descripcion) {
            return $descripcion;
        }

        return (string) (parse_url((string) $url, \PHP_URL_HOST) ?: $url);
    }
}
