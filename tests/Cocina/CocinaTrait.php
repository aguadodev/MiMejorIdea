<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Entity\Receta;
use App\Entity\RecetaEtiqueta;
use App\Entity\User;
use App\Enum\RecetaTipo;
use App\Enum\Unidad;
use App\Enum\Visibilidad;

/**
 * Datos de prueba de la cocina. Para clases que extienden DatabaseWebTestCase.
 */
trait CocinaTrait
{
    protected function crearIngrediente(string $nombre): Ingrediente
    {
        $ingrediente = $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => $nombre]) ?? new Ingrediente($nombre);
        $this->em->persist($ingrediente);
        $this->em->flush();

        return $ingrediente;
    }

    /**
     * @param array<string, ?string> $ingredientes nombre => cantidad en gramos (o null)
     * @param string[]               $etiquetas
     */
    protected function crearReceta(
        User $user,
        string $titulo,
        Visibilidad $visibilidad = Visibilidad::PRIVADO,
        ?RecetaTipo $tipo = null,
        ?int $raciones = null,
        ?int $preparacion = null,
        ?int $coccion = null,
        ?int $dificultad = null,
        array $ingredientes = [],
        array $etiquetas = [],
        ?string $elaboracion = null,
    ): Receta {
        $receta = (new Receta())
            ->setTitulo($titulo)
            ->setUser($user)
            ->setVisibilidad($visibilidad)
            ->setTipo($tipo)
            ->setRaciones($raciones)
            ->setTiempoPreparacion($preparacion)
            ->setTiempoCoccion($coccion)
            ->setDificultad($dificultad)
            ->setElaboracion($elaboracion);

        foreach ($ingredientes as $nombre => $cantidad) {
            $receta->addIngrediente($this->crearIngrediente($nombre), $cantidad, $cantidad !== null ? Unidad::GRAMO : null);
        }
        foreach ($etiquetas as $nombre) {
            $receta->addEtiqueta(
                $this->em->getRepository(RecetaEtiqueta::class)->findOneBy(['user' => $user, 'nombre' => $nombre])
                    ?? (new RecetaEtiqueta($user, $nombre))
            );
        }

        $this->em->persist($receta);
        $this->em->flush();

        return $receta;
    }
}
