<?php

namespace App\Controller;

use App\Entity\Ingrediente;
use App\Entity\User;
use App\Form\IngredienteFiltroType;
use App\Form\IngredienteFusionType;
use App\Form\IngredienteType;
use App\Repository\IngredienteRepository;
use App\Repository\RecetaIngredienteRepository;
use App\Repository\RecetaRepository;
use App\Service\IngredienteDuplicados;
use App\Service\IngredienteFusionador;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Catálogo de ingredientes, común a todos los usuarios. Consultarlo es libre;
 * añadir exige usuario; editar, fusionar y borrar, administrador. Los números
 * de recetas solo cuentan las que puede ver cada usuario. Ver doc/COCINA.md.
 */
#[Route('/ingrediente')]
final class IngredienteController extends AbstractController
{
    #[Route('', name: 'app_ingrediente_index', methods: ['GET'])]
    public function index(Request $request, IngredienteRepository $ingredienteRepository): Response
    {
        $filtro = $this->createForm(IngredienteFiltroType::class);
        $filtro->handleRequest($request);

        $criterios = [];
        if ($filtro->isSubmitted()) {
            foreach ($filtro as $nombre => $campo) {
                if ($campo->isValid()) {
                    $criterios[$nombre] = $campo->getData();
                }
            }

            // Un valor no válido en la URL se ignora sin mostrar errores
            if (!$filtro->isValid()) {
                $filtro = $this->createForm(IngredienteFiltroType::class, $criterios);
            }
        }

        $esAdmin = $this->isGranted('ROLE_ADMIN');

        return $this->render('ingrediente/index.html.twig', [
            'filas' => $ingredienteRepository->buscar($this->getUsuario(), $criterios),
            'totales' => $esAdmin ? $ingredienteRepository->contarRecetasTotales() : null,
            'filtro' => $filtro,
            'orden' => $criterios['orden'] ?? 'nombre',
            'direccion' => $criterios['direccion'] ?? 'asc',
            'hayFiltros' => ($criterios['q'] ?? null) !== null || ($criterios['uso'] ?? '') !== '',
        ]);
    }

    #[Route('/new', name: 'app_ingrediente_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, IngredienteRepository $ingredienteRepository): Response
    {
        $ingrediente = new Ingrediente();
        $form = $this->createForm(IngredienteType::class, $ingrediente);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ingredienteRepository->add($ingrediente, true);
            $this->addFlash('success', sprintf('Ingrediente «%s» añadido.', self::e($ingrediente->getNombre())));

            return $this->redirectToRoute('app_ingrediente_show', ['id' => $ingrediente->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ingrediente/new.html.twig', [
            'ingrediente' => $ingrediente,
            'form' => $form,
        ]);
    }

    /**
     * Parejas que podrían ser el mismo ingrediente, para revisarlas y fusionarlas.
     */
    #[Route('/duplicados', name: 'app_ingrediente_duplicados', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function duplicados(IngredienteRepository $ingredienteRepository, IngredienteDuplicados $duplicados): Response
    {
        $ingredientes = [];
        foreach ($ingredienteRepository->findBy([], ['nombre' => 'ASC']) as $ingrediente) {
            $ingredientes[$ingrediente->getId()] = $ingrediente;
        }
        $nombres = array_map(fn (Ingrediente $i) => (string) $i->getNombre(), $ingredientes);

        return $this->render('ingrediente/duplicados.html.twig', [
            'parejas' => $duplicados->buscar($nombres),
            'ingredientes' => $ingredientes,
            'motivos' => IngredienteDuplicados::motivos(),
            'totales' => $ingredienteRepository->contarRecetasTotales(),
        ]);
    }

