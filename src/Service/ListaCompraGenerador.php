<?php

namespace App\Service;

use App\Entity\Ingrediente;
use App\Entity\ListaCompra;
use App\Entity\ListaCompraItem;
use App\Entity\Menu;
use App\Entity\Producto;
use App\Enum\Unidad;
use App\Repository\ProductoRepository;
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
 * - Lo opcional entra, marcado como opcional para quitarlo si no se quiere.
 *   De un ingrediente con sustitutos entra el principal, y se dice por qué
 *   se puede cambiar.
 * - Si el usuario tiene un producto suyo para el ingrediente («Mis
 *   productos»), sale el producto (con su pasillo y sus enlaces a las
 *   tiendas) y, si se sabe su envase, cuántos envases hacen falta.
 *
 * El resultado es una copia en texto: no cambia si luego cambian las recetas.
 */
final class ListaCompraGenerador
{
    /** Unidades que se compran enteras. */
    private const ENTERAS = [Unidad::UNIDAD, Unidad::LATA, Unidad::PAQUETE];

    public function __construct(
        private readonly AuthorizationCheckerInterface $auth,
        private readonly ProductoRepository $productos,
    ) {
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

        $misProductos = $menu->getUser() !== null ? $this->productos->findPorIngrediente($menu->getUser()) : [];

        foreach ($calculo['ingredientes'] as $fila) {
            $ingrediente = $fila['ingrediente'];
            $item = (new ListaCompraItem())
                ->setIngrediente($ingrediente)
                ->setNombre($ingrediente->getNombre())
                ->setPasillo($ingrediente->getPasillo())
                ->setCantidad($fila['cantidad'])
                ->setDetalle($fila['detalle']);

            $producto = $misProductos[$ingrediente->getId()] ?? null;
            if ($producto !== null) {
                $envases = self::envases($fila['medida'], $producto);
                $item->setProducto($producto)
                    ->setNombre($producto->getNombre())
                    ->setPasillo($producto->getPasillo() ?? $ingrediente->getPasillo())
                    ->setCantidad($envases !== null ? $fila['cantidad'] . ' (' . $envases . ')' : $fila['cantidad']);
            }
            $lista->addItem($item);
        }

        return ['lista' => $lista, 'omitidas' => $calculo['omitidas'], 'sinRaciones' => $calculo['sinRaciones']];
    }

    /**
     * @return array{
     *     ingredientes: list<array{ingrediente: Ingrediente, cantidad: ?string, detalle: string, medida: array{g: ?float, ml: ?float, otras: array<string, float>}}>,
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

            // De cada ingrediente con sustitutos se compra el principal
            foreach ($receta->getGruposLineas() as $grupo) {
                $linea = $grupo['principal'];
                $ingrediente = $linea->getIngrediente();
                if ($ingrediente === null) {
                    continue;
                }
                if ($ingrediente->isBasico()) {
                    $basicos[$ingrediente->getId()] = $ingrediente->getNombre();
                    continue;
                }

                $fila = &$acumulado[$ingrediente->getId()];
                $fila ??= ['ingrediente' => $ingrediente, 'g' => null, 'ml' => null, 'otras' => [], 'recetas' => [], 'sinCantidad' => [], 'opcionalEn' => [], 'obligatorioEn' => [], 'alternativas' => []];
                $fila['recetas'][$titulo] = $titulo;
                if ($linea->isOpcional()) {
                    $fila['opcionalEn'][$titulo] = $titulo;
                } else {
                    $fila['obligatorioEn'][$titulo] = $titulo;
                }
                foreach ($grupo['alternativas'] as $alternativa) {
                    if ($nombre = $alternativa->getIngrediente()?->getNombre()) {
                        $fila['alternativas'][$nombre] = $nombre;
                    }
                }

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
            if ($fila['opcionalEn'] !== []) {
                $detalle = $fila['obligatorioEn'] === []
                    ? 'Opcional · ' . $detalle
                    : $detalle . '; opcional en ' . self::enumerar(array_values($fila['opcionalEn']));
            }
            if ($fila['alternativas'] !== []) {
                $detalle .= '; se puede cambiar por ' . self::enumerar(array_values($fila['alternativas']), ' o ');
            }
            $ingredientes[] = [
                'ingrediente' => $fila['ingrediente'],
                'cantidad' => $cantidad,
                'detalle' => $detalle,
                'medida' => ['g' => $fila['g'], 'ml' => $fila['ml'], 'otras' => $fila['otras']],
            ];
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

    /**
     * Envases que hacen falta («2 × 1 l»), si la cantidad es de una sola
     * medida compatible con la del envase del producto; si no, null.
     *
     * @param array{g: ?float, ml: ?float, otras: array<string, float>} $medida
     */
    private static function envases(array $medida, Producto $producto): ?string
    {
        $unidad = $producto->getEnvaseUnidad();
        $envase = (float) $producto->getEnvaseCantidad();
        if ($unidad === null || $envase <= 0) {
            return null;
        }

        $soloG = $medida['g'] !== null && $medida['ml'] === null && $medida['otras'] === [];
        $soloMl = $medida['ml'] !== null && $medida['g'] === null && $medida['otras'] === [];
        $total = match (true) {
            $soloG && $unidad === Unidad::GRAMO => $medida['g'],
            $soloG && $unidad === Unidad::KILO => $medida['g'] / 1000,
            $soloMl && $unidad === Unidad::MILILITRO => $medida['ml'],
            $soloMl && $unidad === Unidad::LITRO => $medida['ml'] / 1000,
            $medida['g'] === null && $medida['ml'] === null && array_keys($medida['otras']) === [$unidad->value] => $medida['otras'][$unidad->value],
            default => null,
        };
        if ($total === null) {
            return null;
        }

        return self::numero(ceil(round($total / $envase, 3))) . ' × ' . $producto->getEnvase();
    }

    /** «A», «A y B», «A, B y C» (o «A, B o C»). */
    private static function enumerar(array $textos, string $ultimoSeparador = ' y '): string
    {
        $ultimo = array_pop($textos);

        return $textos === [] ? (string) $ultimo : implode(', ', $textos) . $ultimoSeparador . $ultimo;
    }
}
