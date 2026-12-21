<?php

namespace App\Controller;

use App\Entity\Tema;
use App\Entity\User;
use App\Form\TemaFiltroType;
use App\Form\TemaType;
use App\Repository\TemaEtiquetaRepository;
use App\Repository\TemaRepository;
use App\Security\Voter\TemaVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Cancionero: temas musicales para tocar, con adaptación propia, enlaces y
 * etiquetas. Todo exige usuario registrado salvo la ficha de un tema público,
 * que puede ver cualquiera con el enlace (lo decide TemaVoter).
 */
#[Route('/tema')]
final class TemaController extends AbstractController
{
    #[Route('', name: 'app_tema_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        Request $request,
        TemaRepository $temaRepository,
        TemaEtiquetaRepository $etiquetaRepository,
    ): Response {
        $user = $this->getUsuario();

        $opciones = ['etiquetas' => $etiquetaRepository->findNombresByUser($user)];
        $filtro = $this->createForm(TemaFiltroType::class, null, $opciones);
        $filtro->handleRequest($request);

        $criterios = [];
        if ($filtro->isSubmitted()) {
            foreach ($filtro as $nombre => $campo) {
                if ($campo->isValid()) {
                    $criterios[$nombre] = $campo->getData();
                }
            }

            // Un valor no válido en la URL (p. ej. una etiqueta que ya no existe)
            // se ignora sin mostrar errores: se rehace el filtro con lo válido
            if (!$filtro->isValid()) {
                $filtro = $this->createForm(TemaFiltroType::class, $criterios, $opciones);
            }
        }

        return $this->render('tema/index.html.twig', [
            'temas' => $temaRepository->buscar($user, $criterios),
            // Para ofrecer compartir la etiqueta por la que se filtra
            'etiquetaFiltrada' => ($criterios['etiqueta'] ?? null) ? $etiquetaRepository->findOneByUserAndNombre($user, $criterios['etiqueta']) : null,
            'filtro' => $filtro,
            'orden' => $criterios['orden'] ?? 'titulo',
            'direccion' => $criterios['direccion'] ?? 'asc',
            'hayFiltros' => array_filter(
                array_diff_key($criterios, array_flip(['orden', 'direccion', 'ambito']))
            ) !== [] || ($criterios['ambito'] ?? TemaRepository::AMBITO_TODOS) !== TemaRepository::AMBITO_TODOS,
        ]);
    }

    #[Route('/new', name: 'app_tema_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, TemaRepository $temaRepository): Response
    {
        $user = $this->getUsuario();
        $tema = (new Tema())->setPropietario($user);

        $form = $this->createForm(TemaType::class, $tema, ['propietario' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $temaRepository->add($tema, true);
            $this->addFlash('success', 'Tema guardado.');

            return $this->redirectToRoute('app_tema_show', ['id' => $tema->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('tema/new.html.twig', [
            'tema' => $tema,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_tema_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TemaVoter::VIEW, subject: 'tema')]
    public function show(Tema $tema): Response
    {
        return $this->render('tema/show.html.twig', [
            'tema' => $tema,
        ]);
    }

    /**
     * Vista de atril: sólo la adaptación, maquetada en hojas A4 que se ajustan
     * a 1 o 2 páginas. Sirve para imprimir y para tocar frente a la pantalla.
     */
    #[Route('/{id}/atril', name: 'app_tema_atril', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TemaVoter::VIEW, subject: 'tema')]
    public function atril(Tema $tema): Response
    {
        return $this->render('tema/atril.html.twig', [
            'tema' => $tema,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_tema_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TemaVoter::EDIT, subject: 'tema')]
    public function edit(Request $request, Tema $tema, TemaRepository $temaRepository): Response
    {
        $form = $this->createForm(TemaType::class, $tema, [
            'propietario' => $tema->getPropietario(),
            'datos_personales' => $tema->getPropietario()?->getId() === $this->getUsuario()->getId(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Fuerza la fecha de modificación aunque sólo cambien enlaces o etiquetas
            $tema->marcarActualizado();
            $temaRepository->add($tema, true);
            $this->addFlash('success', 'Tema actualizado.');

            return $this->redirectToRoute('app_tema_show', ['id' => $tema->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('tema/edit.html.twig', [
            'tema' => $tema,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_tema_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TemaVoter::DELETE, subject: 'tema')]
    public function delete(Request $request, Tema $tema, TemaRepository $temaRepository): Response
    {
        if ($this->isCsrfTokenValid('delete' . $tema->getId(), $request->getPayload()->getString('_token'))) {
            $temaRepository->remove($tema, true);
            $this->addFlash('success', 'Tema eliminado.');
        }

        return $this->redirectToRoute('app_tema_index', [], Response::HTTP_SEE_OTHER);
    }

    private function getUsuario(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
