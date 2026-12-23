<?php

namespace App\Controller;

use App\Entity\Tema;
use App\Repository\EtiquetaRepositoryInterface;
use App\Repository\TemaEtiquetaRepository;
use App\Security\Voter\TemaVoter;
use App\Service\EtiquetaGestor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * «Mis etiquetas» del cancionero y su enlace secreto. La lógica está en
 * AbstractEtiquetaController.
 */
#[Route('/tema/etiquetas', name: 'app_tema_etiqueta_')]
final class TemaEtiquetaController extends AbstractEtiquetaController
{
    public function __construct(
        EtiquetaGestor $gestor,
        EntityManagerInterface $em,
        private readonly TemaEtiquetaRepository $etiquetas,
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
            'clase' => Tema::class,
            'voter' => TemaVoter::VIEW,
            'prefijo' => 'app_tema_etiqueta_',
            'listado' => 'app_tema_index',
            'item' => 'tema/_etiqueta_item.html.twig',
            // Enlace compartido: tabla ordenable por título, autor y año
            'tabla' => 'tema/_etiqueta_tabla.html.twig',
            'titulo' => 'Mis etiquetas del cancionero',
            'icono' => 'fas fa-music',
            'uno' => 'tema',
            'varios' => 'temas',
            'los' => 'los',
            'ninguno' => 'Ningún tema',
            'publicos' => 'públicos',
        ];
    }
}
