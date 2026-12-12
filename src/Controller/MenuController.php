<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\MenuComida;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\MenuMomento;
use App\Form\MenuComidaType;
use App\Form\MenuType;
use App\Repository\ListaCompraRepository;
use App\Repository\MenuRepository;
use App\Repository\RecetaRepository;
use App\Security\Voter\CocinaPlanVoter;
use App\Security\Voter\RecetaVoter;
use App\Service\ListaCompraGenerador;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Menús semanales: cuadrícula días × momentos, copiar la semana anterior y
 * generar la lista de la compra. Cada menú es privado de su propietario.
 * Ver doc/COCINA.md.
 */
#[Route('/menu')]
#[IsGranted('ROLE_USER')]
final class MenuController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ListaCompraRepository $listas,
    ) {
    }

    #[Route('', name: 'app_menu_index', methods: ['GET'])]
    public function index(MenuRepository $menus): Response
    {
        $user = $this->getUsuario();

        return $this->render('menu/index.html.twig', [
            'menus' => $menus->findDeUsuario($user),
            'estaSemana' => Menu::lunesDe(new \DateTimeImmutable()),
        ]);
    }

    /**
     * Abre el menú de la semana de la fecha (por defecto, la actual), o lleva
     * a crearlo. Con ?receta=N la deja elegida en el formulario de añadir.
     */
    #[Route('/semana/{fecha}', name: 'app_menu_semana', requirements: ['fecha' => '\d{4}-\d{2}-\d{2}'], defaults: ['fecha' => null], methods: ['GET'])]
    public function semana(?string $fecha, Request $request, MenuRepository $menus): Response
    {
        $dia = $fecha !== null ? \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha) : new \DateTimeImmutable();
        if ($dia === false || $dia->format('Y-m-d') !== ($fecha ?? $dia->format('Y-m-d'))) {
            throw $this->createNotFoundException('Fecha no válida.');
        }

        $extra = self::recetaDeLaQuery($request);
        $menu = $menus->findSemana($this->getUsuario(), $dia);
        if ($menu !== null) {
            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()] + $extra);
        }

        return $this->redirectToRoute('app_menu_new', ['semana' => Menu::lunesDe($dia)->format('Y-m-d')] + $extra);
    }

    #[Route('/new', name: 'app_menu_new', methods: ['GET', 'POST'])]
    public function new(Request $request, MenuRepository $menus): Response
    {
        $user = $this->getUsuario();
        $semana = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('semana')) ?: new \DateTimeImmutable();

        // El último menú da los comensales habituales
        $anterior = $menus->findDeUsuario($user)[0] ?? null;
        $menu = (new Menu())->setUser($user)->setSemana($semana)->setComensales($anterior?->getComensales() ?? 2);

        $form = $this->createForm(MenuType::class, $menu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($menu);
            $this->em->flush();
            $this->addFlash('success', sprintf('Menú creado: %s.', $menu->getNombre()));

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()] + self::recetaDeLaQuery($request), Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu/new.html.twig', ['menu' => $menu, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_menu_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function show(Menu $menu, Request $request, RecetaRepository $recetas): Response
    {
        $comida = (new MenuComida())->setDia(self::hoyEn($menu))->setMomento(MenuMomento::COMIDA);

        // Desde la ficha de una receta: «Añadir al menú»
        $recetaId = $request->query->get('receta');
        if (\is_string($recetaId) && ctype_digit($recetaId)) {
            $receta = $recetas->find((int) $recetaId);
            if ($receta instanceof Receta && $this->isGranted(RecetaVoter::VIEW, $receta)) {
                $comida->setReceta($receta);
            }
        }

        return $this->renderShow($menu, $this->formComida($menu, $comida));
    }

    #[Route('/{id}/comida', name: 'app_menu_comida_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function nuevaComida(Menu $menu, Request $request): Response
    {
        $comida = new MenuComida();
        $menu->addComida($comida);
        $form = $this->formComida($menu, $comida);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $menu->marcarActualizado();
            $this->em->flush();
            $this->addFlash('success', sprintf('Añadido: %s, %s %s.', $comida->getTitulo(), mb_strtolower(Menu::DIAS[$comida->getDia()]), mb_strtolower($comida->getMomento()->label())));

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId(), '_fragment' => 'dia-' . $comida->getDia()], Response::HTTP_SEE_OTHER);
        }

        $menu->removeComida($comida);

        return $this->renderShow($menu, $form, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    #[Route('/{id}/comida/{comida}/borrar', name: 'app_menu_comida_delete', requirements: ['id' => '\d+', 'comida' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function borrarComida(Menu $menu, MenuComida $comida, Request $request): Response
    {
        if ($comida->getMenu() !== $menu) {
            throw $this->createNotFoundException();
        }
        if ($this->isCsrfTokenValid('borrar-comida' . $comida->getId(), $request->getPayload()->getString('_token'))) {
            $menu->removeComida($comida);
            $menu->marcarActualizado();
            $this->em->flush();
        }

        return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId(), '_fragment' => 'dia-' . $comida->getDia()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/edit', name: 'app_menu_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function edit(Menu $menu, Request $request): Response
    {
        $form = $this->createForm(MenuType::class, $menu);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $menu->marcarActualizado();
            $this->em->flush();
            $this->addFlash('success', 'Menú guardado.');

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('menu/edit.html.twig', ['menu' => $menu, 'form' => $form]);
    }

    /** Sustituye las comidas por las del menú de la semana anterior. */
    #[Route('/{id}/copiar-anterior', name: 'app_menu_copiar', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function copiarAnterior(Menu $menu, Request $request, MenuRepository $menus): Response
    {
        if (!$this->isCsrfTokenValid('copiar' . $menu->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        $anterior = $menus->findSemana($this->getUsuario(), $menu->getSemana()->modify('-7 days'));
        if ($anterior === null || $anterior->getComidas()->isEmpty()) {
            $this->addFlash('warning', 'La semana anterior no tiene menú o está vacío.');

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        foreach ($menu->getComidas()->toArray() as $comida) {
            $menu->removeComida($comida);
        }
        foreach ($anterior->getComidas() as $comida) {
            $menu->addComida($comida->copiar());
        }
        $menu->marcarActualizado();
        $this->em->flush();
        $this->addFlash('success', sprintf('Copiadas %d comidas de la semana anterior.', $anterior->getComidas()->count()));

        return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Genera una lista de la compra nueva (una copia) con las recetas del menú. */
    #[Route('/{id}/lista', name: 'app_menu_lista', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function generarLista(Menu $menu, Request $request, ListaCompraGenerador $generador): Response
    {
        if (!$this->isCsrfTokenValid('lista' . $menu->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        if ($menu->getComidas()->isEmpty()) {
            $this->addFlash('warning', 'El menú está vacío: añade alguna comida antes de hacer la lista.');

            return $this->redirectToRoute('app_menu_show', ['id' => $menu->getId()], Response::HTTP_SEE_OTHER);
        }

        $resultado = $generador->generar($menu);
        $lista = $resultado['lista'];
        $this->em->persist($lista);
        $this->em->flush();

        $this->addFlash('success', sprintf('Lista de la compra creada con %d productos.', $lista->getItems()->count()));
        if ($resultado['omitidas'] !== []) {
            $this->addFlash('warning', 'No se han incluido los ingredientes de: ' . implode(', ', $resultado['omitidas']) . '.');
        }
        if ($resultado['sinRaciones'] !== []) {
            $this->addFlash('info', 'Estas recetas no dicen para cuántas raciones son; se han tomado sus cantidades tal cual: ' . implode(', ', $resultado['sinRaciones']) . '.');
        }

        return $this->redirectToRoute('app_lista_compra_show', ['id' => $lista->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}', name: 'app_menu_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(CocinaPlanVoter::GESTIONAR, subject: 'menu')]
    public function delete(Menu $menu, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete' . $menu->getId(), $request->getPayload()->getString('_token'))) {
            $this->em->remove($menu);
            $this->em->flush();
            $this->addFlash('success', sprintf('Menú borrado: %s.', $menu->getNombre()));
        }

        return $this->redirectToRoute('app_menu_index', [], Response::HTTP_SEE_OTHER);
    }

    private function formComida(Menu $menu, MenuComida $comida): FormInterface
    {
        return $this->createForm(MenuComidaType::class, $comida, [
            'menu' => $menu,
            'usuario' => $this->getUsuario(),
            'action' => $this->generateUrl('app_menu_comida_new', ['id' => $menu->getId()]),
        ]);
    }

    private function renderShow(Menu $menu, FormInterface $form, int $status = Response::HTTP_OK): Response
    {
        return $this->render('menu/show.html.twig', [
            'menu' => $menu,
            'form' => $form->createView(),
            'momentos' => MenuMomento::cases(),
            'listas' => $this->listas->findDeMenu($menu),
            'hoy' => (new \DateTimeImmutable())->format('Y-m-d'),
        ], new Response(null, $status));
    }

    /** Día de hoy si cae en la semana del menú; si no, el lunes. */
    private static function hoyEn(Menu $menu): int
    {
        $dias = (int) $menu->getSemana()->diff(new \DateTimeImmutable('today'))->format('%r%a');

        return $dias >= 0 && $dias <= 6 ? $dias : 0;
    }

    /** @return array{receta?: string} */
    private static function recetaDeLaQuery(Request $request): array
    {
        $receta = $request->query->get('receta');

        return \is_string($receta) && ctype_digit($receta) ? ['receta' => $receta] : [];
    }

    private function getUsuario(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
