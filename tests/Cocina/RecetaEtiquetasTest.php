<?php

namespace App\Tests\Cocina;

use App\Entity\RecetaEtiqueta;
use App\Enum\RecetaTipo;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Las etiquetas de recetas son privadas y se comparten con enlace, como las
 * del cancionero (mismo código: AbstractEtiquetaController). Ver doc/ETIQUETAS.md.
 */
final class RecetaEtiquetasTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    public function testEtiquetasPrivadasYEnlaceCompartido(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $publica = $this->crearReceta($yo, 'Turrón casero', Visibilidad::PUBLICO, tipo: RecetaTipo::POSTRE, preparacion: 20, coccion: 10, dificultad: 2, etiquetas: ['Navidad', 'Dulces']);
        $this->crearReceta($yo, 'Cordero', Visibilidad::COMPARTIDO, etiquetas: ['Navidad']);
        $this->crearReceta($yo, 'Receta de la abuela', Visibilidad::PRIVADO, etiquetas: ['Navidad']);

        // Nadie más ve mis etiquetas
        $crawler = $this->client->request('GET', '/receta/' . $publica->getId());
        self::assertSame([], $crawler->filter('.badge.bg-info')->each(fn ($b) => $b->text()));
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $crawler = $this->client->request('GET', '/receta');
        self::assertSame(0, $crawler->filter('#recetas .badge.bg-info')->count());
        self::assertSame(['Todas'], $crawler->filter('select[name="etiqueta"] option')->each(fn ($o) => $o->text()));

        // Yo sí, y la gestiono en «Mis etiquetas» de recetas
        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/receta/' . $publica->getId());
        self::assertSame(['Dulces', 'Navidad'], $crawler->filter('.badge.bg-info')->each(fn ($b) => $b->text()));
        $crawler = $this->client->request('GET', '/receta/etiquetas');
        self::assertSame(['Dulces', 'Navidad'], $crawler->filter('#etiquetas tbody td:first-child a')->each(fn ($a) => $a->text()));

        $navidad = $this->em->getRepository(RecetaEtiqueta::class)->findOneBy(['nombre' => 'Navidad']);
        $crawler = $this->client->request('GET', '/receta/etiquetas/' . $navidad->getId());
        self::assertSelectorTextContains('#quien-ve', 'Sin cuenta: 1 de 3 (las públicas para todos)');
        $this->client->submit($crawler->filter('#crear-enlace')->form());
        $crawler = $this->client->followRedirect();
        $ruta = parse_url($crawler->filter('#enlace-compartido')->attr('value'), PHP_URL_PATH);
        self::assertStringStartsWith('/receta/etiquetas/compartida/', $ruta);

        // Sin cuenta: solo la pública
        $this->client->restart();
        $crawler = $this->client->request('GET', $ruta);
        self::assertSame(['Turrón casero'], $crawler->filter('#contenidos .titulo')->each(fn ($a) => $a->text()));
        self::assertSelectorTextContains('#solo-registrados', 'Hay 1 receta más');
        // Tabla ordenable con tipo, tiempo y dificultad, y enlace a la vista de cocina
        self::assertSame(['Título', 'Tipo', 'Tiempo', 'Dificultad', 'Enlaces'], $crawler->filter('#contenidos thead th')->each(fn ($th) => trim($th->text())));
        self::assertSame(RecetaTipo::POSTRE->label(), trim($crawler->filter('#contenidos tbody .tipo')->text()));
        self::assertSame('30 min', trim($crawler->filter('#contenidos tbody .tiempo')->text()));
        self::assertSame('2', $crawler->filter('#contenidos tbody .dificultad')->attr('data-order'));
        self::assertSame(1, $crawler->filter('#contenidos a[href$="/cocina"]')->count());
        // Las etiquetas de cocina no abren las del cancionero
        $this->client->request('GET', str_replace('/receta/', '/tema/', $ruta));
        self::assertResponseStatusCodeSame(404);
    }
}
