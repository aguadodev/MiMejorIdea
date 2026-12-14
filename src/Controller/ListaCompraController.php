<?php

namespace App\Controller;

use App\Entity\ListaCompra;
use App\Entity\ListaCompraItem;
use App\Entity\Producto;
use App\Entity\User;
use App\Form\ListaCompraItemType;
use App\Form\ListaCompraType;
use App\Repository\IngredienteRepository;
use App\Repository\ListaCompraRepository;
use App\Repository\ProductoRepository;
use App\Security\Voter\CocinaPlanVoter;
use App\Service\ListaCompraSugerencias;
use App\Util\Supermercado;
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
 *
 * Con «Mis productos»: sugerencias al escribir, «Añadir habituales»,
 * guardar un producto de la lista como mío y el «modo súper» (?super=clave),
 * que enlaza cada producto con su ficha en la tienda online elegida.
 * Ver doc/COCINA.md, sección 8.
 */
#[Route('/lista-compra')]
#[IsGranted('ROLE_USER')]
final class ListaCompraController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductoRepository $productos,
        private readonly IngredienteRepository $ingredientes,
        private readonly ListaCompraSugerencias $sugerencias,
    ) {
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
    public function show(ListaCompra $lista, Request $request): Response
    {
        return $this->renderShow($lista, $this->formItem($lista, new ListaCompraItem()), $request);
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
            $this->enlazar($item);
            $lista->addItem($item);
            $lista->marcarActualizada();
            $this->em->flush();

            return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->renderShow($lista, $form, $request, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * «Añadir habituales»: los productos habituales, marcados salvo los que
     * ya están en la lista, para quitar lo que esta vez no hace falta.
     */
    #[Route('/{id}/habituales', name: 'app_lista_compra_habituales', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function habituales(ListaCompra $lista, Request $request): Response
    {
        $habituales = $this->productos->findHabituales($this->getUsuario());
        $enLista = [];
        foreach ($lista->getItems() as $item) {
            if ($item->getProducto() !== null) {
                $enLista[$item->getProducto()->getId()] = true;
            }
        }

        if ($request->isMethod('POST') && $this->isCsrfTokenValid('habituales' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            $elegidos = array_map('intval', $request->getPayload()->all('productos'));
            $anadidos = 0;
            foreach ($habituales as $producto) {
                if (\in_array($producto->getId(), $elegidos, true)) {
                    $lista->addItem($this->itemDe($producto, $producto->getCantidadHabitual()));
                    ++$anadidos;
                }
            }
            $lista->marcarActualizada();
            $this->em->flush();
            $this->addFlash('success', $anadidos === 1 ? 'Añadido 1 producto habitual.' : sprintf('Añadidos %d productos habituales.', $anadidos));

            return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('lista_compra/habituales.html.twig', [
            'lista' => $lista,
            'habituales' => $habituales,
            'enLista' => $enLista,
        ]);
    }

    /**
     * Guarda un producto de la lista en «Mis productos» (o abre el que ya
     * hay con ese nombre) para ponerle sus enlaces a las tiendas.
     */
    #[Route('/{id}/item/{item}/producto', name: 'app_lista_compra_item_producto', requirements: ['id' => '\d+', 'item' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'lista')]
    public function guardarProducto(ListaCompra $lista, ListaCompraItem $item, Request $request): Response
    {
        $this->comprobarItem($lista, $item);
        if (!$this->isCsrfTokenValid('lista-item' . $lista->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
        }

        $producto = $item->getProducto() ?? $this->productos->findPorNombre($this->getUsuario(), (string) $item->getNombre());
        if ($producto === null) {
            $producto = (new Producto())
                ->setUser($this->getUsuario())
                ->setNombre(mb_substr((string) $item->getNombre(), 0, 100))
                ->setPasillo($item->getPasillo())
                ->setIngrediente($item->getIngrediente())
                ->setCantidadHabitual($item->isManual() ? $item->getCantidad() : null);
            $this->em->persist($producto);
            $this->addFlash('success', sprintf('«%s» está ahora en tus productos: añade su enlace a la tienda o márcalo como habitual.', $producto->getNombre()));
        }
        $item->setProducto($producto);
        $this->em->flush();

        return $this->redirectToRoute('app_producto_edit', array_filter([
            'id' => $producto->getId(),
            'lista' => $lista->getId(),
            'super' => $this->superElegido($request->getPayload()->getString('super')),
        ]), Response::HTTP_SEE_OTHER);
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

        return $this->redirectToRoute('app_lista_compra_show', array_filter(['id' => $lista->getId(), 'super' => $this->superElegido($request->getPayload()->getString('super')), '_fragment' => 'item-' . $item->getId()]), Response::HTTP_SEE_OTHER);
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

        return $this->redirectToRoute('app_lista_compra_show', array_filter(['id' => $lista->getId(), 'super' => $this->superElegido($request->getPayload()->getString('super'))]), Response::HTTP_SEE_OTHER);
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

    /**
     * Lo añadido a mano se enlaza con «Mis productos» o con el catálogo de
     * ingredientes si el nombre coincide, y toma su pasillo si no se eligió.
     */
    private function enlazar(ListaCompraItem $item): void
    {
        $nombre = (string) $item->getNombre();
        $producto = $this->productos->findPorNombre($this->getUsuario(), $nombre);
        $ingrediente = $producto?->getIngrediente() ?? $this->ingredientes->findOneByNombreNormalizado($nombre);

        $item->setProducto($producto)->setIngrediente($ingrediente);
        if ($item->getPasillo() === null) {
            $item->setPasillo($producto?->getPasillo() ?? $ingrediente?->getPasillo());
        }
    }

    private function itemDe(Producto $producto, ?string $cantidad): ListaCompraItem
    {
        return (new ListaCompraItem())
            ->setManual(true)
            ->setProducto($producto)
            ->setIngrediente($producto->getIngrediente())
            ->setNombre($producto->getNombre())
            ->setPasillo($producto->getPasillo() ?? $producto->getIngrediente()?->getPasillo())
            ->setCantidad($cantidad);
    }

    /** Clave de supermercado válida o null. */
    private function superElegido(string $super): ?string
    {
        return $super !== '' && \in_array($super, $this->productos->findSupermercados($this->getUsuario()), true) ? $super : null;
    }

    private function renderShow(ListaCompra $lista, FormInterface $form, Request $request, int $status = Response::HTTP_OK): Response
    {
        $usuario = $this->getUsuario();
        $super = $this->superElegido($request->query->getString('super'));

        return $this->render('lista_compra/show.html.twig', [
            'lista' => $lista,
            'form' => $form->createView(),
            'texto' => $this->renderView('lista_compra/_texto.txt.twig', ['lista' => $lista]),
            'sugerencias' => $this->sugerencias->para($usuario),
            'numHabituales' => \count($this->productos->findHabituales($usuario)),
            'supermercados' => array_combine(
                $claves = $this->productos->findSupermercados($usuario),
                array_map([Supermercado::class, 'nombre'], $claves),
            ),
            'super' => $super,
        ], new Response(null, $status));
    }

    private function getUsuario(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
