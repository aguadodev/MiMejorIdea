<?php

namespace App\Service;

use App\Entity\Ingrediente;
use App\Repository\IngredienteRepository;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Traduce el nombre que escribe el usuario a un ingrediente del catálogo:
 * reutiliza el existente (sin distinguir mayúsculas ni espacios) o prepara
 * uno nuevo SIN guardarlo. El nuevo se persiste en cascada sólo si la receta
 * que lo usa es válida y se guarda.
 *
 * Dentro de una misma petición devuelve siempre el mismo objeto para el mismo
 * nombre, para que dos filas con un ingrediente nuevo no creen dos iguales.
 */
final class IngredienteResolver implements ResetInterface
{
    /** @var array<string, Ingrediente> */
    private array $cache = [];

    public function __construct(private readonly IngredienteRepository $repository)
    {
    }

    public function resolver(string $nombre): ?Ingrediente
    {
        $nombre = Ingrediente::normalizarNombre($nombre);
        if ($nombre === '') {
            return null;
        }

        return $this->cache[mb_strtolower($nombre)] ??=
            $this->repository->findOneByNombreNormalizado($nombre) ?? new Ingrediente($nombre);
    }

    public function reset(): void
    {
        $this->cache = [];
    }
}
