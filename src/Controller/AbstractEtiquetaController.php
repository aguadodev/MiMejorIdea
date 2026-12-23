<?php

namespace App\Controller;

use App\Entity\EtiquetaInterface;
use App\Entity\User;
use App\Enum\Visibilidad;
use App\Repository\EtiquetaRepositoryInterface;
use App\Service\EtiquetaGestor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * «Mis etiquetas», común al cancionero y a las recetas (cada funcionalidad
 * tiene sus propias etiquetas y su controlador hijo, con su prefijo de ruta
 * y de nombre):
 *
 * - Listado de mis etiquetas con cuántos contenidos tiene cada una.
 * - Ficha de una etiqueta: renombrar (o fusionar), borrar y compartir.
 * - Enlace secreto: página pública con los contenidos de la etiqueta que
 *   puede ver quien la abre (los públicos si no tiene cuenta; también los
 *   de «Usuarios registrados» si la tiene). Nunca da acceso a nada más.
 *
 * Las etiquetas son privadas: solo su dueño las gestiona (ni siquiera el
 * administrador). Ver doc/ETIQUETAS.md.
 */
abstract class AbstractEtiquetaController extends AbstractController
{
    public function __construct(
        protected readonly EtiquetaGestor $gestor,
        protected readonly EntityManagerInterface $em,
    ) {
    }

    abstract protected function repositorio(): EtiquetaRepositoryInterface;

    /**
     * «tabla» (opcional): plantilla de la tabla ordenable del enlace
     * compartido; sin ella, el enlace muestra una lista con «item».
     *
     * @return array{
     *     clase: class-string, voter: string, prefijo: string, listado: string, item: string,
     *     titulo: string, icono: string, uno: string, varios: string, los: string, ninguno: string, publicos: string,
     *     tabla?: string
     * }
     */
    abstract protected function config(): array;

    #[Route('', name: 'index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        $usuario = $this->getUsuario();
        $config = $this->config();