    #[Route('/{id}', name: 'app_ingrediente_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Ingrediente $ingrediente, RecetaRepository $recetaRepository, RecetaIngredienteRepository $lineas): Response
    {
        $recetas = $recetaRepository->buscar($this->getUsuario(), ['ingrediente' => $ingrediente->getId(), 'orden' => 'titulo']);

        return $this->render('ingrediente/show.html.twig', [
            'ingrediente' => $ingrediente,
            'recetas' => $recetas,
            // Solo los administradores necesitan saber si lo usan recetas que no ven
            'totalRecetas' => $this->isGranted('ROLE_ADMIN') ? $lineas->contarRecetasQueUsan($ingrediente) : null,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_ingrediente_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Ingrediente $ingrediente, IngredienteRepository $ingredienteRepository, RecetaIngredienteRepository $lineas): Response
    {
        $form = $this->createForm(IngredienteType::class, $ingrediente);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ingredienteRepository->add($ingrediente, true);
            $this->addFlash('success', 'Cambios guardados.');

            return $this->redirectToRoute('app_ingrediente_show', ['id' => $ingrediente->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ingrediente/edit.html.twig', [
            'ingrediente' => $ingrediente,
            'form' => $form,
            'totalRecetas' => $lineas->contarRecetasQueUsan($ingrediente),
        ]);
    }

    /**
     * Pasa las recetas de este ingrediente a otro y lo borra.
     */
    #[Route('/{id}/fusionar', name: 'app_ingrediente_fusionar', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function fusionar(
        Request $request,
        Ingrediente $ingrediente,
        IngredienteRepository $ingredienteRepository,
        RecetaIngredienteRepository $lineas,
        IngredienteFusionador $fusionador,
    ): Response {
        $opciones = $ingredienteRepository->findOpcionesExcepto($ingrediente);
        $preseleccionado = $request->query->getInt('destino');
        $form = $this->createForm(IngredienteFusionType::class, [
            'destino' => \in_array($preseleccionado, $opciones, true) ? $preseleccionado : null,
        ], ['opciones' => $opciones]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $destino = $ingredienteRepository->find($form->get('destino')->getData());
            if ($destino === null) {
                throw $this->createNotFoundException();
            }

            $nombre = $ingrediente->getNombre();
            $cambiadas = $fusionador->fusionar($ingrediente, $destino);
            $this->addFlash('success', sprintf('«%s» fusionado en «%s»: %d línea(s) de receta actualizadas.', self::e($nombre), self::e($destino->getNombre()), $cambiadas));

            return $this->redirectToRoute('app_ingrediente_show', ['id' => $destino->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('ingrediente/fusionar.html.twig', [
            'ingrediente' => $ingrediente,
            'form' => $form,
            'totalRecetas' => $lineas->contarRecetasQueUsan($ingrediente),
        ]);
    }

    #[Route('/{id}', name: 'app_ingrediente_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Ingrediente $ingrediente, IngredienteRepository $ingredienteRepository, RecetaIngredienteRepository $lineas): Response
    {
        // Un ingrediente en uso no se borra (también lo impide la base de
        // datos): se fusiona con otro
        $usos = $lineas->contarRecetasQueUsan($ingrediente);
        if ($usos > 0) {
            $this->addFlash('danger', sprintf('No se puede borrar «%s»: lo usan %d receta(s). Puedes fusionarlo con otro ingrediente.', self::e($ingrediente->getNombre()), $usos));

            return $this->redirectToRoute('app_ingrediente_show', ['id' => $ingrediente->getId()], Response::HTTP_SEE_OTHER);
        }

        if (!$this->isCsrfTokenValid('delete' . $ingrediente->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'No se ha podido borrar: el formulario ha caducado. Inténtalo de nuevo.');

            return $this->redirectToRoute('app_ingrediente_show', ['id' => $ingrediente->getId()], Response::HTTP_SEE_OTHER);
        }

        $ingredienteRepository->remove($ingrediente, true);
        $this->addFlash('success', sprintf('Ingrediente «%s» borrado.', self::e($ingrediente->getNombre())));

        return $this->redirectToRoute('app_ingrediente_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Los mensajes flash se pintan sin escapar (base.html.twig): los nombres
     * que escriben los usuarios se escapan aquí.
     */
    private static function e(?string $texto): string
    {
        return htmlspecialchars((string) $texto, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    private function getUsuario(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }
}
