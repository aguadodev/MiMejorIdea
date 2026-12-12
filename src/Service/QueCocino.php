<?php

namespace App\Service;

use App\Entity\Ingrediente;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\RecetaTipo;
use App\Repository\RecetaRepository;

/**
 * «Tengo en casa…»: ordena las recetas visibles según qué parte de sus
 * ingredientes tiene el usuario y dice cuáles le faltan.
 *
 * - Cada ingrediente cuenta una vez por receta, aunque salga en varias líneas.
 * - Los básicos de despensa (Ingrediente::isBasico) se dan por tenidos y no
 *   cuentan en el total, salvo que se pida contarlos.
 * - Solo salen las recetas con al menos uno de los ingredientes elegidos.
 * - Orden: menos ingredientes que faltan, luego más coincidencias, luego título.
 *
 * Se calcula en PHP: son decenas o cientos de recetas, ya filtradas por visibilidad.
 */
final class QueCocino
{
    public function __construct(private readonly RecetaRepository $recetas)
    {
    }

    /**
     * @param iterable<int|Ingrediente> $tengo
     * @param array{tipo?: ?RecetaTipo, tiempoMax?: ?int} $filtros
     *
     * @return list<array{receta: Receta, tengo: list<Ingrediente>, faltan: list<Ingrediente>, basicos: list<Ingrediente>, total: int, porcentaje: int}>
     */
    public function buscar(?User $user, iterable $tengo, bool $contarBasicos = false, ?int $maxFaltan = null, array $filtros = []): array
    {
        $tengoIds = [];
        foreach ($tengo as $ingrediente) {
            $tengoIds[$ingrediente instanceof Ingrediente ? $ingrediente->getId() : (int) $ingrediente] = true;
        }
        if ($tengoIds === []) {
            return [];
        }

        $resultados = [];
        foreach ($this->recetas->findConIngredientes($user, $filtros) as $receta) {
            $fila = ['receta' => $receta, 'tengo' => [], 'faltan' => [], 'basicos' => []];
            $vistos = [];
            foreach ($receta->getLineas() as $linea) {
                $ingrediente = $linea->getIngrediente();
                if ($ingrediente === null || isset($vistos[$ingrediente->getId()])) {
                    continue;
                }
                $vistos[$ingrediente->getId()] = true;

                if (isset($tengoIds[$ingrediente->getId()])) {
                    $fila['tengo'][] = $ingrediente;
                } elseif ($ingrediente->isBasico() && !$contarBasicos) {
                    $fila['basicos'][] = $ingrediente;
                } else {
                    $fila['faltan'][] = $ingrediente;
                }
            }

            if ($fila['tengo'] === []) {
                continue;
            }
            if ($maxFaltan !== null && \count($fila['faltan']) > $maxFaltan) {
                continue;
            }

            $fila['total'] = \count($fila['tengo']) + \count($fila['faltan']);
            $fila['porcentaje'] = (int) round(100 * \count($fila['tengo']) / $fila['total']);
            $resultados[] = $fila;
        }

        usort($resultados, fn (array $a, array $b): int => [\count($a['faltan']), -\count($a['tengo']), mb_strtolower((string) $a['receta']->getTitulo())]
            <=> [\count($b['faltan']), -\count($b['tengo']), mb_strtolower((string) $b['receta']->getTitulo())]);

        return $resultados;
    }
}
