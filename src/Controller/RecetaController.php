<?php

namespace App\Controller;

use App\Entity\Receta;
use App\Entity\User;
use App\Form\QueCocinoType;
use App\Form\RecetaFiltroType;
use App\Form\RecetaType;
use App\Repository\IngredienteRepository;
use App\Repository\RecetaEtiquetaRepository;
use App\Repository\RecetaRepository;
use App\Security\Voter\RecetaVoter;
use App\Service\QueCocino;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Recetas: listado con filtros, CRUD, ficha y vista de cocina.
 *
 * El listado y las fichas de recetas públicas son accesibles sin registrarse;
 * el resto exige usuario. Los permisos sobre cada receta los decide RecetaVoter.
 * Ver doc/COCINA.md.
 */
#[Route('/receta')]
final class RecetaController extends AbstractController
{
    #[Route('', name: 'app_receta_index', methods: ['GET'])]
    public function index(
        Request $request,
        RecetaRepository $recetaRepository,
        IngredienteRepository $ingredienteRepository,
        RecetaEtiquetaRepository $etiquetaRepository,
    ): Response {
        // Enlaces antiguos ?ingrediente=N: ahora es «Que lleve…» (con[]=N)
        $antiguo = $request->query->all()['ingrediente'] ?? null;
        if (\is_string($antiguo) && ctype_digit($antiguo)) {
            $query = $request->query->all();
            unset($query['ingrediente']);
            $query['con'] = [$antiguo];

            return $this->redirectToRoute('app_receta_index', $query, Response::HTTP_MOVED_PERMANENTLY);
        }

        $user = $this->getUsuario();

        $opciones = [
            'con_usuario' => $user !== null,
            'ingredientes' => $ingredienteRepository->findUsadosEnRecetasVisibles($user),
            'etiquetas' => $etiquetaRepository->findNombresByUser($user),
        ];
        $filtro = $this->createForm(RecetaFiltroType::class, null, $opciones);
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
                $filtro = $this->createForm(RecetaFiltroType::class, $criterios, $opciones);
            }
        }

        return $this->render('receta/index.html.twig', [
            'recetas' => $recetaRepository->buscar($user, $criterios),
            // Para ofrecer compartir la etiqueta por la que se filtra
            'etiquetaFiltrada' => $user !== null && ($criterios['etiqueta'] ?? null) ? $etiquetaRepository->findOneByUserAndNombre($user, $criterios['etiqueta']) : null,
            'filtro' => $filtro,
            'orden' => $criterios['orden'] ?? 'titulo',
            'direccion' => $criterios['direccion'] ?? 'asc',
            'hayFiltros' => array_filter(
                array_diff_key($criterios, array_flip(['orden', 'direccion', 'ambito']))
            ) !== [] || ($criterios['ambito'] ?? RecetaRepository::AMBITO_TODAS) !== RecetaRepository::AMBITO_TODAS,
        ]);
    }

    /**
     * «¿Qué cocino?»: recetas según lo que tengo en casa, con lo que falta.
     * Para «que lleve…» está el filtro del listado (con[] y sin[]).
     */
    #[Route('/que-cocino', name: 'app_receta_que_cocino', methods: ['GET'])]
    public function queCocino(Request $request, IngredienteRepository $ingredienteRepository, QueCocino $queCocino): Response
    {
        $user = $this->getUsuario();
        $opciones = ['ingredientes' => $ingredienteRepository->findUsadosEnRecetasVisibles($user)];
        $form = $this->createForm(QueCocinoType::class, null, $opciones);

        // De «tengo» se quitan los ingredientes que ya no existen o no se
        // ven (p. ej. en un enlace guardado) en vez de descartar toda la lista
        $query = array_intersect_key($request->query->all(), $form->all());
        if (\is_array($query['tengo'] ?? null)) {
            $query['tengo'] = array_values(array_filter(
                $query['tengo'],
                fn ($id): bool => \is_string($id) && ctype_digit($id) && isset($opciones['ingredientes'][(int) $id]),
            ));
        }

        // Como en el listado: un valor manipulado en la URL se ignora sin mostrar errores
        $datos = [];
        if ($query !== []) {
            $form->submit($query);
            foreach ($form as $nombre => $campo) {
                if ($campo->isValid()) {
                    $datos[$nombre] = $campo->getData();
                }
            }
            if (!$form->isValid()) {
                $form = $this->createForm(QueCocinoType::class, $datos, $opciones);
            }
        }

        $tengo = $datos['tengo'] ?? [];
        $faltan = $datos['faltan'] ?? QueCocinoType::FALTAN_CUALQUIERA;

        return $this->render('receta/que_cocino.html.twig', [
            'form' => $form->createView(),
            'buscado' => $tengo !== [],
            'resultados' => $queCocino->buscar(
                $user,
                $tengo,
                (bool) ($datos['basicos'] ?? false),
                $faltan === QueCocinoType::FALTAN_CUALQUIERA || $faltan === null ? null : (int) $faltan,
                ['tipo' => $datos['tipo'] ?? null, 'tiempoMax' => $datos['tiempoMax'] ?? null],
            ),
        ]);
    }

    /** Antigua ruta "mis recetas": ahora es un filtro del listado. */
    #[Route('/user', name: 'app_receta_user', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function misRecetas(): Response
    {
        return $this->redirectToRoute('app_receta_index', ['ambito' => RecetaRepository::AMBITO_MIAS]);
    }

    #[Route('/new', name: 'app_receta_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, RecetaRepository $recetaRepository, IngredienteRepository $ingredienteRepository): Response
    {
        $user = $this->getUsuario();
        $receta = (new Receta())->setUser($user);

        $form = $this->createForm(RecetaType::class, $receta, ['propietario' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $receta->renumerarLineas();
            $recetaRepository->add($receta, true);
            $this->addFlash('success', 'Receta guardada.');

            return $this->redirectToRoute('app_receta_show', ['id' => $receta->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('receta/new.html.twig', [
            'receta' => $receta,
            'form' => $form,
            'catalogo' => $ingredienteRepository->findNombres(),
        ]);
    }

    #[Route('/{id}', name: 'app_receta_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(RecetaVoter::VIEW, subject: 'receta')]
    public function show(Receta $receta): Response
    {
        return $this->render('receta/show.html.twig', [
            'receta' => $receta,
        ]);
    }

    /**
     * Vista de cocina: ingredientes y elaboración a pantalla completa, con
     * letra grande, para seguir la receta mientras se cocina o para imprimir.
     */
    #[Route('/{id}/cocina', name: 'app_receta_cocina', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(RecetaVoter::VIEW, subject: 'receta')]
    public function cocina(Receta $receta): Response
    {
        return $this->render('receta/cocina.html.twig', [
            'receta' => $receta,
        ]);
    }

    #[Route('/{id}/json', name: 'app_receta_show_json', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(RecetaVoter::VIEW, subject: 'receta')]
    public function showJson(
        Receta $receta,
        #[Autowire(service: 'html_sanitizer.sanitizer.app.receta_sanitizer')] HtmlSanitizerInterface $sanitizer,
    ): JsonResponse {
        $ingredientes = [];
        foreach ($receta->getLineas() as $linea) {
            $ingredientes[] = [
                'nombre' => $linea->getIngrediente()?->getNombre(),
                'cantidad' => $linea->getCantidadNumero(),
                'unidad' => $linea->getUnidad()?->value,
                'nota' => $linea->getNota(),
                'opcional' => $linea->isOpcional(),
                // Sustituto de la línea principal anterior («o bien»)
                'alternativa' => $linea->getAlternativaDe() !== null,
            ];
        }

        // Las notas son privadas del autor: no se incluyen
        return $this->json([
            'id' => $receta->getId(),
            'titulo' => $receta->getTitulo(),
            'tipo' => $receta->getTipo()?->value,
            'raciones' => $receta->getRaciones(),
            'tiempoPreparacion' => $receta->getTiempoPreparacion(),
            'tiempoCoccion' => $receta->getTiempoCoccion(),
            'dificultad' => $receta->getDificultad(),
            'ingredientes' => $ingredientes,
            'elaboracion' => $sanitizer->sanitize($receta->getElaboracion() ?? ''),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_receta_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(RecetaVoter::EDIT, subject: 'receta')]
    public function edit(Request $request, Receta $receta, RecetaRepository $recetaRepository, IngredienteRepository $ingredienteRepository): Response
    {
        $form = $this->createForm(RecetaType::class, $receta, [
            'propietario' => $receta->getUser(),
            'con_etiquetas' => $receta->getUser()?->getId() === $this->getUser()?->getId(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $receta->renumerarLineas();
            // Fuerza la fecha de modificación aunque sólo cambien ingredientes o etiquetas
            $receta->marcarActualizada();
            $recetaRepository->add($receta, true);
            $this->addFlash('success', 'Receta actualizada.');

            return $this->redirectToRoute('app_receta_show', ['id' => $receta->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('receta/edit.html.twig', [
            'receta' => $receta,
            'form' => $form,
            'catalogo' => $ingredienteRepository->findNombres(),
        ]);
    }

    #[Route('/{id}', name: 'app_receta_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(RecetaVoter::DELETE, subject: 'receta')]
    public function delete(Request $request, Receta $receta, RecetaRepository $recetaRepository): Response
    {
        if ($this->isCsrfTokenValid('delete' . $receta->getId(), $request->getPayload()->getString('_token'))) {
            $recetaRepository->remove($receta, true);
            $this->addFlash('success', 'Receta eliminada.');
        }

        return $this->redirectToRoute('app_receta_index', [], Response::HTTP_SEE_OTHER);
    }

    private function getUsuario(): ?User
    {
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }
}
