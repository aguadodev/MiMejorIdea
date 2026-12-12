<?php

namespace App\Controller;

use App\Entity\ListaCompra;
use App\Entity\ListaCompraItem;
use App\Entity\User;
use App\Form\ListaCompraItemType;
use App\Form\ListaCompraType;
use App\Repository\ListaCompraRepository;
use App\Security\Voter\CocinaPlanVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Listas de la compra del usuario: marcar lo comprado, añadir productos a
 * mano, quitar lo que ya hay en casa, imprimir y compartir. La lista
 * compartida (sin registrarse) está en ListaCompraCompartidaController.
 * Ver doc/COCINA.md.
 */
#[Route('/lista-compra')]
#[IsGranted('ROLE_USER')]
final class ListaCompraController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_lista_compra_index', methods: ['GET'])]
    public function index(ListaCompraRepository $listas): Response
    {
        return $this->render('lista_compra/index.html.twig', [
            'listas' => $listas->findDeUsuario($this->getUsuario()),
        ]);
    }

    /** Lista vacía, para rellenar a mano. */
    #[Route('/new', name: 'app_lista_compra_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $lista = (new ListaCompra())->setUser($this->getUsuario())->setNombre('Compra del ' . (new \DateTimeImmutable())->format('j/m/Y'));
        $form = $this->createForm(ListaCompraType::class, $lista);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($lista);
            $this->em->flush();

            return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lista_compra/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_lista_compra_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function show(ListaCompra $lista): Response
    {
        return $this->renderShow($lista, $this->formItem($lista, new ListaCompraItem()));
    }

    #[Route('/{id}/edit', name: 'app_lista_compra_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function edit(ListaCompra $lista, Request $request): Response
    {
        $form = $this->createForm(ListaCompraType::class, $lista);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();

            return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lista_compra/edit.html.twig', ['lista' => $lista, 'form' => $form]);
    }

    /** Versión para imprimir (la misma página que la compartida). */
    #[Route('/{id}/imprimir', name: 'app_lista_compra_imprimir', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function imprimir(ListaCompra $lista): Response
    {
        return $this->render('lista_compra/compartida.html.twig', ['lista' => $lista, 'imprimir' => true]);
    }

    #[Route('/{id}/item', name: 'app_lista_compra_item_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function nuevoItem(ListaCompra $lista, Request $request): Response
    {
        $item = (new ListaCompraItem())->setManual(true);
        $form = $this->formItem($lista, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $lista->addItem($item);
            $lista->marcarActualizada();
            $this->em->flush();

            return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->renderShow($lista, $form, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /** Marcar o desmarcar como comprado. Con fetch() responde 204 sin recargar. */
    #[Route('/{id}/item/{item}/comprado', name: 'app_lista_compra_item_comprado', requirements: ['id' => '\d+', 'item' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function comprado(ListaCompra $lista, ListaCompraItem $item, Request $request): Response
    {
        $this->comprobarItem($lista, $item);
        if ($this->isCsrfTokenValid('lista-item' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            $item->setComprado(!$item->isComprado());
            $this->em->flush();
        } elseif ($request->isXmlHttpRequest()) {
            return new Response(null, Response::HTTP_FORBIDDEN);
        }

        if ($request->isXmlHttpRequest()) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        }

        return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId(), '_fragment' => 'item-' . $item->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Quitar un producto (p. ej. porque ya lo hay en casa). */
    #[Route('/{id}/item/{item}/borrar', name: 'app_lista_compra_item_delete', requirements: ['id' => '\d+', 'item' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function borrarItem(ListaCompra $lista, ListaCompraItem $item, Request $request): Response
    {
        $this->comprobarItem($lista, $item);
        if ($this->isCsrfTokenValid('lista-item' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            $lista->removeItem($item);
            $lista->marcarActualizada();
            $this->em->flush();
        }

        return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/quitar-comprados', name: 'app_lista_compra_quitar_comprados', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function quitarComprados(ListaCompra $lista, Request $request): Response
    {
        if ($this->isCsrfTokenValid('lista-item' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            foreach ($lista->getItems()->toArray() as $item) {
                if ($item->isComprado()) {
                    $lista->removeItem($item);
                }
            }
            $lista->marcarActualizada();
            $this->em->flush();
        }

        return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Crea (o renueva) el enlace secreto, o lo anula. */
    #[Route('/{id}/compartir', name: 'app_lista_compra_compartir', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function compartir(ListaCompra $lista, Request $request): Response
    {
        if ($this->isCsrfTokenValid('compartir' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            if ($request->getPayload()->getString('accion') === 'dejar') {
                $lista->dejarDeCompartir();
                $this->addFlash('success', 'El enlace ya no funciona: la lista vuelve a ser solo tuya.');
            } else {
                $renovar = $lista->isCompartida();
                $lista->compartir();
                $this->addFlash('success', $renovar ? 'Enlace nuevo creado; el anterior ya no funciona.' : 'Enlace creado: quien lo tenga puede ver la lista y marcar lo comprado.');
            }
            $this->em->flush();
        }

        return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId(), '_fragment' => 'compartir'], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}', name: 'app_lista_compra_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function delete(ListaCompra $lista, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            $this->em->remove($lista);
            $this->em->flush();
            $this->addFlash('success', sprintf('Lista borrada: %s.', $lista->getNombre()));
        }

        return $this->redirectToRoute('app_lista_compra_index', [], Response::HTTP_SEE_OTHER);
    }

    private function comprobarItem(ListaCompra $lista, ListaCompraItem $item): void
    {
        if ($item->getLista() !== $lista) {
            throw $this->createNotFoundException();
        }
    }

    private function formItem(ListaCompra $lista, ListaCompraItem $item): FormInterface
    {
        return $this->createForm(ListaCompraItemType::class, $item, [
            'action' => $this->generateUrl('app_lista_compra_item_new', ['id' => $lista->getId()]),
        ]);
    }

    private function renderShow(ListaCompra $lista, FormInterface $form, int $status = Response::HTTP_OK): Response
    {
        return $this->render('lista_compra/show.html.twig', [
            'lista' => $lista,
            'form' => $form->createView(),
            'texto' => $this->renderView('lista_compra/_texto.txt.twig', ['lista' => $lista]),
        ], new Response(null, $status));
    }

    private function getUsuario(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
