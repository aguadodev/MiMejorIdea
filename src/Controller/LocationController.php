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
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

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
            // Vuelta al listado (también al crear pulsando en su mapa): con la
            // nueva resaltada y su globo abierto
            if ($url === $this->generateUrl('app_location_index')) {
                $this->addFlash('success', 'Localización creada: ' . $location->etiquetaPara($this->getUser()) . '.');

                return $this->redirectToRoute('app_location_index', ['_fragment' => 'loc-' . $location->getId()]);
            }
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
            // Crear pulsando en el mapa: el globo lleva este formulario, que se
            // envía a la acción de crear y vuelve aquí
            'nueva' => $this->createForm(LocationType::class, new Location(), [
                'action' => $this->generateUrl('app_location', ['redirect_to' => $this->generateUrl('app_location_index')]),
            ]),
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

    /**
     * Mover una localización arrastrando su marcador en el mapa del listado
     * (JSON). Mismas reglas que editar: solo el dueño y solo si no se ha usado
     * en viajes. Recibe el punto y la dirección ya geocodificada en el
     * navegador (Nominatim), y los valida como el formulario.
     */
    #[Route('/{id}/mover', name: 'app_location_mover', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(LocationVoter::EDIT, subject: 'location')]
    public function mover(Request $request, Location $location, EntityManagerInterface $entityManager, ViajeRepository $viajeRepository, ValidatorInterface $validator): JsonResponse
    {
        $datos = $request->getPayload();
        if (!$this->isCsrfTokenValid('mover' . $location->getId(), $datos->getString('_token'))) {
            return $this->json(['error' => 'La página ha caducado. Recárgala e inténtalo de nuevo.'], Response::HTTP_FORBIDDEN);
        }
        if ($viajeRepository->usaLocalizacion($location)) {
            return $this->json(['error' => 'No se puede mover: ya se ha usado en viajes.'], Response::HTTP_CONFLICT);
        }

        $texto = static function (string $valor, int $max): ?string {
            $valor = trim(preg_replace('/\s+/u', ' ', $valor));

            return $valor === '' ? null : mb_substr($valor, 0, $max);
        };
        $numero = static fn (string $valor): ?float => is_numeric($valor) ? (float) $valor : null;

        $location
            ->setLatitude($numero($datos->getString('latitude')))
            ->setLongitude($numero($datos->getString('longitude')))
            ->setAddress($texto($datos->getString('address'), 255))
            ->setStreet($texto($datos->getString('street'), 255))
            ->setCity($texto($datos->getString('city'), 255))
            ->setState($texto($datos->getString('state'), 255))
            ->setPostcode($texto($datos->getString('postcode'), 20))
            ->setCountry($texto($datos->getString('country'), 255));

        $errores = $validator->validate($location);
        if (\count($errores) > 0) {
            $entityManager->refresh($location);

            return $this->json(['error' => $errores[0]->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $entityManager->flush();

        return $this->json([
            'nombre' => $location->etiquetaPara($this->getUser()),
            'direccion' => $location->getAddress(),
            'lat' => $location->getLatitude(),
            'lng' => $location->getLongitude(),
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
