<?php

namespace App\Controller;

use App\Entity\Location;
use App\Entity\User;
use App\Form\LocationType;
use App\Repository\LocationRepository;
use App\Repository\ViajeRepository;
use App\Security\Voter\LocationVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Las localizaciones contienen datos personales: sólo para usuarios autenticados
#[IsGranted('ROLE_USER')]
#[Route('/location')]
final class LocationController extends AbstractController
{
    #[Route('/map', name: 'app_location', methods: ['GET', 'POST'])]
    public function map(Request $request, EntityManagerInterface $entityManager): Response
    {
        $location = new Location();
        $form = $this->createForm(LocationType::class, $location);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $location->setUser($this->getUser());
            $entityManager->persist($location);
            $entityManager->flush();

            // Redirige/vuelve a la URL que corresponda o a ver la Localización creada
            $url = $request->query->get('redirect_to');
            // Sólo se permiten rutas internas (evita redirecciones abiertas a otros dominios)
            if (!is_string($url) || !self::esRutaInterna($url))
                return $this->redirectToRoute('app_location_show', ['id' => $location->getId()]);
            else
                return $this->redirect($url);
            
        }

        return $this->render('location/new.html.twig', [
            'location' => $location,
            'form' => $form,
        ]);
    }


    #[Route('/ruta/{home}/{work}', name: 'app_location_ruta', methods: ['GET'])]
    public function ruta(EntityManagerInterface $entityManager, int $home, int $work,): Response
    {
        $homeLocation = $entityManager->getRepository(Location::class)->find($home);
        $workLocation = $entityManager->getRepository(Location::class)->find($work);

        if (!$homeLocation || !$workLocation) {
            throw $this->createNotFoundException("Localización non atopada");
        }

        $this->denyAccessUnlessGranted(LocationVoter::VIEW, $homeLocation);
        $this->denyAccessUnlessGranted(LocationVoter::VIEW, $workLocation);

        return $this->render('location/ruta.html.twig', [
            'homeLocation' => $homeLocation,
            'workLocation' => $workLocation
        ]);
    }


    #[Route(name: 'app_location_index', methods: ['GET'])]
    public function index(LocationRepository $locationRepository): Response
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        // Por el nombre que se muestra (el propio o «Calle, Ciudad»), en orden alfabético español
        $locations = $locationRepository->findByUser($user);
        $orden = class_exists(\Collator::class) ? new \Collator('es_ES') : null;
        usort($locations, fn (Location $a, Location $b) => $orden
            ? $orden->compare($a->etiquetaPara($user), $b->etiquetaPara($user))
            : strcasecmp($a->etiquetaPara($user), $b->etiquetaPara($user)));

        return $this->render('location/index.html.twig', [
            'locations' => $locations,
            // Casa, trabajo y viajes de cada una: icono en el mapa y si se puede borrar
            'usos' => $locationRepository->usos($user),
        ]);
    }


    #[Route('/{id}', name: 'app_location_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted(LocationVoter::VIEW, subject: 'location')]
    public function show(Location $location): Response
    {
        return $this->render('location/show.html.twig', [
            'location' => $location,
        ]);
    }


    /**
     * Editar una localización propia: el nombre siempre; la ubicación solo si
     * no se ha usado en viajes (otros usuarios ya la han visto y es parte del
     * historial). Si es la casa o el trabajo del perfil, se puede mover: el
     * perfil se actualiza solo.
     */
    #[Route('/{id}/edit', name: 'app_location_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(LocationVoter::EDIT, subject: 'location')]
    public function edit(Request $request, Location $location, EntityManagerInterface $entityManager, ViajeRepository $viajeRepository): Response
    {
        $bloqueada = $viajeRepository->usaLocalizacion($location);
        $form = $this->createForm(LocationType::class, $location, ['con_ubicacion' => !$bloqueada]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Localización guardada: ' . $location->etiquetaPara($this->getUser()) . '.');

            return $this->redirectToRoute('app_location_index', ['_fragment' => 'loc-' . $location->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('location/edit.html.twig', [
            'location' => $location,
            'form' => $form,
            'bloqueada' => $bloqueada,
        ]);
    }

    #[Route('/{id}', name: 'app_location_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(LocationVoter::DELETE, subject: 'location')]
    public function delete(Request $request, Location $location, EntityManagerInterface $entityManager): Response
    {

        if ($this->isCsrfTokenValid('delete' . $location->getId(), $request->getPayload()->getString('_token'))) {
            // Si la localización está en uso no se puede borrar para evitar errores de integridad referencial
            // @TODO Si el usuario quiere "desentenderse" de esta localización se podría mantener y desvincular del usuario
            try {
                $entityManager->remove($location);
                $entityManager->flush();
            } catch (\Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException $e) {
                $this->addFlash('error', 'No se puede eliminar la ubicación porque está en uso');
                return $this->redirect($request->getUri());            }            
        }

        return $this->redirectToRoute('app_location_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Acepta sólo rutas relativas al propio sitio ("/perfil"), no URLs absolutas
     * ni rutas "//dominio" o "/\dominio" que el navegador trataría como externas.
     */
    private static function esRutaInterna(string $url): bool
    {
        return $url !== ''
            && $url[0] === '/'
            && !str_starts_with($url, '//')
            && !str_starts_with($url, '/\\')
            && !preg_match('/[\x00-\x1F]/', $url);
    }

    /*
    #[Route('/new', name: 'app_location_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $location = new Location();
        $form = $this->createForm(Location1Type::class, $location);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($location);
            $entityManager->flush();

            return $this->redirectToRoute('app_location_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('location/new.html.twig', [
            'location' => $location,
            'form' => $form,
        ]);
    }
*/
}
