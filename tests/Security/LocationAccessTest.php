<?php

namespace App\Tests\Security;

use App\Entity\Location;
use App\Entity\Viaje;
use App\Tests\DatabaseWebTestCase;

/**
 * Las localizaciones contienen domicilios y coordenadas: sólo el propietario
 * puede verlas, salvo que sean origen/destino de un viaje publicado.
 */
final class LocationAccessTest extends DatabaseWebTestCase
{
    public function testAnonimoNoPuedeVerLocalizacion(): void
    {
        $owner = $this->crearUsuario('owner@example.test');
        $location = $this->crearLocalizacion($owner);

        $this->client->request('GET', '/location/' . $location->getId());

        self::assertResponseRedirects('/login');
    }

    public function testAnonimoNoPuedeVerListadoNiMapa(): void
    {
        $this->client->request('GET', '/location');
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/location/map');
        self::assertResponseRedirects('/login');
    }

    public function testOtroUsuarioNoPuedeVerLocalizacionPrivada(): void
    {
        $owner = $this->crearUsuario('owner@example.test');
        $intruso = $this->crearUsuario('intruso@example.test');
        $location = $this->crearLocalizacion($owner, 'Domicilio privado 1');

        $this->client->loginUser($intruso);
        $this->client->request('GET', '/location/' . $location->getId());

        self::assertResponseStatusCodeSame(403);
        self::assertStringNotContainsString('Domicilio privado 1', (string) $this->client->getResponse()->getContent());
    }

    public function testLocalizacionSinPropietarioNoEsPublica(): void
    {
        $usuario = $this->crearUsuario('user@example.test');
        $location = $this->crearLocalizacion(null);

        $this->client->loginUser($usuario);
        $this->client->request('GET', '/location/' . $location->getId());

        self::assertResponseStatusCodeSame(403);
    }

    public function testPropietarioVeTodosLosDatos(): void
    {
        $owner = $this->crearUsuario('owner@example.test');
        $location = $this->crearLocalizacion($owner, 'Domicilio privado 1');

        $this->client->loginUser($owner);
        $this->client->request('GET', '/location/' . $location->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Domicilio privado 1');
        self::assertSelectorTextContains('table', 'Latitud');
        self::assertSelectorExists('form[action="/location/' . $location->getId() . '"]');
    }

    public function testLocalizacionDeViajeVisibleSinDatosPrivados(): void
    {
        $conductor = $this->crearUsuario('conductor@example.test', 'conductor');
        $pasajero = $this->crearUsuario('pasajero@example.test', 'pasajero');
        $origen = $this->crearLocalizacion($conductor, 'Domicilio del conductor');
        $destino = $this->crearLocalizacion($conductor, 'Trabajo del conductor');
        $this->crearViaje($conductor, $origen, $destino);

        $this->client->loginUser($pasajero);
        $this->client->request('GET', '/location/' . $origen->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Marín');
        self::assertSelectorTextNotContains('table', 'Domicilio del conductor');
        self::assertSelectorTextNotContains('table', 'Latitud');
        // Un pasajero no puede borrar la localización
        self::assertSelectorNotExists('form[action="/location/' . $origen->getId() . '"]');

        $this->client->request('GET', sprintf('/location/ruta/%d/%d', $origen->getId(), $destino->getId()));
        self::assertResponseIsSuccessful();
    }

    public function testRutaConLocalizacionesAjenasDenegada(): void
    {
        $owner = $this->crearUsuario('owner@example.test');
        $intruso = $this->crearUsuario('intruso@example.test');
        $casa = $this->crearLocalizacion($owner, 'Casa');
        $trabajo = $this->crearLocalizacion($owner, 'Trabajo');

        $this->client->loginUser($intruso);
        $this->client->request('GET', sprintf('/location/ruta/%d/%d', $casa->getId(), $trabajo->getId()));

        self::assertResponseStatusCodeSame(403);
    }

    public function testOtroUsuarioNoPuedeBorrarLocalizacion(): void
    {
        $owner = $this->crearUsuario('owner@example.test');
        $intruso = $this->crearUsuario('intruso@example.test');
        $location = $this->crearLocalizacion($owner);
        $id = $location->getId();

        $this->client->loginUser($intruso);
        $this->client->request('POST', '/location/' . $id, ['_token' => 'cualquiera']);

        self::assertResponseStatusCodeSame(403);
        $this->em->clear();
        self::assertNotNull($this->em->find(Location::class, $id));
    }

    public function testNadiePuedeBorrarLocalizacionSinPropietario(): void
    {
        $usuario = $this->crearUsuario('user@example.test');
        $location = $this->crearLocalizacion(null);

        $this->client->loginUser($usuario);
        $this->client->request('POST', '/location/' . $location->getId(), ['_token' => 'cualquiera']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testListadoSoloMuestraLocalizacionesPropias(): void
    {
        $owner = $this->crearUsuario('owner@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $this->crearLocalizacion($owner, 'Mi casa');
        $this->crearLocalizacion($otro, 'Casa de otro');

        $this->client->loginUser($owner);
        $this->client->request('GET', '/location');

        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Mi casa', $html);
        self::assertStringNotContainsString('Casa de otro', $html);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function redirecciones(): iterable
    {
        yield 'ruta interna' => ['/perfilpersonal/edit', true];
        yield 'url absoluta externa' => ['https://evil.example/phish', false];
        yield 'protocolo relativo' => ['//evil.example', false];
        yield 'barra invertida' => ['/\\evil.example', false];
        yield 'javascript' => ['javascript:alert(1)', false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('redirecciones')]
    public function testRedirectToTrasCrearSoloAdmiteRutasInternas(string $redirectTo, bool $seRespeta): void
    {
        $usuario = $this->crearUsuario('user@example.test');
        $this->client->loginUser($usuario);

        $crawler = $this->client->request('GET', '/location/map?redirect_to=' . rawurlencode($redirectTo));
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('form[name="location"]')->form();
        $form['location[address]'] = 'Nueva dirección';
        $form['location[latitude]'] = '42.39';
        $form['location[longitude]'] = '-8.70';
        $this->client->submit($form);

        $location = $this->em->getRepository(Location::class)->findOneBy(['address' => 'Nueva dirección']);
        self::assertNotNull($location);
        self::assertSame($usuario->getId(), $location->getUser()?->getId());

        $esperado = $seRespeta ? $redirectTo : '/location/' . $location->getId();
        self::assertResponseRedirects($esperado);
    }

    private function crearViaje($conductor, Location $origen, Location $destino): Viaje
    {
        $viaje = new Viaje();
        $viaje->setConductor($conductor);
        $viaje->setStartLocation($origen);
        $viaje->setEndLocation($destino);
        $viaje->setPlazas(3);
        $viaje->publicar();

        $this->em->persist($viaje);
        $this->em->flush();

        return $viaje;
    }
}
