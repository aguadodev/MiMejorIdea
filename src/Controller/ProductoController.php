<?php

namespace App\Controller;

use App\Entity\ListaCompra;
use App\Entity\Producto;
use App\Entity\User;
use App\Form\ProductoType;
use App\Repository\ListaCompraRepository;
use App\Repository\ProductoRepository;
use App\Security\Voter\CocinaPlanVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * «Mis productos»: lo que compra cada usuario, con marca, envase, si es
 * habitual y sus enlaces a las tiendas online. Son privados de su dueño.
 * Ver doc/COCINA.md, secciones 8.2 y 8.3.
 *
 * Si se llega desde una lista (?lista=ID&super=clave), al guardar se vuelve a ella.
 */
#[Route('/mis-productos')]
#[IsGranted('ROLE_USER')]
final class ProductoController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ListaCompraRepository $listas,
    ) {
    }

    #[Route('', name: 'app_producto_index', methods: ['GET'])]
    public function index(ProductoRepository $productos): Response
    {
        return $this->render('producto/index.html.twig', [
            'productos' => $productos->findDeUsuario($this->getUsuario()),
        ]);
    }

    #[Route('/new', name: 'app_producto_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $producto = (new Producto())->setUser($this->getUsuario())
            ->setNombre(mb_substr($request->query->getString('nombre'), 0, 100) ?: null);
        $form = $this->createForm(ProductoType::class, $producto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($producto);
            $this->em->flush();
            $this->addFlash('success', sprintf('Producto guardado: %s.', $producto->getNombre()));

            return $this->volver($request);
        }

        return $this->render('producto/new.html.twig', ['form' => $form, 'lista' => $this->listaDeOrigen($request)]);
    }

    #[Route('/{id}/edit', name: 'app_producto_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'producto')]
    public function edit(Producto $producto, Request $request): Response
    {
        $form = $this->createForm(ProductoType::class, $producto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', sprintf('Producto guardado: %s.', $producto->getNombre()));

            return $this->volver($request);
        }

        return $this->render('producto/edit.html.twig', [
            'producto' => $producto,
            'form' => $form,
            'lista' => $this->listaDeOrigen($request),
        ]);
    }

    #[Route('/{id}', name: 'app_producto_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'producto')]
    public function delete(Producto $producto, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete' . $producto->getId(), $request->getPayload()->getString('_token'))) {
            $this->em->remove($producto);
            $this->em->flush();
            $this->addFlash('success', sprintf('Producto borrado: %s. Las listas que lo tenían no cambian.', $producto->getNombre()));
        }

        return $this->redirectToRoute('app_producto_index', [], Response::HTTP_SEE_OTHER);
    }

    /** La lista de la que se viene, si es del usuario. */
    private function listaDeOrigen(Request $request): ?ListaCompra
    {
        $id = $request->query->getInt('lista');
        $lista = $id > 0 ? $this->listas->find($id) : null;

        return $lista !== null && $lista->esPropietario($this->getUsuario()) ? $lista : null;
    }

    private function volver(Request $request): Response
    {
        $lista = $this->listaDeOrigen($request);
        if ($lista === null) {
            return $this->redirectToRoute('app_producto_index', [], Response::HTTP_SEE_OTHER);
        }
        $super = $request->query->getString('super');

        return $this->redirectToRoute('app_lista_compra_show', array_filter([
            'id' => $lista->getId(),
            'super' => preg_match('/^[a-z0-9.-]{1,60}$/', $super) ? $super : null,
        ]), Response::HTTP_SEE_OTHER);
    }

    private function getUsuario(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
