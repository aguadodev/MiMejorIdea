<?php

namespace App\Tests\Localizaciones;

use App\Entity\Location;
use App\Entity\PerfilPersonal;
use App\Entity\User;
use App\Entity\Viaje;
use App\Tests\DatabaseWebTestCase;

/**
 * Nombre propio (privado) y edición de localizaciones. La ubicación no se
 * puede cambiar si ya se usó en viajes. Ver doc/LOCALIZACIONES.md, sección 4.
 */
final class EditarLocalizacionTest extends DatabaseWebTestCase
{
    private function viaje(User $conductor, Location $origen, Location $destino): Viaje
    {
        $viaje = (new Viaje())->setConductor($conductor)->setStartLocation($origen)->setEndLocation($destino)->setPlazas(3);
        $viaje->publicar();
        $this->em->persist($viaje);
        $this->em->flush();

        return $viaje;
    }

    private function recargar(Location $location): Location
    {
        $this->em->clear();

        return $this->em->find(Location::class, $location->getId());
    }

    public function testElDuenoLePoneNombreYLaMueve(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $loc = $this->crearLocalizacion($yo, 'Rúa Falsa 123, Marín');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/location/' . $loc->getId() . '/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#location_address');
        self::assertSelectorNotExists('#ubicacion-bloqueada');

        $this->client->submit($crawler->filter('form[name="location"]')->form([
            'location[nombre]' => '  Casa   de la abuela ',
            'location[address]' => 'Rúa Nova 7, Bueu',
            'location[latitude]' => '42.3250',
            'location[longitude]' => '-8.7850',
            'location[street]' => 'Rúa Nova',
            'location[city]' => 'Bueu',
        ]));
        self::assertResponseRedirects('/location#loc-' . $loc->getId());
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success, .alert', 'Casa de la abuela');
        self::assertSelectorTextContains('#loc-' . $loc->getId() . ' .nombre', 'Casa de la abuela');

        $loc = $this->recargar($loc);
        self::assertSame('Casa de la abuela', $loc->getNombre());
        self::assertSame('Rúa Nova 7, Bueu', $loc->getAddress());
        self::assertSame(42.325, $loc->getLatitude());

        // Nombre vacío: vuelve a «Calle, Ciudad»
        $crawler = $this->client->request('GET', '/location/' . $loc->getId() . '/edit');
        $this->client->submit($crawler->filter('form[name="location"]')->form(['location[nombre]' => '   ']));
        self::assertNull($this->recargar($loc)->getNombre());
    }

    public function testUsadaEnViajesSoloSeCambiaElNombre(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $origen = $this->crearLocalizacion($yo, 'Origen');
        $destino = $this->crearLocalizacion($yo, 'Destino');
        $this->viaje($yo, $origen, $destino);
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/location/' . $origen->getId() . '/edit');
        self::assertSelectorExists('#ubicacion-bloqueada');
        self::assertSelectorNotExists('#location_address');
        self::assertSelectorNotExists('#location_latitude');

        $this->client->submit($crawler->filter('form[name="location"]')->form(['location[nombre]' => 'Casa']));
        self::assertResponseRedirects();
        $origen = $this->recargar($origen);
        self::assertSame('Casa', $origen->getNombre());
        self::assertSame('Origen', $origen->getAddress());

        // Ni enviando las coordenadas a mano
        $crawler = $this->client->request('GET', '/location/' . $origen->getId() . '/edit');
        $token = $crawler->filter('form[name="location"] input[name="location[_token]"]')->attr('value');
        $this->client->request('POST', '/location/' . $origen->getId() . '/edit', ['location' => [
            'nombre' => 'Otra', 'latitude' => '1.5', 'longitude' => '2.5', 'address' => 'Movida', '_token' => $token,
        ]]);
        $origen = $this->recargar($origen);
        self::assertSame(42.3912345, $origen->getLatitude());
        self::assertSame('Origen', $origen->getAddress());
    }

