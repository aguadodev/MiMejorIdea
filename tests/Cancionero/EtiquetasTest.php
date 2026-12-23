<?php

namespace App\Tests\Cancionero;

use App\Entity\Tema;
use App\Entity\TemaEnlace;
use App\Entity\TemaEtiqueta;
use App\Entity\User;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Etiquetas privadas, «Mis etiquetas» y el enlace secreto de una etiqueta
 * (doc/ETIQUETAS.md).
 */
final class EtiquetasTest extends DatabaseWebTestCase
{
    /** @param string[] $etiquetas */
    private function tema(User $propietario, string $titulo, Visibilidad $visibilidad, array $etiquetas = []): Tema
    {
        $tema = (new Tema())->setTitulo($titulo)->setPropietario($propietario)->setVisibilidad($visibilidad);
        foreach ($etiquetas as $nombre) {
            $tema->addEtiqueta($this->etiqueta($propietario, $nombre) ?? new TemaEtiqueta($propietario, $nombre));
        }
        $this->em->persist($tema);
        $this->em->flush();

        return $tema;
    }

    private function enlace(Tema $tema, string $url): void
    {
        $tema->addEnlace((new TemaEnlace())->setUrl($url));
    }

    private function etiqueta(User $user, string $nombre): ?TemaEtiqueta
    {
        return $this->em->getRepository(TemaEtiqueta::class)->findOneBy(['user' => $user, 'nombre' => $nombre]);
    }

