<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Form\UsuarioFiltroType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestión de usuarios por el administrador.
 *
 * Reglas:
 * - El administrador no puede desactivarse, quitarse el rol ni borrarse a sí
 *   mismo: así siempre queda al menos un administrador activo.
 * - Solo se borran usuarios sin contenido (recetas, menús, listas de la
 *   compra, temas, viajes, solicitudes, ubicaciones). Con contenido, se desactivan.
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/usuarios')]
final class UserController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
    ) {
    }

    #[Route('', name: 'app_user_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $filtro = $this->createForm(UsuarioFiltroType::class);
        $filtro->handleRequest($request);
        // Valores manipulados: se ignoran y se muestran todos
        $criterios = $filtro->isSubmitted() && $filtro->isValid() ? (array) $filtro->getData() : [];

        return $this->render('user/index.html.twig', [
            // createView(): un filtro manipulado no convierte el listado en un 422
            'filtro' => $filtro->createView(),
            'usuarios' => $this->users->buscar($criterios),
            'hayFiltros' => ($criterios['q'] ?? '') !== '' || ($criterios['estado'] ?? '') !== '',
        ]);
    }

    #[Route('/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, UserPasswordHasherInterface $hasher): Response
    {
        $user = new User();
        $user->setIsVerified(true); // lo da de alta el administrador
        $form = $this->createForm(UserType::class, $user, ['nueva' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->aplicarFormulario($form, $user, $hasher);
            $this->em->persist($user);
            $this->em->flush();
            $this->addFlash('success', sprintf('Usuario «%s» creado.', $user));

            return $this->redirectToRoute('app_user_show', ['id' => $user->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}', name: 'app_user_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $user): Response
    {
        $contenido = $this->users->contarContenido($user);

        return $this->render('user/show.html.twig', [
            'user' => $user,
            'contenido' => $contenido,
            'sePuedeBorrar' => !$this->esPropia($user) && array_sum($contenido) === 0,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, UserPasswordHasherInterface $hasher): Response
    {
        $form = $this->createForm(UserType::class, $user, [
            'propia' => $this->esPropia($user),
            'administrador' => $user->esAdmin(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->aplicarFormulario($form, $user, $hasher);
            $user->setUpdatedAt(new \DateTime());
            $this->em->flush();
            $this->addFlash('success', sprintf('Cambios de «%s» guardados.', $user));

            return $this->redirectToRoute('app_user_show', ['id' => $user->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/edit.html.twig', ['user' => $user, 'form' => $form]);
    }

    /** Activa o desactiva la cuenta (botón rápido del listado y de la ficha) */
    #[Route('/{id}/activar', name: 'app_user_activar', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function activar(Request $request, User $user): Response
    {
        $volver = $this->redirectToRoute('app_user_show', ['id' => $user->getId()], Response::HTTP_SEE_OTHER);

        if (!$this->isCsrfTokenValid('activar' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'No se ha podido cambiar: el formulario ha caducado. Inténtalo de nuevo.');

            return $volver;
        }
        if ($this->esPropia($user)) {
            $this->addFlash('danger', 'No puedes desactivar tu propia cuenta.');

            return $volver;
        }

        $user->setEnabled(!$user->isEnabled());
        $user->setUpdatedAt(new \DateTime());
        $this->em->flush();
        $this->addFlash('success', sprintf(
            $user->isEnabled() ? 'Cuenta de «%s» activada.' : 'Cuenta de «%s» desactivada: ya no puede iniciar sesión.',
            $user,
        ));

        return $volver;
    }

    #[Route('/{id}', name: 'app_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, User $user): Response
    {
        $volver = $this->redirectToRoute('app_user_show', ['id' => $user->getId()], Response::HTTP_SEE_OTHER);

        if ($this->esPropia($user)) {
            $this->addFlash('danger', 'No puedes borrar tu propia cuenta.');

            return $volver;
        }
        if (array_sum($this->users->contarContenido($user)) > 0) {
            $this->addFlash('danger', sprintf('No se puede borrar «%s» porque tiene contenido. Puedes desactivar su cuenta.', $user));

            return $volver;
        }
        if (!$this->isCsrfTokenValid('delete' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'No se ha podido borrar: el formulario ha caducado. Inténtalo de nuevo.');

            return $volver;
        }

        $nombre = (string) $user;
        $this->em->remove($user);
        $this->em->flush();
        $this->addFlash('success', sprintf('Usuario «%s» borrado.', $nombre));

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }

    /** Lo que el formulario no guarda solo: contraseña cifrada y rol de administrador */
    private function aplicarFormulario(FormInterface $form, User $user, UserPasswordHasherInterface $hasher): void
    {
        $clave = (string) $form->get('plainPassword')->getData();
        if ($clave !== '') {
            $user->setPassword($hasher->hashPassword($user, $clave));
        }

        if (!$this->esPropia($user)) {
            $user->setRoles($form->get('administrador')->getData() ? ['ROLE_ADMIN'] : []);
        }
    }

    private function esPropia(User $user): bool
    {
        return $user === $this->getUser();
    }
}