        return $this->render('etiqueta/index.html.twig', [
            'config' => $config,
            'etiquetas' => $this->repositorio()->findDeUsuario($usuario),
            'recuento' => $this->gestor->recuento($usuario, $config['clase']),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(int $id): Response
    {
        $etiqueta = $this->etiquetaPropia($id);
        $config = $this->config();
        $contenidos = $this->gestor->contenidos($etiqueta, $config['clase']);

        return $this->render('etiqueta/show.html.twig', [
            'config' => $config,
            'etiqueta' => $etiqueta,
            'contenidos' => $contenidos,
            'visibles' => self::visiblesPorTipo($contenidos),
        ]);
    }

    /** Cambiar el nombre; si ya hay otra etiqueta con ese nombre, se juntan. */
    #[Route('/{id}/renombrar', name: 'renombrar', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function renombrar(int $id, Request $request): Response
    {
        $etiqueta = $this->etiquetaPropia($id);
        $config = $this->config();
        if (!$this->isCsrfTokenValid('etiqueta' . $etiqueta->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute($config['prefijo'] . 'show', ['id' => $etiqueta->getId()], Response::HTTP_SEE_OTHER);
        }

        $anterior = (string) $etiqueta->getNombre();
        try {
            $resultado = $this->gestor->renombrar($etiqueta, $request->getPayload()->getString('nombre'), $config['clase'], $this->repositorio());
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute($config['prefijo'] . 'show', ['id' => $etiqueta->getId()], Response::HTTP_SEE_OTHER);
        }

        if ($resultado === $etiqueta) {
            $this->addFlash('success', sprintf('Etiqueta renombrada: «%s» ahora es «%s».', $anterior, $resultado->getNombre()));
        } else {
            $this->addFlash('success', sprintf('«%s» se ha juntado con «%s», que ya tenías.%s', $anterior, $resultado->getNombre(),
                $etiqueta->isCompartida() ? ' El enlace que tenía «' . $anterior . '» ya no funciona.' : ''));
        }

        return $this->redirectToRoute($config['prefijo'] . 'show', ['id' => $resultado->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Quitarla de todos sus contenidos (que no cambian) y borrarla. */
    #[Route('/{id}/borrar', name: 'borrar', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function borrar(int $id, Request $request): Response
    {
        $etiqueta = $this->etiquetaPropia($id);
        $config = $this->config();
        if ($this->isCsrfTokenValid('etiqueta' . $etiqueta->getId(), $request->getPayload()->getString('_token'))) {
            $this->gestor->borrar($etiqueta, $config['clase']);
            $this->addFlash('success', sprintf('Etiqueta borrada: %s. %s %s que la tenían no cambian.', $etiqueta->getNombre(), ucfirst($config['los']), $config['varios']));
        }

        return $this->redirectToRoute($config['prefijo'] . 'index', [], Response::HTTP_SEE_OTHER);
    }

    /** Crear (o renovar) el enlace secreto, o anularlo. */
    #[Route('/{id}/compartir', name: 'compartir', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function compartir(int $id, Request $request): Response
    {
        $etiqueta = $this->etiquetaPropia($id);
        $config = $this->config();
        if ($this->isCsrfTokenValid('etiqueta' . $etiqueta->getId(), $request->getPayload()->getString('_token'))) {
            if ($request->getPayload()->getString('accion') === 'dejar') {
                $etiqueta->dejarDeCompartir();
                $this->addFlash('success', 'El enlace ya no funciona: la etiqueta vuelve a ser solo tuya.');
            } else {
                $renovar = $etiqueta->isCompartida();
                $etiqueta->compartir();
                $this->addFlash('success', $renovar
                    ? 'Enlace nuevo creado; el anterior ya no funciona.'
                    : sprintf('Enlace creado: quien lo tenga verá %s %s de esta etiqueta que ya pueda ver.', $config['los'], $config['varios']));
            }
            $this->em->flush();
        }

        return $this->redirectToRoute($config['prefijo'] . 'show', ['id' => $etiqueta->getId(), '_fragment' => 'compartir'], Response::HTTP_SEE_OTHER);
    }

    /**
     * Página del enlace secreto. Cada visitante ve solo lo que ya podía ver;
     * el dueño lo ve todo, con la visibilidad de cada uno.
     */
    #[Route('/compartida/{token}', name: 'compartida', requirements: ['token' => '[0-9a-f]{32}'], methods: ['GET'])]
    public function compartida(string $token): Response
    {
        $etiqueta = $this->repositorio()->findCompartida($token);
        if ($etiqueta === null) {
            throw $this->createNotFoundException('Esta etiqueta ya no está compartida.');
        }
        $config = $this->config();
        $contenidos = $this->gestor->contenidos($etiqueta, $config['clase']);

        $usuario = $this->getUser();
        $esDueno = $usuario instanceof User && $etiqueta->getUser()?->getId() === $usuario->getId();
        $visibles = array_values(array_filter($contenidos, fn (object $c) => $this->isGranted($config['voter'], $c)));
        // A quien no tiene cuenta se le dice si hay más para usuarios registrados (nunca los privados)
        $soloRegistrados = $usuario === null
            ? \count(array_filter($contenidos, fn (object $c) => $c->getVisibilidad() === Visibilidad::COMPARTIDO))
            : 0;

        $response = $this->render('etiqueta/compartida.html.twig', [
            'config' => $config,
            'etiqueta' => $etiqueta,
            'contenidos' => $visibles,
            'esDueno' => $esDueno,
            'porTipo' => $esDueno ? self::visiblesPorTipo($contenidos) : null,
            'soloRegistrados' => $soloRegistrados,
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    /**
     * Cuántos verá cada tipo de visitante.
     *
     * @param list<object> $contenidos
     *
     * @return array{total: int, sinCuenta: int, registrados: int, privados: int}
     */
    private static function visiblesPorTipo(array $contenidos): array
    {
        $cuenta = fn (Visibilidad ...$v) => \count(array_filter($contenidos, fn (object $c) => \in_array($c->getVisibilidad(), $v, true)));

        return [
            'total' => \count($contenidos),
            'sinCuenta' => $cuenta(Visibilidad::PUBLICO),
            'registrados' => $cuenta(Visibilidad::PUBLICO, Visibilidad::COMPARTIDO),
            'privados' => $cuenta(Visibilidad::PRIVADO),
        ];
    }

    /** Etiqueta del usuario; si no existe o es de otro, 404 (no se revela que existe). */
    private function etiquetaPropia(int $id): EtiquetaInterface
    {
        $etiqueta = $this->repositorio()->find($id);
        if (!$etiqueta instanceof EtiquetaInterface || $etiqueta->getUser()?->getId() !== $this->getUsuario()->getId()) {
            throw $this->createNotFoundException();
        }

        return $etiqueta;
    }

    protected function getUsuario(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }
}
