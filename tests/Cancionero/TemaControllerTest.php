<?php

namespace App\Tests\Cancionero;

use App\Entity\Tema;
use App\Entity\TemaEtiqueta;
use App\Entity\User;
use App\Enum\TemaEstado;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Cancionero: CRUD de temas, permisos, saneado del HTML y filtros del listado.
 */
final class TemaControllerTest extends DatabaseWebTestCase
{
    // ---------------------------------------------------------------- acceso

    public function testAnonimoEsRedirigidoAlLogin(): void
    {
        foreach (['/tema', '/tema/new'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/login', null, $url);
        }
    }

    public function testTemaPrivadoNoEsAccesibleParaOtros(): void
    {
        $tema = $this->crearTema($this->crearUsuario('autor@example.test'), 'Secreto');
        $this->client->loginUser($this->crearUsuario('otro@example.test'));

        foreach (['/tema/%d', '/tema/%d/edit'] as $url) {
            $this->client->request('GET', sprintf($url, $tema->getId()));
            self::assertResponseStatusCodeSame(403);
        }

        $this->client->request('POST', '/tema/' . $tema->getId(), ['_token' => 'x']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testTemaCompartidoSePuedeVerPeroNoModificar(): void
    {
        $tema = $this->crearTema($this->crearUsuario('autor@example.test', 'autora'), 'Compartido', Visibilidad::COMPARTIDO);
        $this->client->loginUser($this->crearUsuario('otro@example.test'));

        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-info', 'autora');
        self::assertSelectorNotExists('a[href$="/edit"]');

        $this->client->request('GET', '/tema/' . $tema->getId() . '/edit');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', '/tema/' . $tema->getId(), ['_token' => 'x']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testVisitanteAnonimoSoloVeTemasPublicos(): void
    {
        $autor = $this->crearUsuario('autor@example.test', 'autora');
        $publico = $this->crearTema($autor, 'Público', Visibilidad::PUBLICO, etiquetas: ['Rock']);
        $publico->setAdaptacion('<pre>G D Em C</pre>');
        $this->em->flush();
        $registrados = $this->crearTema($autor, 'Sólo registrados', Visibilidad::COMPARTIDO);
        $privado = $this->crearTema($autor, 'Privado');

        $this->client->request('GET', '/tema/' . $publico->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#tema-adaptacion', 'G D Em C');
        // Sin enlaces al listado, que exige registro
        self::assertSelectorNotExists('a[href^="/tema?"]');
        self::assertSelectorNotExists('a[href="/tema"]');

        foreach ([$registrados, $privado] as $tema) {
            $this->client->request('GET', '/tema/' . $tema->getId());
            self::assertResponseRedirects('/login');
        }

        // Un tema público tampoco se puede modificar sin ser su propietario
        $this->client->request('GET', '/tema/' . $publico->getId() . '/edit');
        self::assertResponseRedirects('/login');
        $this->client->request('POST', '/tema/' . $publico->getId(), ['_token' => 'x']);
        self::assertResponseRedirects('/login');
    }

    public function testOtrosDatosSoloLosVeElPropietario(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $tema = $this->crearTema($autor, 'Con notas', Visibilidad::PUBLICO);
        $tema->setNotas('<p>Nota muy personal</p>');
        $this->em->flush();
        $url = '/tema/' . $tema->getId();

        // Anónimo
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Nota muy personal', (string) $this->client->getResponse()->getContent());

        // Otro usuario registrado
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $this->client->request('GET', $url);
        self::assertStringNotContainsString('Nota muy personal', (string) $this->client->getResponse()->getContent());

        // Propietario
        $this->client->loginUser($autor);
        $this->client->request('GET', $url);
        self::assertSelectorTextContains('.tema-notas', 'Nota muy personal');
    }

    // ---------------------------------------------------------------- atril

    public function testAtrilMuestraSoloCabeceraYAdaptacion(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $tema = $this->crearTema($autor, 'Wonderwall', autor: 'Oasis', tonalidad: 'F#m');
        $tema->setAnio(1995)->setCejilla(2)->setTempo(87)
            ->setAdaptacion('<h4>Intro</h4><pre>Em7  G  Dsus4  A7sus4</pre><script>alert(1)</script>')
            ->setNotas('<p>Nota muy personal</p>');
        $this->em->flush();
        $this->client->loginUser($autor);

        // Enlazado desde la ficha
        $crawler = $this->client->request('GET', '/tema/' . $tema->getId());
        $url = '/tema/' . $tema->getId() . '/atril';
        self::assertCount(1, $crawler->filter('a[href="' . $url . '"]'));

        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.sidebar');

        $cabecera = $crawler->filter('#plantilla-cabecera')->html();
        self::assertStringContainsString('Wonderwall', $cabecera);
        self::assertStringContainsString('Oasis (1995)', $cabecera);
        self::assertStringContainsString('Tono: F#m · Cejilla: traste 2 · 87 bpm', $cabecera);

        $contenido = $crawler->filter('#plantilla-contenido')->html();
        self::assertStringContainsString('<pre>Em7  G  Dsus4  A7sus4</pre>', $contenido);
        self::assertStringNotContainsString('<script', $contenido);
        self::assertStringNotContainsString('Nota muy personal', (string) $this->client->getResponse()->getContent());
    }

    public function testAtrilRespetaLaVisibilidad(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $publico = $this->crearTema($autor, 'Público', Visibilidad::PUBLICO);
        $privado = $this->crearTema($autor, 'Privado');

        $this->client->request('GET', '/tema/' . $publico->getId() . '/atril');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/tema/' . $privado->getId() . '/atril');
        self::assertResponseRedirects('/login');

        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $this->client->request('GET', '/tema/' . $privado->getId() . '/atril');
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * La navegación del atril por una lista se hace en el navegador
     * (sessionStorage, tema/_atril_lista): aquí se comprueba el marcado del
     * que depende. El funcionamiento se probó en navegador (doc/CANCIONERO.md).
     */
    public function testListadoPreparaLaNavegacionDelAtril(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $b = $this->crearTema($yo, 'B');
        $a = $this->crearTema($yo, 'A');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/tema', ['orden' => 'titulo', 'direccion' => 'desc']);
        self::assertSame('Cancionero', $crawler->filter('[data-atril-lista]')->attr('data-atril-lista'));
        $filas = $crawler->filter('[data-atril-lista] [data-atril-id]')->each(fn ($tr) => [$tr->attr('id'), $tr->attr('data-atril-id'), $tr->attr('data-atril-titulo')]);
        self::assertSame([['tema-' . $b->getId(), (string) $b->getId(), 'B'], ['tema-' . $a->getId(), (string) $a->getId(), 'A']], $filas, 'en el orden en que se ven');
        self::assertStringContainsString('mmi.atril.lista', (string) $this->client->getResponse()->getContent());

        // El atril trae la barra de navegación oculta hasta que el script encuentra la lista
        $this->client->request('GET', '/tema/' . $a->getId() . '/atril');
        self::assertSelectorExists('#nav-lista[hidden] #nav-volver');
        self::assertSelectorExists('#nav-anterior');
        self::assertSelectorExists('#nav-siguiente');
    }

    // ---------------------------------------------------------------- CRUD

    public function testCrearTemaConEnlacesYEtiquetas(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $this->client->loginUser($user);

        $this->enviarFormulario('/tema/new', [
            'titulo' => 'Wish You Were Here',
            'autor' => 'Pink Floyd',
            'anio' => '1975',
            'tonalidad' => 'G',
            'cejilla' => '0',
            'dificultad' => '2',
            'estado' => TemaEstado::APRENDIENDO->value,
            'visibilidad' => Visibilidad::COMPARTIDO->value,
            'etiquetas' => 'Rock, Los del Garaje,rock ,  ',
            'enlaces' => [
                ['tipo' => 'video', 'url' => 'https://www.youtube.com/watch?v=IXdNnw99-Ic', 'descripcion' => 'Original'],
                ['tipo' => 'acordes', 'url' => 'https://www.ultimate-guitar.com/tab/123', 'descripcion' => ''],
            ],
            'adaptacion' => '<h4>Intro</h4><pre>Em7     G\nSo, so you think</pre>',
        ]);
        self::assertResponseRedirects();

        $tema = $this->buscarTema('Wish You Were Here');
        self::assertSame($user->getId(), $tema->getPropietario()->getId());
        self::assertSame(1975, $tema->getAnio());
        self::assertSame(TemaEstado::APRENDIENDO, $tema->getEstado());
        self::assertTrue($tema->esCompartido());
        self::assertCount(2, $tema->getEnlaces());
        self::assertCount(1, $tema->getVideosYoutube());
        // "Rock" y "rock" son la misma etiqueta; las vacías se descartan
        self::assertSame(['Los del Garaje', 'Rock'], $this->nombresEtiquetas($tema));
        self::assertStringContainsString('<pre>', (string) $tema->getAdaptacion());

        // La ficha incrusta el vídeo de YouTube y enlaza el resto
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('iframe[src="https://www.youtube-nocookie.com/embed/IXdNnw99-Ic"]');
        self::assertSelectorExists('a[href="https://www.ultimate-guitar.com/tab/123"]');
    }

    public function testLasEtiquetasExistentesSeReutilizan(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $this->client->loginUser($user);

        $this->enviarFormulario('/tema/new', ['titulo' => 'Uno', 'etiquetas' => 'Folk']);
        $this->enviarFormulario('/tema/new', ['titulo' => 'Dos', 'etiquetas' => 'FOLK,Bossa']);

        $etiquetas = $this->em->getRepository(TemaEtiqueta::class)->findBy(['user' => $user], ['nombre' => 'ASC']);
        // Se conserva la grafía con la que se creó ("Folk", no "FOLK")
        self::assertSame(['Bossa', 'Folk'], array_map(fn ($e) => $e->getNombre(), $etiquetas));
        self::assertSame(['Bossa', 'Folk'], $this->nombresEtiquetas($this->buscarTema('Dos')));
    }

    public function testLasEtiquetasSonDeCadaUsuario(): void
    {
        $ana = $this->crearUsuario('ana@example.test');
        $this->crearTema($ana, 'De Ana', etiquetas: ['Grupo secreto']);

        $this->client->loginUser($this->crearUsuario('luis@example.test'));
        $crawler = $this->client->request('GET', '/tema/new');
        self::assertStringNotContainsString('Grupo secreto', $crawler->filter('#tema_etiquetas')->attr('data-symfony--ux-autocomplete--autocomplete-tom-select-options-value'));

        $this->enviarFormulario('/tema/new', ['titulo' => 'De Luis', 'etiquetas' => 'Grupo secreto']);
        self::assertSame(2, $this->em->getRepository(TemaEtiqueta::class)->count([]));
    }

    public function testEditarTema(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $tema = $this->crearTema($user, 'Antes', etiquetas: ['vieja']);
        $this->client->loginUser($user);

        $this->enviarFormulario('/tema/' . $tema->getId() . '/edit', [
            'titulo' => 'Después',
            'etiquetas' => 'nueva',
            'enlaces' => [['tipo' => 'partitura', 'url' => 'https://example.com/partitura.pdf']],
        ]);
        self::assertResponseRedirects('/tema/' . $tema->getId());

        $tema = $this->buscarTema('Después');
        self::assertSame(['nueva'], $this->nombresEtiquetas($tema));
        self::assertCount(1, $tema->getEnlaces());
    }

    public function testEnlaceConEsquemaPeligrosoSeRechaza(): void
    {
        $this->client->loginUser($this->crearUsuario('autor@example.test'));

        $this->enviarFormulario('/tema/new', [
            'titulo' => 'Malicioso',
            'enlaces' => [['tipo' => 'otro', 'url' => 'javascript:alert(1)']],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->em->getRepository(Tema::class)->findOneBy(['titulo' => 'Malicioso']));
    }

    public function testBorrarTemaPropio(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $tema = $this->crearTema($user, 'Para borrar');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/tema/' . $tema->getId());
        $this->client->submit($crawler->filter('form[action="/tema/' . $tema->getId() . '"]')->form());

        self::assertResponseRedirects('/tema');
        $this->em->clear();
        self::assertNull($this->em->getRepository(Tema::class)->findOneBy(['titulo' => 'Para borrar']));
    }

    public function testElAdministradorVeEditaYBorraTemasAjenos(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $tema = $this->crearTema($autor, 'Privado ajeno', etiquetas: ['Rock']);
        $tema->setNotas('<p>Nota muy personal</p>');
        $this->em->flush();
        $this->client->loginUser($this->crearAdmin());

        self::assertSame(['Privado ajeno'], $this->titulosListado());
        self::assertSame([], $this->titulosListado(['ambito' => 'mios']));
        // Las etiquetas son privadas: tampoco el administrador ve ni usa las del autor
        self::assertSame([], $this->client->getCrawler()->filter('select[name="etiqueta"] option[value="rock"]')->each(fn ($o) => $o->text()));

        $crawler = $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertResponseIsSuccessful();
        // Los "Otros datos" siguen siendo solo del propietario
        self::assertStringNotContainsString('Nota muy personal', (string) $this->client->getResponse()->getContent());
        self::assertSelectorExists('a[href="/tema/' . $tema->getId() . '/edit"]');

        $this->client->request('GET', '/tema/' . $tema->getId() . '/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#tema_etiquetas');

        $this->client->submit($crawler->filter('form[action="/tema/' . $tema->getId() . '"]')->form());
        self::assertResponseRedirects('/tema');
        $this->em->clear();
        self::assertNull($this->em->getRepository(Tema::class)->findOneBy(['titulo' => 'Privado ajeno']));
    }

    // ---------------------------------------------------------------- HTML

    public function testAdaptacionSeSaneaSinTruncarTemasLargos(): void
    {
        $this->client->loginUser($this->crearUsuario('autor@example.test'));

        $letraLarga = str_repeat('<pre>Am       F        C        G' . "\n" . 'Una línea de letra bastante larga</pre>', 600);
        self::assertGreaterThan(20000, \strlen($letraLarga));

        $this->enviarFormulario('/tema/new', [
            'titulo' => 'Largo',
            'adaptacion' => '<p><strong>Estribillo</strong></p><script>alert(1)</script><img src=x onerror="alert(2)">' . $letraLarga . '<p>FIN</p>',
            'notas' => '<a href="javascript:alert(3)">x</a><iframe src="https://evil.example"></iframe>',
        ]);
        self::assertResponseRedirects();

        $tema = $this->buscarTema('Largo');
        $html = strtolower((string) $tema->getAdaptacion() . $tema->getNotas());
        foreach (['<script', 'onerror', 'javascript:', '<iframe'] as $peligroso) {
            self::assertStringNotContainsString($peligroso, $html);
        }
        self::assertStringContainsString('<strong>Estribillo</strong>', (string) $tema->getAdaptacion());
        self::assertStringEndsWith('<p>FIN</p>', (string) $tema->getAdaptacion());
    }

    public function testHtmlAlmacenadoSeSaneaAlMostrar(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $tema = $this->crearTema($user, 'Almacenado');
        $tema->setAdaptacion('<pre>C G</pre><script>alert(1)</script>');
        $this->em->flush();
        $this->client->loginUser($user);

        $this->client->request('GET', '/tema/' . $tema->getId());

        $html = $this->client->getCrawler()->filter('#tema-adaptacion')->html();
        self::assertStringNotContainsString('<script', $html);
        self::assertStringContainsString('<pre>C G</pre>', $html);
    }

    // ---------------------------------------------------------------- listado

    public function testListadoMuestraPropiosYCompartidosPeroNoPrivadosAjenos(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $this->crearTema($yo, 'Mío privado');
        $this->crearTema($otro, 'Ajeno compartido', Visibilidad::COMPARTIDO);
        $this->crearTema($otro, 'Ajeno público', Visibilidad::PUBLICO);
        $this->crearTema($otro, 'Ajeno privado');
        $this->client->loginUser($yo);

        self::assertSame(['Ajeno compartido', 'Ajeno público', 'Mío privado'], $this->titulosListado());
        self::assertSame(['Mío privado'], $this->titulosListado(['ambito' => 'mios']));
        self::assertSame(['Ajeno compartido', 'Ajeno público'], $this->titulosListado(['ambito' => 'compartidos']));
    }

    public function testFiltrosDelListado(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearTema($yo, 'Hotel California', autor: 'Eagles', tonalidad: 'Bm', dificultad: 4, etiquetas: ['Rock']);
        $this->crearTema($yo, 'Garota de Ipanema', autor: 'Jobim', tonalidad: 'F', dificultad: 3, etiquetas: ['Bossa'], estado: TemaEstado::DOMINADO);
        $this->crearTema($yo, 'Stairway to Heaven', autor: 'Led Zeppelin', tonalidad: 'Am', dificultad: 5, etiquetas: ['Rock', 'Clásicos']);
        $this->client->loginUser($yo);

        self::assertSame(['Hotel California', 'Stairway to Heaven'], $this->titulosListado(['etiqueta' => 'rock']));
        self::assertSame(['Garota de Ipanema'], $this->titulosListado(['q' => 'JOBIM']));
        self::assertSame(['Stairway to Heaven'], $this->titulosListado(['q' => 'heaven']));
        // Tonalidad, dificultad y estado ya no son filtros del listado: se ignoran
        self::assertSame(['Garota de Ipanema', 'Hotel California', 'Stairway to Heaven'], $this->titulosListado(['tonalidad' => 'Bm', 'dificultad' => '5', 'estado' => 'dominado']));
        $crawler = $this->client->request('GET', '/tema');
        self::assertSame(0, $crawler->filter('select[name="tonalidad"], select[name="dificultad"], select[name="estado"]')->count());
        self::assertSame(['Título', 'Autor', 'Año', 'Etiquetas', 'Enlaces', 'Modificado', ''], $crawler->filter('#temas thead th')->each(fn ($th) => trim($th->text())));
        // La etiqueta muestra todas las del tema, no sólo la filtrada
        $this->client->request('GET', '/tema', ['etiqueta' => 'clásicos']);
        self::assertSelectorTextContains('#temas tbody', 'Rock');
    }

    public function testOrdenacionDelListado(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearTema($yo, 'B', dificultad: 1, anio: 1990);
        $this->crearTema($yo, 'A', dificultad: 3, anio: 2005);
        $this->crearTema($yo, 'C', dificultad: 2, anio: 1968);
        $this->client->loginUser($yo);

        self::assertSame(['A', 'B', 'C'], $this->titulosListado());
        self::assertSame(['C', 'B', 'A'], $this->titulosListado(['orden' => 'titulo', 'direccion' => 'desc']));
        // Ya no se ordena por dificultad: vuelve al título
        self::assertSame(['A', 'B', 'C'], $this->titulosListado(['orden' => 'dificultad']));
        self::assertSame(['C', 'B', 'A'], $this->titulosListado(['orden' => 'anio']));
    }

    public function testParametrosManipuladosSeIgnoran(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearTema($yo, 'Único');
        $this->client->loginUser($yo);

        self::assertSame(['Único'], $this->titulosListado([
            'orden' => 't.id; DROP TABLE tema',
            'direccion' => 'sideways',
            'etiqueta' => 'no-existe',
            'ambito' => 'todo-el-mundo',
            'estado' => ['x'],
        ]));
        self::assertSelectorNotExists('.is-invalid');
    }

    // ---------------------------------------------------------------- utilidades

    /**
     * @param array<string, mixed> $campos
     */
    private function enviarFormulario(string $url, array $campos): void
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        $valores = $crawler->filter('form[name="tema"]')->form()->getPhpValues();

        $valores['tema'] = array_merge($valores['tema'], ['enlaces' => []], $campos);
        $this->client->request('POST', $url, $valores);
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return string[]
     */
    private function titulosListado(array $query = []): array
    {
        $crawler = $this->client->request('GET', '/tema', $query);
        self::assertResponseIsSuccessful();

        return $crawler->filter('#temas tbody td:first-child a')->each(fn ($a) => $a->text());
    }

    private function buscarTema(string $titulo): Tema
    {
        $this->em->clear();
        $tema = $this->em->getRepository(Tema::class)->findOneBy(['titulo' => $titulo]);
        self::assertNotNull($tema, "No se encontró el tema «{$titulo}»");

        return $tema;
    }

    /**
     * @return string[]
     */
    private function nombresEtiquetas(Tema $tema): array
    {
        $nombres = $tema->getEtiquetas()->map(fn (TemaEtiqueta $e) => $e->getNombre())->toArray();
        sort($nombres);

        return $nombres;
    }

    /**
     * @param string[] $etiquetas
     */
    private function crearTema(
        User $propietario,
        string $titulo,
        Visibilidad $visibilidad = Visibilidad::PRIVADO,
        ?string $autor = null,
        ?string $tonalidad = null,
        ?int $dificultad = null,
        ?int $anio = null,
        array $etiquetas = [],
        TemaEstado $estado = TemaEstado::POR_APRENDER,
    ): Tema {
        $tema = (new Tema())
            ->setTitulo($titulo)
            ->setPropietario($propietario)
            ->setVisibilidad($visibilidad)
            ->setAutor($autor)
            ->setTonalidad($tonalidad)
            ->setDificultad($dificultad)
            ->setAnio($anio)
            ->setEstado($estado);

        foreach ($etiquetas as $nombre) {
            $etiqueta = $this->em->getRepository(TemaEtiqueta::class)->findOneBy(['user' => $propietario, 'nombre' => $nombre])
                ?? new TemaEtiqueta($propietario, $nombre);
            $tema->addEtiqueta($etiqueta);
        }

        $this->em->persist($tema);
        $this->em->flush();

        return $tema;
    }
}
