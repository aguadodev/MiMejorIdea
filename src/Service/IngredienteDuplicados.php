<?php

namespace App\Service;

/**
 * Busca en el catálogo parejas de ingredientes que probablemente son el mismo
 * ("Queso gratinar" y "Queso para gratinar", "Tomate" y "Tomates"...), para
 * que un administrador decida si fusionarlas. Solo sugiere: sinónimos como
 * "Aceite de oliva virgen extra" y "AOVE" no se pueden detectar así.
 */
final class IngredienteDuplicados
{
    public const MISMO_NOMBRE = 'mismo';
    public const CONTENIDO = 'contenido';
    public const PARECIDO = 'parecido';

    /** Palabras que no distinguen un ingrediente de otro */
    private const PALABRAS_VACIAS = ['de', 'del', 'el', 'la', 'los', 'las', 'para', 'con', 'en', 'y', 'al', 'a'];

    /**
     * Distancia de edición máxima para considerar dos nombres una errata: una
     * letra en nombres cortos ("canela" no es "canelon") y dos en los largos.
     */
    private const DISTANCIA_MAXIMA = 2;
    private const LONGITUD_DISTANCIA_MAXIMA = 8;

    /** Longitud mínima de la clave para buscar erratas (evita "sal" ~ "col") */
    private const LONGITUD_MINIMA_ERRATA = 6;

    /**
     * @param array<int, string> $nombres [id => nombre]
     *
     * @return list<array{a: int, b: int, motivo: string}> Parejas, la de motivo más fuerte primero
     */
    public function buscar(array $nombres): array
    {
        $claves = [];
        foreach ($nombres as $id => $nombre) {
            $claves[$id] = self::palabras($nombre);
        }

        $parejas = [];
        $ids = array_keys($claves);
        $total = \count($ids);
        for ($i = 0; $i < $total; ++$i) {
            for ($j = $i + 1; $j < $total; ++$j) {
                $motivo = self::comparar($claves[$ids[$i]], $claves[$ids[$j]]);
                if ($motivo !== null) {
                    $parejas[] = ['a' => $ids[$i], 'b' => $ids[$j], 'motivo' => $motivo];
                }
            }
        }

        $peso = [self::MISMO_NOMBRE => 0, self::PARECIDO => 1, self::CONTENIDO => 2];
        usort($parejas, fn (array $x, array $y) => $peso[$x['motivo']] <=> $peso[$y['motivo']]
            ?: strcasecmp($nombres[$x['a']], $nombres[$y['a']]));

        return $parejas;
    }

    /**
     * Explicación de cada motivo, para mostrarla en pantalla.
     *
     * @return array<string, string>
     */
    public static function motivos(): array
    {
        return [
            self::MISMO_NOMBRE => 'Mismo nombre salvo mayúsculas, acentos, plurales o palabras como «de» o «para»',
            self::PARECIDO => 'Nombres casi iguales (¿una errata?)',
            self::CONTENIDO => 'Un nombre contiene al otro (puede ser una variedad distinta)',
        ];
    }

    /**
     * @param list<string> $a
     * @param list<string> $b
     */
    private static function comparar(array $a, array $b): ?string
    {
        if ($a === [] || $b === []) {
            return null;
        }

        $claveA = implode(' ', $a);
        $claveB = implode(' ', $b);
        if ($claveA === $claveB) {
            return self::MISMO_NOMBRE;
        }

        $longitud = min(\strlen($claveA), \strlen($claveB));
        $distancia = $longitud >= self::LONGITUD_DISTANCIA_MAXIMA ? self::DISTANCIA_MAXIMA : 1;
        if ($longitud >= self::LONGITUD_MINIMA_ERRATA && levenshtein($claveA, $claveB) <= $distancia) {
            return self::PARECIDO;
        }

        // Todas las palabras de uno están en el otro: "Cuscús" / "Cuscús integral"
        [$corto, $largo] = \count($a) <= \count($b) ? [$a, $b] : [$b, $a];
        if (array_diff($corto, $largo) === []) {
            return self::CONTENIDO;
        }

        return null;
    }

    /**
     * Palabras significativas del nombre: minúsculas, sin acentos, sin
     * palabras vacías y en singular aproximado.
     *
     * @return list<string>
     */
    private static function palabras(string $nombre): array
    {
        $texto = mb_strtolower($nombre);
        $texto = strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'à' => 'a', 'è' => 'e', 'ò' => 'o', 'ç' => 'c']);
        $partes = preg_split('/[^\p{L}\p{N}]+/u', $texto, -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        $palabras = [];
        foreach ($partes as $palabra) {
            if (\in_array($palabra, self::PALABRAS_VACIAS, true)) {
                continue;
            }
            $palabras[] = self::singular($palabra);
        }

        return $palabras;
    }

    /**
     * Singular aproximado en español: "tomates" → "tomate", "limones" → "limon",
     * "nueces" → "nuez". Basta con que ambas formas den la misma clave.
     */
    private static function singular(string $palabra): string
    {
        $largo = mb_strlen($palabra);
        if ($largo > 4 && str_ends_with($palabra, 'ces')) {
            return mb_substr($palabra, 0, -3) . 'z';
        }
        if ($largo > 4 && preg_match('/[lnr]es$/u', $palabra)) {
            return mb_substr($palabra, 0, -2);
        }
        if ($largo > 3 && str_ends_with($palabra, 's') && !str_ends_with($palabra, 'ss')) {
            return mb_substr($palabra, 0, -1);
        }

        return $palabra;
    }
}
