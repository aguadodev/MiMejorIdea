<?php

namespace App\Tests\Cocina;

use App\Service\IngredienteDuplicados;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IngredienteDuplicadosTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, ?string}>
     */
    public static function parejas(): iterable
    {
        yield 'palabra vacía' => ['Queso gratinar', 'Queso para gratinar', IngredienteDuplicados::MISMO_NOMBRE];
        yield 'plural' => ['Tomate', 'Tomates', IngredienteDuplicados::MISMO_NOMBRE];
        yield 'plural en -es' => ['Limón', 'limones', IngredienteDuplicados::MISMO_NOMBRE];
        yield 'plural en -ces' => ['Nuez', 'Nueces', IngredienteDuplicados::MISMO_NOMBRE];
        yield 'acentos y mayúsculas' => ['Cuscús', 'CUSCUS', IngredienteDuplicados::MISMO_NOMBRE];
        yield 'errata' => ['Berenjena', 'Berengena', IngredienteDuplicados::PARECIDO];
        yield 'variedad' => ['Tomate frito', 'Tomate frito casero', IngredienteDuplicados::CONTENIDO];
        yield 'variedad de una palabra' => ['Cuscús', 'Cuscús integral', IngredienteDuplicados::CONTENIDO];
        yield 'errata de dos letras en nombre largo' => ['Mantequilla', 'Mantekilla', IngredienteDuplicados::PARECIDO];
        yield 'dos letras en nombre corto' => ['Canela', 'Canelones', null];
        yield 'distintos' => ['Sal', 'Col', null];
        yield 'distintos parecidos y cortos' => ['Pera', 'Perejil', null];
        yield 'sinónimo no detectable' => ['AOVE', 'Aceite de oliva virgen extra', null];
    }

    #[DataProvider('parejas')]
    public function testDetectaParejas(string $a, string $b, ?string $motivo): void
    {
        $parejas = (new IngredienteDuplicados())->buscar([1 => $a, 2 => $b]);

        if ($motivo === null) {
            self::assertSame([], $parejas);
        } else {
            self::assertSame([['a' => 1, 'b' => 2, 'motivo' => $motivo]], $parejas);
        }
    }

    public function testOrdenaPorMotivoMasFuerte(): void
    {
        $parejas = (new IngredienteDuplicados())->buscar([
            1 => 'Tomate frito',
            2 => 'Tomate frito casero',
            3 => 'Ajo',
            4 => 'Ajos',
        ]);

        self::assertSame([IngredienteDuplicados::MISMO_NOMBRE, IngredienteDuplicados::CONTENIDO], array_column($parejas, 'motivo'));
    }
}