    /** @return string[] */
    private function badges(string $url): array
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $crawler->filter('.badge.bg-info')->each(fn ($b) => $b->text());
    }

    /** Marcos: dos públicos, uno para registrados y uno privado. */
    private function etiquetaMarcos(User $yo): TemaEtiqueta
    {
        $alfonsina = $this->tema($yo, 'Alfonsina y el mar', Visibilidad::PUBLICO, ['Marcos'])->setAnio(1969);
        // Vídeos: cuenta solo el primero de YouTube de cada tema
        $this->enlace($alfonsina, 'https://example.com/acordes');
        $this->enlace($alfonsina, 'https://youtu.be/AAAAAAAAAA1');
        $this->enlace($alfonsina, 'https://www.youtube.com/watch?v=BBBBBBBBBB2');
        $this->em->flush();
        $this->tema($yo, 'Bésame mucho', Visibilidad::PUBLICO, ['Marcos', 'Boleros']);
        $this->enlace($this->tema($yo, 'Cucurrucucú', Visibilidad::COMPARTIDO, ['Marcos']), 'https://www.youtube.com/watch?v=CCCCCCCCCC3');
        $this->em->flush();
        $this->tema($yo, 'Duerme negrito', Visibilidad::PRIVADO, ['Marcos']);
        $this->tema($yo, 'Otro', Visibilidad::PUBLICO, ['Boleros']);

        return $this->etiqueta($yo, 'Marcos');
    }

    public function testLasEtiquetasSoloLasVeSuDueno(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $publico = $this->tema($yo, 'Público', Visibilidad::PUBLICO, ['Marcos', 'Boleros']);
        $compartido = $this->tema($yo, 'Compartido', Visibilidad::COMPARTIDO, ['Marcos']);

        // Sin cuenta
        self::assertSame([], $this->badges('/tema/' . $publico->getId()));
        self::assertStringNotContainsString('Marcos', (string) $this->client->getResponse()->getContent());

        // Otro usuario registrado: ni en la ficha ni en el listado ni en el filtro
        $otro = $this->crearUsuario('otro@example.test');
        $this->tema($otro, 'Suyo', Visibilidad::PRIVADO, ['Marcos']);
        $this->client->loginUser($otro);
        self::assertSame([], $this->badges('/tema/' . $compartido->getId()));
        $crawler = $this->client->request('GET', '/tema');
        self::assertSame(['Marcos'], $crawler->filter('#temas .badge.bg-info')->each(fn ($b) => $b->text()), 'solo la suya, en su tema');
        self::assertSame(['Todas', 'Marcos'], $crawler->filter('select[name="etiqueta"] option')->each(fn ($o) => $o->text()));
        // Su «Marcos» no trae mis temas
        $crawler = $this->client->request('GET', '/tema', ['etiqueta' => 'marcos']);
        self::assertSame(['Suyo'], $crawler->filter('#temas tbody td:first-child a')->each(fn ($a) => $a->text()));

        // El administrador tampoco
        $this->client->loginUser($this->crearAdmin());
        self::assertSame([], $this->badges('/tema/' . $publico->getId()));

        // Yo sí
        $this->client->loginUser($yo);
        self::assertSame(['Boleros', 'Marcos'], $this->badges('/tema/' . $publico->getId()));
    }

    public function testElAdministradorNoTocaLasEtiquetasAlEditarUnTemaAjeno(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $tema = $this->tema($yo, 'Mío', Visibilidad::PRIVADO, ['Marcos']);
        $this->client->loginUser($this->crearAdmin());

        $crawler = $this->client->request('GET', '/tema/' . $tema->getId() . '/edit');
        self::assertSelectorNotExists('#tema_etiquetas');
        $this->client->submit($crawler->filter('form[name="tema"]')->form(['tema[titulo]' => 'Mío (revisado)']));
        self::assertResponseRedirects();

        $this->em->clear();
        $tema = $this->em->getRepository(Tema::class)->find($tema->getId());
        self::assertSame('Mío (revisado)', $tema->getTitulo());
        self::assertSame(['Marcos'], $tema->getEtiquetas()->map(fn ($e) => $e->getNombre())->getValues());
    }

    public function testMisEtiquetasRenombrarFusionarYBorrar(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $marcos = $this->etiquetaMarcos($yo);
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/tema/etiquetas');
        $filas = $crawler->filter('#etiquetas tbody tr')->each(fn ($tr) => [$tr->filter('td')->eq(0)->text(), $tr->filter('td')->eq(1)->text()]);
        self::assertSame([['Boleros', '2'], ['Marcos', '4']], $filas);

        // Renombrar
        $crawler = $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
        self::assertSame(['Alfonsina y el mar', 'Bésame mucho', 'Cucurrucucú', 'Duerme negrito'], $crawler->filter('#contenidos .titulo')->each(fn ($a) => $a->text()));
        $this->client->submit($crawler->filter('#form-renombrar')->form(['nombre' => '  Para   Marcos ']));
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h2', 'Para Marcos');

        $this->client->submit($crawler->filter('#form-renombrar')->form(['nombre' => 'a, b']));
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'no puede llevar comas');

        // Fusionar: renombrar a una que ya existe («boleros» = «Boleros»)
        $crawler = $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
        $this->client->submit($crawler->filter('#form-renombrar')->form(['nombre' => 'boleros']));
        $boleros = $this->etiqueta($yo, 'Boleros');
        self::assertResponseRedirects('/tema/etiquetas/' . $boleros->getId());
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', '«Para Marcos» se ha juntado con «Boleros»');
        self::assertSame(['Alfonsina y el mar', 'Bésame mucho', 'Cucurrucucú', 'Duerme negrito', 'Otro'], $crawler->filter('#contenidos .titulo')->each(fn ($a) => $a->text()));
        self::assertNull($this->em->getRepository(TemaEtiqueta::class)->find($marcos->getId()));

        // Borrar: los temas se quedan
        $this->client->submit($crawler->filter('#borrar-etiqueta')->form());
        self::assertResponseRedirects('/tema/etiquetas');
        $this->em->clear();
        self::assertSame(0, $this->em->getRepository(TemaEtiqueta::class)->count([]));
        self::assertSame(5, $this->em->getRepository(Tema::class)->count([]));
    }

    public function testLasEtiquetasDeOtroNoSeGestionan(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $marcos = $this->etiquetaMarcos($yo);

        $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));

        foreach ([$this->crearUsuario('otro@example.test'), $this->crearAdmin()] as $usuario) {
            $this->client->loginUser($usuario);
            $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
            self::assertResponseStatusCodeSame(404);
            $this->client->request('POST', '/tema/etiquetas/' . $marcos->getId() . '/compartir', ['_token' => 'x']);
            self::assertResponseStatusCodeSame(404);
        }
        self::assertFalse($this->etiqueta($yo, 'Marcos')->isCompartida());
    }

    public function testCompartirUnaEtiquetaConEnlace(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $marcos = $this->etiquetaMarcos($yo);
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
        self::assertSelectorTextContains('#quien-ve', 'Sin cuenta: 2 de 4');
        self::assertSelectorTextContains('#quien-ve', 'Con cuenta en la aplicación: 3 de 4');
        self::assertSelectorTextContains('#quien-ve', 'Con visibilidad «Privado»: 1, que solo ves tú');
        $this->client->submit($crawler->filter('#crear-enlace')->form());
        $crawler = $this->client->followRedirect();
        $enlace = $crawler->filter('#enlace-compartido')->attr('value');
        self::assertMatchesRegularExpression('#^http://localhost/tema/etiquetas/compartida/[0-9a-f]{32}$#', $enlace);
        $ruta = parse_url($enlace, PHP_URL_PATH);

        // Yo, el dueño: todo, con aviso de lo que verán los demás
        $crawler = $this->client->request('GET', $ruta);
        self::assertSame(['Alfonsina y el mar', 'Bésame mucho', 'Cucurrucucú', 'Duerme negrito'], $crawler->filter('#contenidos .titulo')->each(fn ($a) => $a->text()));
        self::assertSelectorExists('#aviso-dueno');
        self::assertSame('https://www.youtube.com/watch_videos?video_ids=AAAAAAAAAA1,CCCCCCCCCC3', $crawler->filter('#btn-youtube')->attr('href'));
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');

        // Marcos, sin cuenta: solo los públicos, y aviso de que hay más para registrados
        $this->client->restart();
        $crawler = $this->client->request('GET', $ruta);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Marcos');
        self::assertSame(['Alfonsina y el mar', 'Bésame mucho'], $crawler->filter('#contenidos .titulo')->each(fn ($a) => $a->text()));
        // Tabla ordenable con título, autor y año
        self::assertSame(['Título', 'Autor', 'Año', 'Enlaces'], $crawler->filter('#contenidos thead th')->each(fn ($th) => trim($th->text())));
        self::assertSame(['1969', ''], $crawler->filter('#contenidos tbody .anio')->each(fn ($td) => trim($td->text())));
        self::assertStringContainsString("\$('#contenidos').DataTable(", (string) $this->client->getResponse()->getContent());
        // «Reproducir en YouTube»: solo los vídeos de lo que ve, el primero de cada tema
        $boton = $crawler->filter('#btn-youtube');
        self::assertSame('https://www.youtube.com/watch_videos?video_ids=AAAAAAAAAA1', $boton->attr('href'));
        self::assertSame('noopener noreferrer', $boton->attr('rel'), 'YouTube no recibe la dirección secreta');
        self::assertSelectorTextContains('#reproducir-youtube', '1 de 2 temas tienen vídeo');
        self::assertSame(['AAAAAAAAAA1', ''], $crawler->filter('#contenidos tbody tr')->each(fn ($tr) => $tr->attr('data-youtube-id')));
        self::assertStringNotContainsString('CCCCCCCCCC3', (string) $this->client->getResponse()->getContent());
        // Lista para la navegación del atril (tema/_atril_lista)
        self::assertSame('Marcos', $crawler->filter('[data-atril-lista]')->attr('data-atril-lista'));
        self::assertSame(['Alfonsina y el mar', 'Bésame mucho'], $crawler->filter('#contenidos [data-atril-id]')->each(fn ($tr) => $tr->attr('data-atril-titulo')));
        self::assertSelectorTextContains('#solo-registrados', 'Hay 1 tema más');
        self::assertSelectorNotExists('#aviso-dueno');
        $contenido = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('Duerme negrito', $contenido);
        self::assertStringNotContainsString('yo@example.test', $contenido);
        self::assertStringNotContainsString('Boleros', $contenido, 'ni mis otras etiquetas');
        // Y puede abrir cada tema público
        $this->client->click($crawler->filter('#contenidos .titulo')->first()->link());
        self::assertResponseIsSuccessful();

        // Otro usuario registrado: también los de «Usuarios registrados»
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $crawler = $this->client->request('GET', $ruta);
        self::assertSame(['Alfonsina y el mar', 'Bésame mucho', 'Cucurrucucú'], $crawler->filter('#contenidos .titulo')->each(fn ($a) => $a->text()));
        self::assertSelectorNotExists('#solo-registrados');

        // Renovar: el enlace anterior deja de funcionar
        $this->client->loginUser($this->em->getRepository(User::class)->find($yo->getId()));
        $crawler = $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
        $this->client->submit($crawler->filter('#compartir form')->eq(0)->form());
        $this->client->followRedirect();
        $this->client->request('GET', $ruta);
        self::assertResponseStatusCodeSame(404);

        // Dejar de compartir
        $crawler = $this->client->request('GET', '/tema/etiquetas/' . $marcos->getId());
        $nueva = parse_url($crawler->filter('#enlace-compartido')->attr('value'), PHP_URL_PATH);
        $this->client->submit($crawler->filter('#dejar-de-compartir')->form());
        $this->client->followRedirect();
        $this->client->request('GET', $nueva);
        self::assertResponseStatusCodeSame(404);

        // Tokens que no valen
        $this->client->request('GET', '/tema/etiquetas/compartida/' . str_repeat('0', 32));
        self::assertResponseStatusCodeSame(404);
    }

    public function testElListadoFiltradoOfreceCompartirLaEtiqueta(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $marcos = $this->etiquetaMarcos($yo);
        $this->client->loginUser($yo);

        $this->client->request('GET', '/tema');
        self::assertSelectorNotExists('#etiqueta-filtrada');
        self::assertSelectorExists('a[href="/tema/etiquetas"]');

        $crawler = $this->client->request('GET', '/tema', ['etiqueta' => 'marcos']);
        self::assertSelectorTextContains('#etiqueta-filtrada', 'Compartir esta lista');
        self::assertSame('/tema/etiquetas/' . $marcos->getId() . '#compartir', $crawler->filter('#etiqueta-filtrada a')->attr('href'));
    }
}
