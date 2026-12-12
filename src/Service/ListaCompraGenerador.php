<?php

namespace App\Service;

use App\Entity\Ingrediente;
use App\Entity\ListaCompra;
use App\Entity\ListaCompraItem;
use App\Entity\Menu;
use App\Enum\Unidad;
use App\Security\Voter\RecetaVoter;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Genera la lista de la compra de un menú:
 *
 * - Escala las cantidades de cada receta a las raciones de la comida (las
 *   suyas o los comensales del menú). Si la receta no dice para cuántas
 *   raciones es, se toman las cantidades tal cual.
 * - Suma por ingrediente y junta las unidades equivalentes: g y kg, ml y l.
 *   Las demás unidades se suman cada una por su lado («2 latas + 1 cda»).
 *   Una cantidad sin unidad cuenta como unidades.
 * - Redondea hacia arriba lo que se compra entero (unidades, latas, paquetes).
 * - Los ingredientes sin cantidad salen como «sin cantidad (lo usan: …)».
 * - Los básicos de despensa no se añaden: se apuntan aparte para revisarlos.
 * - Las recetas que el usuario ya no puede ver (o que se han borrado) no
 *   aportan ingredientes; se avisa de ellas.
 *
 * El resultado es una copia en texto: no cambia si luego cambian las recetas.
 */
final class ListaCompraGenerador
{
    /** Unidades que se compran enteras. */
    private const ENTERAS = [Unidad::UNIDAD, Unidad::LATA, Unidad::PAQUETE];

    public function __construct(private readonly AuthorizationCheckerInterface $auth)
    {
    }

    /**
     * Crea la lista (sin guardarla) y devuelve también las comidas que no
     * aportan ingredientes.
     *
     * @return array{lista: ListaCompra, omitidas: list<string>, sinRaciones: list<string>}
     */
    public function generar(Menu $menu): array
    {
        $calculo = $this->calcular($menu);

        $lista = (new ListaCompra())
            ->setUser($menu->getUser())
            ->setMenu($menu)
            ->setNombre('Compra · ' . $menu->getNombre())
            ->setBasicos(self::enumerar($calculo['basicos']));

        foreach ($calculo['ingredientes'] as $fila) {
            $lista->addItem((new ListaCompraItem())
                ->setIngrediente($fila['ingrediente'])
                ->setNombre($fila['ingrediente']->getNombre())
                ->setPasillo($fila['ingrediente']->getPasillo())
                ->setCantidad($fila['cantidad'])
                ->setDetalle($fila['detalle']));
        }

        return ['lista' => $lista, 'omitidas' => $calculo['omitidas'], 'sinRaciones' => $calculo['sinRaciones']];
    }

