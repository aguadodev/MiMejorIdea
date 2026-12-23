<?php

namespace App\Tests\Localizaciones;

use App\Entity\Location;
use App\Entity\User;
use App\Entity\Viaje;
use App\Tests\DatabaseWebTestCase;

/**
 * Mover una localización arrastrando su marcador en el mapa del listado
 * (app_location_mover, JSON). Ver doc/LOCALIZACIONES.md, sección 6.
 */
final class MoverLocalizacionTest extends DatabaseWebTestCase
{
    /** @return array<int, array<string, mixed>> datos del mapa del listado, por id */
    private function puntosDelMapa(): array
    {
        $this->client->request('GET', '/location');
        self::assertResponseIsSuccessful();
        preg_match('/const puntos = (\[.*?\]);/s', (string) $this->client->getResponse()->getContent(), $m);

        return array_column(json_decode($m[1], true), null, 'id');
    }

    /** @param array<string, string> $datos */
    private function mover(Location $location, array $datos): array
    {
        $this->client->request('POST', '/location/' . $location->getId() . '/mover', $datos + [
            'latitude' => '42.3250', 'longitude' => '-8.7850',
            'address' => 'Rúa Nova 7, Bueu', 'street' => 'Rúa Nova', 'city' => 'Bueu',
            'state' => 'Pontevedra', 'postcode' => '36930', 'country' => 'España',
        ], [], ['HTTP_ACCEPT' => 'application/json']);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    private function recargar(Location $location): Location
    {
        $this->em->clear();

        return $this->em->find(Location::class, $location->getId());
    }

    private function viaje(User $conductor, Location $origen, Location $destino): void
    {
        $this->em->persist((new Viaje())->setConductor($conductor)->setStartLocation($origen)->setEndLocation($destino)->setPlazas(3));
        $this->em->flush();
    }

    public function testElDuenoLaMueveArrastrando(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $loc = $this->crearLocalizacion($yo)->setNombre('Casa');
        $this->em->flush();
        $this->client->loginUser($yo);

        $punto = $this->puntosDelMapa()[$loc->getId()];
        self::assertTrue($punto['movible']);

        $r = $this->mover($loc, ['_token' => $punto['token']]);
        self::assertResponseIsSuccessful();
        self::assertSame(['nombre' => 'Casa', 'direccion' => 'Rúa Nova 7, Bueu', 'lat' => 42.325, 'lng' => -8.785], $r);

        $loc = $this->recargar($loc);
        self::assertSame('Bueu', $loc->getCity());
        self::assertSame('36930', $loc->getPostcode());
        self::assertSame('Casa', $loc->getNombre(), 'el nombre no cambia');
    }

    public function testUsadaEnViajesNoSeMueve(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $origen = $this->crearLocalizacion($yo, 'Origen');
        $destino = $this->crearLocalizacion($yo, 'Destino');
        $libre = $this->crearLocalizacion($yo, 'Libre');
        $this->viaje($yo, $origen, $destino);
        $this->client->loginUser($yo);

        $puntos = $this->puntosDelMapa();
        self::assertFalse($puntos[$origen->getId()]['movible']);
        self::assertNull($puntos[$origen->getId()]['token'], 'sin token para mover');
        self::assertTrue($puntos[$libre->getId()]['movible']);

        // Ni con un token válido de otra (el token es por localización)
        $this->mover($origen, ['_token' => $puntos[$libre->getId()]['token']]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('Origen', $this->recargar($origen)->getAddress());
    }

    public function testDatosInvalidosNoSeGuardan(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $loc = $this->crearLocalizacion($yo, 'Original');
        $this->client->loginUser($yo);
        $token = $this->puntosDelMapa()[$loc->getId()]['token'];

        foreach ([['address' => '   '], ['latitude' => '95'], ['latitude' => 'abc']] as $malo) {
            $r = $this->mover($loc, $malo + ['_token' => $token]);
            self::assertResponseStatusCodeSame(422);
            self::assertNotEmpty($r['error']);
        }
        $this->mover($loc, ['_token' => 'falso']);
        self::assertResponseStatusCodeSame(403);

        $loc = $this->recargar($loc);
        self::assertSame('Original', $loc->getAddress());
        self::assertSame(42.3912345, $loc->getLatitude());
    }

    public function testSoloElDueno(): void
    {
        $loc = $this->crearLocalizacion($this->crearUsuario('owner@example.test'), 'De otro');

        foreach ([$this->crearUsuario('intruso@example.test'), $this->crearAdmin()] as $quien) {
            $this->client->loginUser($quien);
            $this->mover($loc, ['_token' => 'da-igual']);
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->restart();
        $this->mover($loc, ['_token' => 'da-igual']);
        self::assertResponseRedirects('/login');

        self::assertSame('De otro', $this->recargar($loc)->getAddress());
    }

    public function testElMapaTieneCapasYMiPosicion(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/location');
        $html = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('function capasMapa', $html);
        self::assertStringContainsString('World_Imagery', $html, 'satélite');
        self::assertStringContainsString('pnoa-ma', $html, 'ortofoto PNOA');
        self::assertStringContainsString('ControlMiPosicion', $html);
    }
}
