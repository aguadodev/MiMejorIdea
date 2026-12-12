<?php

namespace App\Controller;

use App\Entity\ListaCompraItem;
use App\Repository\ListaCompraRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Lista de la compra compartida con un enlace secreto: quien lo tenga puede
 * verla y marcar lo comprado, sin registrarse. No puede añadir ni borrar.
 */
#[Route('/lista-compra/compartida/{token}', requirements: ['token' => '[0-9a-f]{32}'])]
final class ListaCompraCompartidaController extends AbstractController
{
    #[Route('', name: 'app_lista_compra_compartida', methods: ['GET'])]
    public function show(string $token, ListaCompraRepository $listas): Response
    {
        $lista = $listas->findCompartida($token) ?? throw $this->createNotFoundException('Esta lista ya no está compartida.');

        $response = $this->render('lista_compra/compartida.html.twig', ['lista' => $lista, 'imprimir' => false]);
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }

    #[Route('/item/{item}/comprado', name: 'app_lista_compra_compartida_comprado', requirements: ['item' => '\d+'], methods: ['POST'])]
    public function comprado(string $token, ListaCompraItem $item, Request $request, ListaCompraRepository $listas, EntityManagerInterface $em): Response
    {
        $lista = $listas->findCompartida($token);
        if ($lista === null || $item->getLista() !== $lista) {
            throw $this->createNotFoundException();
        }

        if ($this->isCsrfTokenValid('compartida' . $token, $request->getPayload()->getString('_token'))) {
            $item->setComprado(!$item->isComprado());
            $em->flush();
        } elseif ($request->isXmlHttpRequest()) {
            return new Response(null, Response::HTTP_FORBIDDEN);
        }

        if ($request->isXmlHttpRequest()) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        }

        return $this->redirectToRoute('app_lista_compra_compartida', ['token' => $token, '_fragment' => 'item-' . $item->getId()], Response::HTTP_SEE_OTHER);
    }
}