    public function testLaCasaDelPerfilSiSePuedeMover(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $casa = $this->crearLocalizacion($yo, 'Casa vieja');
        $this->em->persist((new PerfilPersonal())->setUser($yo)->setHomeLocation($casa));
        $this->em->flush();
        $this->client->loginUser($yo);

        $this->client->request('GET', '/location/' . $casa->getId() . '/edit');
        self::assertSelectorExists('#location_address');
        self::assertSelectorNotExists('#ubicacion-bloqueada');
    }

    public function testElNombreEsPrivado(): void
    {
        $conductor = $this->crearUsuario('conductor@example.test', 'conductor');
        $origen = $this->crearLocalizacion($conductor, 'Rúa Falsa 123, Marín')->setNombre('Casa de mi madre');
        $destino = $this->crearLocalizacion($conductor, 'Destino')->setNombre('El curro');
        $viaje = $this->viaje($conductor, $origen, $destino);

        // El conductor ve sus nombres en sus pantallas y desplegables
        $this->client->loginUser($conductor);
        $this->client->request('GET', '/viaje/' . $viaje->getId());
        self::assertSelectorTextContains('body', 'Casa de mi madre');
        $crawler = $this->client->request('GET', '/viaje/new');
        self::assertContains('Casa de mi madre — Rúa Falsa 123, Marín', $crawler->filter('#viaje_startLocation option')->each(fn ($o) => $o->text()));
        $this->client->request('GET', '/location/' . $origen->getId());
        self::assertSelectorTextContains('h2', 'Casa de mi madre');

        // Un pasajero ve el viaje y la localización, pero no los nombres
        $this->client->loginUser($this->crearUsuario('pasajero@example.test', 'pasajero'));
        foreach (['/viaje/' . $viaje->getId(), '/viaje', '/location/' . $origen->getId(), '/'] as $url) {
            $this->client->request('GET', $url);
            $html = (string) $this->client->getResponse()->getContent();
            self::assertStringNotContainsString('Casa de mi madre', $html, $url);
            self::assertStringNotContainsString('El curro', $html, $url);
        }
        $this->client->request('GET', '/location/' . $origen->getId());
        self::assertSelectorTextContains('h2', 'Rúa Falsa, Marín');

        // El administrador tampoco los ve ni puede editarla
        $this->client->loginUser($this->crearAdmin());
        $this->client->request('GET', '/location/' . $origen->getId());
        self::assertStringNotContainsString('Casa de mi madre', (string) $this->client->getResponse()->getContent());
        self::assertSelectorNotExists('a[href$="/edit"]');
        $this->client->request('GET', '/location/' . $origen->getId() . '/edit');
        self::assertResponseStatusCodeSame(403);
    }

    public function testOtroUsuarioNoPuedeEditar(): void
    {
        $loc = $this->crearLocalizacion($this->crearUsuario('owner@example.test'));
        $this->client->loginUser($this->crearUsuario('intruso@example.test'));

        $this->client->request('GET', '/location/' . $loc->getId() . '/edit');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/location/' . $loc->getId() . '/edit', ['location' => ['nombre' => 'Mía']]);
        self::assertResponseStatusCodeSame(403);
        self::assertNull($this->recargar($loc)->getNombre());

        $this->client->restart();
        $this->client->request('GET', '/location/' . $loc->getId() . '/edit');
        self::assertResponseRedirects('/login');
    }

    public function testEtiquetas(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $loc = (new Location())->setAddress('Rúa Falsa 123')->setStreet('Rúa Falsa')->setCity('Marín')->setUser($yo);
        self::assertSame('Rúa Falsa, Marín', $loc->etiquetaPara($yo), 'sin nombre');
        $loc->setNombre('Casa');
        self::assertSame('Casa', $loc->etiquetaPara($yo));
        self::assertSame('Rúa Falsa, Marín', $loc->etiquetaPara($otro));
        self::assertSame('Rúa Falsa, Marín', $loc->etiquetaPara(null));
        self::assertSame('Rúa Falsa, Marín', (string) $loc, '__toString nunca lleva el nombre');
        self::assertSame('Casa — Rúa Falsa 123', Location::etiquetaOpcion($loc));
    }
}
