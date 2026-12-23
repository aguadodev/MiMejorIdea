<?php

namespace App\Controller;

use App\Entity\Receta;
use App\Repository\EtiquetaRepositoryInterface;
use App\Repository\RecetaEtiquetaRepository;
use App\Security\Voter\RecetaVoter;
use App\Service\EtiquetaGestor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * «Mis etiquetas» de las recetas y su enlace secreto. La lógica está en
 * AbstractEtiquetaController.
 */
#[Route('/receta/etiquetas', name: 'app_receta_etiqueta_')]
final class RecetaEtiquetaController extends AbstractEtiquetaController
{
    public function __construct(
        EtiquetaGestor $gestor,
        EntityManagerInterface $em,
        private readonly RecetaEtiquetaRepository $etiquetas,
    ) {
        parent::__construct($gestor, $em);
    }

    protected function repositorio(): EtiquetaRepositoryInterface
    {
        return $this->etiquetas;
    }

    protected function config(): array
    {
        return [
            'clase' => Receta::class,
            'voter' => RecetaVoter::VIEW,
            'prefijo' => 'app_receta_etiqueta_',
            'listado' => 'app_receta_index',
            'item' => 'receta/_etiqueta_item.html.twig',
            // Enlace compartido: tabla ordenable por título, tipo, tiempo y dificultad
            'tabla' => 'receta/_etiqueta_tabla.html.twig',
            'titulo' => 'Mis etiquetas de recetas',
            'icono' => 'fas fa-utensils',
            'uno' => 'receta',
            'varios' => 'recetas',
            'los' => 'las',
            'ninguno' => 'Ninguna receta',
            'publicos' => 'públicas',
        ];
    }
}