    /**
     * @return array{
     *     ingredientes: list<array{ingrediente: Ingrediente, cantidad: ?string, detalle: string}>,
     *     basicos: list<string>, omitidas: list<string>, sinRaciones: list<string>
     * }
     */
    public function calcular(Menu $menu): array
    {
        $acumulado = [];
        $basicos = $omitidas = $sinRaciones = [];

        foreach ($menu->getComidas() as $comida) {
            $receta = $comida->getReceta();
            if ($receta === null) {
                if ($comida->isRecetaBorrada()) {
                    $omitidas[$comida->getTitulo()] = $comida->getTitulo() . ' (receta borrada)';
                }
                continue;
            }
            if (!$this->auth->isGranted(RecetaVoter::VIEW, $receta)) {
                $omitidas[$receta->getTitulo()] = $receta->getTitulo() . ' (ya no la puedes ver)';
                continue;
            }

            $titulo = (string) $receta->getTitulo();
            if ($receta->getRaciones()) {
                $factor = $comida->getRacionesEfectivas() / $receta->getRaciones();
            } else {
                $factor = 1.0;
                $sinRaciones[$titulo] = $titulo;
            }

            foreach ($receta->getLineas() as $linea) {
                $ingrediente = $linea->getIngrediente();
                if ($ingrediente === null) {
                    continue;
                }
                if ($ingrediente->isBasico()) {
                    $basicos[$ingrediente->getId()] = $ingrediente->getNombre();
                    continue;
                }

                $fila = &$acumulado[$ingrediente->getId()];
                $fila ??= ['ingrediente' => $ingrediente, 'g' => null, 'ml' => null, 'otras' => [], 'recetas' => [], 'sinCantidad' => []];
                $fila['recetas'][$titulo] = $titulo;

                $cantidad = $linea->getCantidadNumero();
                if ($cantidad === null) {
                    $fila['sinCantidad'][$titulo] = $titulo;
                    unset($fila);
                    continue;
                }
                $cantidad *= $factor;
                $unidad = $linea->getUnidad() ?? Unidad::UNIDAD;
                match ($unidad) {
                    Unidad::GRAMO => $fila['g'] = ($fila['g'] ?? 0) + $cantidad,
                    Unidad::KILO => $fila['g'] = ($fila['g'] ?? 0) + $cantidad * 1000,
                    Unidad::MILILITRO => $fila['ml'] = ($fila['ml'] ?? 0) + $cantidad,
                    Unidad::LITRO => $fila['ml'] = ($fila['ml'] ?? 0) + $cantidad * 1000,
                    default => $fila['otras'][$unidad->value] = ($fila['otras'][$unidad->value] ?? 0) + $cantidad,
                };
                unset($fila);
            }
        }

        $ingredientes = [];
        foreach ($acumulado as $fila) {
            $cantidad = self::formatearCantidad($fila);
            $recetas = self::enumerar(array_values($fila['recetas']));
            if ($cantidad === null) {
                $detalle = 'sin cantidad (lo usan: ' . $recetas . ')';
            } else {
                $detalle = 'Para: ' . $recetas;
                if ($fila['sinCantidad'] !== []) {
                    $detalle .= '; sin cantidad en ' . self::enumerar(array_values($fila['sinCantidad']));
                }
            }
            $ingredientes[] = ['ingrediente' => $fila['ingrediente'], 'cantidad' => $cantidad, 'detalle' => $detalle];
        }

        $basicos = array_values($basicos);
        sort($basicos);

        return [
            'ingredientes' => $ingredientes,
            'basicos' => $basicos,
            'omitidas' => array_values($omitidas),
            'sinRaciones' => array_values($sinRaciones),
        ];
    }

    /**
     * «1,2 kg + 2 latas», o null si no hay ninguna cantidad.
     *
     * @param array{g: ?float, ml: ?float, otras: array<string, float>} $fila
     */
    private static function formatearCantidad(array $fila): ?string
    {
        $partes = [];
        if ($fila['g'] !== null) {
            $partes[] = $fila['g'] >= 1000 ? self::numero($fila['g'] / 1000) . ' kg' : self::numero(round($fila['g'])) . ' g';
        }
        if ($fila['ml'] !== null) {
            $partes[] = $fila['ml'] >= 1000 ? self::numero($fila['ml'] / 1000) . ' l' : self::numero(round($fila['ml'])) . ' ml';
        }
        foreach (Unidad::cases() as $unidad) {
            if (!isset($fila['otras'][$unidad->value])) {
                continue;
            }
            $cantidad = $fila['otras'][$unidad->value];
            if (\in_array($unidad, self::ENTERAS, true)) {
                $cantidad = ceil(round($cantidad, 3));
            }
            $partes[] = self::numero($cantidad) . ' ' . $unidad->abreviatura($cantidad);
        }

        return $partes === [] ? null : implode(' + ', $partes);
    }

    /** 1,25 · 200 · 0,5 (como el macro numero de las plantillas). */
    private static function numero(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
    }

    /** «A», «A y B», «A, B y C». */
    private static function enumerar(array $textos): string
    {
        $ultimo = array_pop($textos);

        return $textos === [] ? (string) $ultimo : implode(', ', $textos) . ' y ' . $ultimo;
    }
}
