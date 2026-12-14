<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Entity\Receta;
use App\Entity\RecetaEtiqueta;
use App\Entity\User;
use App\Enum\RecetaTipo;
use App\Enum\Unidad;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Cocina, fase 1 (doc/COCINA.md): CRUD de recetas con cantidades,
 * permisos, filtros del listado y vista de cocina.
 */
final class RecetaControllerTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    // ---------------------------------------------------------------- acceso

    public function testVisitanteAnonimoSoloVeRecetasPublicas(): void
    {
        $autor = $this->crearUsuario('autor@example.test', 'chef');
        $publica = $this->crearReceta($autor, 'Pública', Visibilidad::PUBLICO);
        $registrados = $this->crearReceta($autor, 'Sólo registrados', Visibilidad::COMPARTIDO);
        $privada = $this->crearReceta($autor, 'Privada');

        self::assertSame(['Pública'], $this->titulosListado());
        self::assertSelectorNotExists('select[name="ambito"]');

        foreach (['', '/cocina', '/json'] as $sufijo) {
            $this->client->request('GET', '/receta/' . $publica->getId() . $sufijo);
            self::assertResponseIsSuccessful($sufijo);
        }
        foreach ([$registrados, $privada] as $receta) {
            $this->client->request('GET', '/receta/' . $receta->getId());
            self::assertResponseRedirects('/login');
        }

        $this->client->request('GET', '/receta/new');
        self::assertResponseRedirects('/login');
        $this->client->request('GET', '/receta/' . $publica->getId() . '/edit');
        self::assertResponseRedirects('/login');
    }

    public function testRecetaPrivadaNoEsAccesibleParaOtros(): void
    {
        $receta = $this->crearReceta($this->crearUsuario('autor@example.test'), 'Secreta');
        $this->client->loginUser($this->crearUsuario('otro@example.test'));

        foreach (['', '/edit', '/cocina', '/json'] as $sufijo) {
            $this->client->request('GET', '/receta/' . $receta->getId() . $sufijo);
            self::assertResponseStatusCodeSame(403, $sufijo);
        }
        $this->client->request('POST', '/receta/' . $receta->getId(), ['_token' => 'x']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testRecetaCompartidaSePuedeVerPeroNoModificarYSusNotasSonPrivadas(): void
    {
        $autor = $this->crearUsuario('autor@example.test', 'chef');
        $receta = $this->crearReceta($autor, 'Compartida', Visibilidad::COMPARTIDO);
        $receta->setNotas('<p>Nota muy personal</p>');
        $this->em->flush();
        $url = '/receta/' . $receta->getId();

        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-info', 'chef');
        self::assertSelectorNotExists('a[href$="/edit"]');
        self::assertStringNotContainsString('Nota muy personal', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', $url . '/json');
        self::assertStringNotContainsString('Nota muy personal', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', $url . '/edit');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($autor);
        $this->client->request('GET', $url);
        self::assertSelectorTextContains('.receta-notas', 'Nota muy personal');
    }

    public function testRutaAntiguaMisRecetasRedirigeAlFiltro(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/receta/user');
        self::assertResponseRedirects('/receta?ambito=mias');
    }

    // ---------------------------------------------------------------- CRUD

    public function testCrearRecetaConIngredientesCantidadesEtiquetasYEnlaces(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $this->crearIngrediente('Tomate');
        $this->client->loginUser($user);

        $this->enviarFormulario('/receta/new', [
            'titulo' => 'Crema de puerros',
            'tipo' => RecetaTipo::ENTRANTE->value,
            'raciones' => '4',
            'tiempoPreparacion' => '15',
            'tiempoCoccion' => '30',
            'dificultad' => '2',
            'visibilidad' => Visibilidad::COMPARTIDO->value,
            'etiquetas' => 'Vegetariana, invierno',
            'lineas' => [
                ['cantidad' => '0,5', 'unidad' => 'kg', 'ingrediente' => '  puerro ', 'nota' => 'en rodajas'],
                ['cantidad' => '', 'unidad' => '', 'ingrediente' => '', 'nota' => ''],      // fila vacía: se ignora
                ['cantidad' => '2', 'unidad' => 'ud', 'ingrediente' => 'tomate', 'nota' => ''],  // existente, otra grafía
                ['cantidad' => '', 'unidad' => '', 'ingrediente' => 'Puerro', 'nota' => 'para decorar'], // el mismo nuevo
            ],
            'enlaces' => [
                ['tipo' => 'receta', 'url' => 'https://example.com/crema-de-puerros', 'descripcion' => ''],
                ['tipo' => 'video', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'descripcion' => 'Paso a paso'],
            ],
            'elaboracion' => '<ol><li>Pochar el puerro.</li><li>Triturar.</li></ol>',
        ]);
        self::assertResponseRedirects();

        $receta = $this->buscarReceta('Crema de puerros');
        self::assertSame(RecetaTipo::ENTRANTE, $receta->getTipo());
        self::assertSame(45, $receta->getTiempoTotal());
        self::assertSame(Visibilidad::COMPARTIDO, $receta->getVisibilidad());

        $lineas = $receta->getLineas()->toArray();
        self::assertCount(3, $lineas);
        self::assertSame(['puerro', 'Tomate', 'puerro'], array_map(fn ($l) => $l->getIngrediente()->getNombre(), $lineas));
        self::assertSame([0, 1, 2], array_map(fn ($l) => $l->getPosicion(), $lineas));
        self::assertSame(0.5, $lineas[0]->getCantidadNumero());
        self::assertSame(Unidad::KILO, $lineas[0]->getUnidad());
        self::assertSame('en rodajas', $lineas[0]->getNota());
        self::assertNull($lineas[2]->getCantidad());
        // "puerro" se creó una sola vez y "tomate" reutilizó el existente
        self::assertSame(2, $this->em->getRepository(Ingrediente::class)->count([]));

        self::assertSame(['invierno', 'Vegetariana'], $this->nombresEtiquetas($receta));
        self::assertCount(1, $receta->getVideosYoutube());

        // Ficha: cantidades escalables, vídeo y enlace
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-raciones-base="4"]');
        self::assertSelectorExists('[data-cantidad="0.5"]');
        self::assertSelectorTextContains('#receta-ingredientes', '0,5 kg puerro, en rodajas');
        self::assertSelectorExists('iframe[src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"]');
        self::assertSelectorExists('a[href="https://example.com/crema-de-puerros"]');
    }

    public function testRecetaNoValidaNoCreaIngredientes(): void
    {
        $this->client->loginUser($this->crearUsuario('autor@example.test'));

        $this->enviarFormulario('/receta/new', [
            'titulo' => '',
            'lineas' => [['cantidad' => '1', 'unidad' => 'ud', 'ingrediente' => 'Ingrediente fantasma', 'nota' => '']],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->em->getRepository(Ingrediente::class)->count([]));
        self::assertSame(0, $this->em->getRepository(Receta::class)->count([]));
    }

    public function testCantidadNoNumericaSeRechaza(): void
    {
        $this->client->loginUser($this->crearUsuario('autor@example.test'));

        $this->enviarFormulario('/receta/new', [
            'titulo' => 'Mal',
            'lineas' => [['cantidad' => 'un poco', 'unidad' => '', 'ingrediente' => 'Sal', 'nota' => '']],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#receta-lineas', 'Escribe un número');
    }

    public function testEditarReceta(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $receta = $this->crearReceta($user, 'Antes', ingredientes: ['Arroz' => '200', 'Sal' => null]);
        $this->client->loginUser($user);

        // El formulario muestra las cantidades sin ceros decimales sobrantes
        $crawler = $this->client->request('GET', '/receta/' . $receta->getId() . '/edit');
        self::assertResponseIsSuccessful();
        self::assertSame('200', $crawler->filter('#receta_lineas_0_cantidad')->attr('value'));
        self::assertSame('Arroz', $crawler->filter('#receta_lineas_0_ingrediente')->attr('value'));
        self::assertSame('', (string) $crawler->filter('#receta_lineas_1_cantidad')->attr('value'));

        // Se quita la sal, se cambia la cantidad de arroz y se añade agua
        $this->enviarFormulario('/receta/' . $receta->getId() . '/edit', [
            'titulo' => 'Después',
            'lineas' => [
                ['cantidad' => '300', 'unidad' => 'g', 'ingrediente' => 'Arroz', 'nota' => ''],
                ['cantidad' => '600', 'unidad' => 'ml', 'ingrediente' => 'Agua', 'nota' => ''],
            ],
        ]);
        self::assertResponseRedirects('/receta/' . $receta->getId());

        $receta = $this->buscarReceta('Después');
        self::assertSame(
            ['Arroz 300 g', 'Agua 600 ml'],
            array_map(fn ($l) => $l->getIngrediente()->getNombre() . ' ' . $l->getCantidadNumero() . ' ' . $l->getUnidad()?->value, $receta->getLineas()->toArray())
        );
        // La sal sigue en el catálogo aunque ya no se use
        self::assertNotNull($this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => 'Sal']));
    }

    public function testBorrarRecetaPropia(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $receta = $this->crearReceta($user, 'Para borrar', ingredientes: ['Harina' => '100']);
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/receta/' . $receta->getId());
        $this->client->submit($crawler->filter('form[action="/receta/' . $receta->getId() . '"]')->form());

        self::assertResponseRedirects('/receta');
        $this->em->clear();
        self::assertSame(0, $this->em->getRepository(Receta::class)->count([]));
        self::assertSame(1, $this->em->getRepository(Ingrediente::class)->count([]));
    }

    public function testElAdministradorVeEditaYBorraRecetasAjenas(): void
    {
        $autor = $this->crearUsuario('autor@example.test', 'chef');
        $privada = $this->crearReceta($autor, 'Privada ajena');
        $privada->setNotas('<p>Mi truco</p>');
        $this->em->flush();
        $admin = $this->crearAdmin();
        $this->client->loginUser($admin);

        self::assertSame(['Privada ajena'], $this->titulosListado());
        self::assertSame(['Privada ajena'], $this->titulosListado(['ambito' => 'otras']));
        self::assertSame([], $this->titulosListado(['ambito' => 'mias']));

        // La ficha se ve, pero las notas privadas siguen siendo solo del autor
        $this->client->request('GET', '/receta/' . $privada->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.receta-notas');
        self::assertSelectorExists('a[href="/receta/' . $privada->getId() . '/edit"]');

        // Edita sin cambiar el autor ni sus etiquetas
        $this->enviarFormulario('/receta/' . $privada->getId() . '/edit', ['titulo' => 'Corregida por admin']);
        self::assertResponseRedirects('/receta/' . $privada->getId());
        $receta = $this->buscarReceta('Corregida por admin');
        self::assertSame($autor->getId(), $receta->getUser()->getId());

        $crawler = $this->client->request('GET', '/receta/' . $receta->getId() . '/edit');
        $this->client->submit($crawler->filter('form[action$="/receta/' . $receta->getId() . '"]')->form());
        self::assertResponseRedirects('/receta');
        $this->em->clear();
        self::assertNull($this->em->find(Receta::class, $receta->getId()));
    }

    // ---------------------------------------------------------------- listado

    public function testListadoMuestraPropiasYCompartidasPeroNoPrivadasAjenas(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $this->crearReceta($yo, 'Mía privada');
        $this->crearReceta($otro, 'Ajena compartida', Visibilidad::COMPARTIDO);
        $this->crearReceta($otro, 'Ajena pública', Visibilidad::PUBLICO);
        $this->crearReceta($otro, 'Ajena privada');
        $this->client->loginUser($yo);

        self::assertSame(['Ajena compartida', 'Ajena pública', 'Mía privada'], $this->titulosListado());
        self::assertSame(['Mía privada'], $this->titulosListado(['ambito' => 'mias']));
        self::assertSame(['Ajena compartida', 'Ajena pública'], $this->titulosListado(['ambito' => 'otras']));
    }

    public function testFiltrosDelListado(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearReceta($yo, 'Tortilla', tipo: RecetaTipo::PRINCIPAL, preparacion: 10, coccion: 15, dificultad: 2, ingredientes: ['Huevos' => '6', 'Patatas' => '500'], etiquetas: ['Clásica']);
        $this->crearReceta($yo, 'Ensalada', tipo: RecetaTipo::ENTRANTE, preparacion: 10, dificultad: 1, ingredientes: ['Tomate' => '2', 'Huevos' => '2'], elaboracion: '<p>Aliñar con aceite</p>');
        $this->crearReceta($yo, 'Cocido', tipo: RecetaTipo::PRINCIPAL, preparacion: 30, coccion: 180, dificultad: 3, ingredientes: ['Garbanzos' => '400'], etiquetas: ['clásica', 'Invierno']);
        $this->client->loginUser($yo);

        $huevos = $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => 'Huevos']);
        $patatas = $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => 'Patatas']);
        $tomate = $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => 'Tomate']);
        self::assertSame(['Ensalada', 'Tortilla'], $this->titulosListado(['con' => [$huevos->getId()]]));
        // «Que lleve» todos los elegidos, no alguno
        self::assertSame(['Tortilla'], $this->titulosListado(['con' => [$huevos->getId(), $patatas->getId()]]));
        self::assertSame([], $this->titulosListado(['con' => [$patatas->getId(), $tomate->getId()]]));
        // «Sin» ninguno de los elegidos
        self::assertSame(['Cocido', 'Ensalada'], $this->titulosListado(['sin' => [$patatas->getId()]]));
        self::assertSame(['Cocido'], $this->titulosListado(['sin' => [$patatas->getId(), $tomate->getId()]]));
        self::assertSame(['Ensalada'], $this->titulosListado(['con' => [$huevos->getId()], 'sin' => [$patatas->getId()]]));

        // Los enlaces antiguos ?ingrediente=N siguen funcionando
        $this->client->request('GET', '/receta', ['ingrediente' => (string) $huevos->getId(), 'tipo' => 'principal']);
        self::assertResponseStatusCodeSame(301);
        $crawler = $this->client->followRedirect();
        self::assertSame(['Tortilla'], $crawler->filter('#recetas tbody td:first-child a')->each(fn ($a) => $a->text()));
        self::assertSame(['Cocido', 'Tortilla'], $this->titulosListado(['tipo' => 'principal']));
        self::assertSame(['Ensalada', 'Tortilla'], $this->titulosListado(['tiempoMax' => '30']));
        self::assertSame(['Cocido'], $this->titulosListado(['dificultad' => '3']));
        self::assertSame(['Ensalada'], $this->titulosListado(['q' => 'ACEITE']));
        self::assertSame(['Cocido', 'Tortilla'], $this->titulosListado(['etiqueta' => 'clásica']));
    }

    public function testOrdenacionPorTiempoDejaLasRecetasSinTiempoAlFinal(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearReceta($yo, 'Sin tiempo');
        $this->crearReceta($yo, 'Larga', preparacion: 60);
        $this->crearReceta($yo, 'Corta', preparacion: 5, coccion: 5);
        $this->client->loginUser($yo);

        self::assertSame(['Corta', 'Larga', 'Sin tiempo'], $this->titulosListado(['orden' => 'tiempo']));
        self::assertSame(['Larga', 'Corta', 'Sin tiempo'], $this->titulosListado(['orden' => 'tiempo', 'direccion' => 'desc']));
        self::assertSame(['Sin tiempo', 'Larga', 'Corta'], $this->titulosListado(['orden' => 'titulo', 'direccion' => 'desc']));
    }

    public function testParametrosManipuladosSeIgnoran(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearReceta($yo, 'Única');
        $this->client->loginUser($yo);

        self::assertSame(['Única'], $this->titulosListado([
            'orden' => 'r.id; DROP TABLE receta',
            'con' => ['999', 'x'],
            'sin' => 'no-es-lista',
            'ingrediente' => 'abc',
            'tipo' => 'veneno',
            'tiempoMax' => ['x'],
        ]));
        self::assertSelectorNotExists('.is-invalid');
    }

    // ---------------------------------------------------------------- cocina y JSON

    public function testVistaDeCocinaYJson(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $receta = $this->crearReceta($user, 'Bizcocho', raciones: 8, ingredientes: ['Harina' => '250', 'Huevos' => '3']);
        $receta->setElaboracion('<ol><li>Batir los huevos.</li></ol>')->setNotas('<p>Secreto</p>');
        $this->em->flush();
        $this->client->loginUser($user);

        $this->client->request('GET', '/receta/' . $receta->getId() . '/cocina');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.sidebar');
        self::assertSelectorTextContains('h1', 'Bizcocho');
        self::assertSelectorExists('[data-raciones-base="8"]');
        self::assertSelectorTextContains('#elaboracion', 'Batir los huevos.');
        self::assertStringNotContainsString('Secreto', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/receta/' . $receta->getId() . '/json');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(8, $data['raciones']);
        self::assertSame(['nombre' => 'Harina', 'cantidad' => 250, 'unidad' => 'g', 'nota' => null, 'opcional' => false, 'alternativa' => false], $data['ingredientes'][0]);
        self::assertArrayNotHasKey('notas', $data);
    }

    // ---------------------------------------------------------------- utilidades

    /**
     * @param array<string, mixed> $campos
     */
    private function enviarFormulario(string $url, array $campos): void
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        $valores = $crawler->filter('form[name="receta"]')->form()->getPhpValues();

        $valores['receta'] = array_merge($valores['receta'], ['lineas' => [], 'enlaces' => []], $campos);
        $this->client->request('POST', $url, $valores);
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return string[]
     */
    private function titulosListado(array $query = []): array
    {
        $crawler = $this->client->request('GET', '/receta', $query);
        self::assertResponseIsSuccessful();

        return $crawler->filter('#recetas tbody td:first-child a')->each(fn ($a) => $a->text());
    }

    private function buscarReceta(string $titulo): Receta
    {
        $this->em->clear();
        $receta = $this->em->getRepository(Receta::class)->findOneBy(['titulo' => $titulo]);
        self::assertNotNull($receta, "No se encontró la receta «{$titulo}»");

        return $receta;
    }

    /**
     * @return string[]
     */
    private function nombresEtiquetas(Receta $receta): array
    {
        $nombres = $receta->getEtiquetas()->map(fn (RecetaEtiqueta $e) => $e->getNombre())->toArray();
        sort($nombres, \SORT_STRING | \SORT_FLAG_CASE);

        return $nombres;
    }
}
