<?php

namespace App\Tests\Localizaciones;

use App\Entity\Location;
use App\Entity\PerfilPersonal;
use App\Entity\Viaje;
use App\Tests\DatabaseWebTestCase;

/**
 * «Mis localizaciones»: mapa con todas las del usuario y lista enlazada, con
 * su uso (casa, trabajo, viajes). Ver doc/LOCALIZACIONES.md.
 */
final class MapaLocalizacionesTest extends DatabaseWebTestCase
{
    public function testMapaYListaConElUsoDeCadaLocalizacion(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $casa = $this->crearLocalizacion($yo, 'Rúa da Casa 1, Marín');
        $trabajo = $this->crearLocalizacion($yo, 'Rúa do Traballo 2, Pontevedra');
        $playa = $this->crearLocalizacion($yo, 'Praia de Portocelo, Marín');
        $libre = $this->crearLocalizacion($yo, 'Sitio sin usar, Vigo');
        $this->crearLocalizacion($this->crearUsuario('otro@example.test'), 'Domicilio de otro');

        $perfil = (new PerfilPersonal())->setUser($yo)->setHomeLocation($casa)->setWorkLocation($trabajo);
        $this->em->persist($perfil);
        foreach ([[$casa, $playa], [$playa, $trabajo]] as [$origen, $destino]) {
            $viaje = (new Viaje())->setConductor($yo)->setStartLocation($origen)->setEndLocation($destino)->setPlazas(3);
            $this->em->persist($viaje);
        }
        $this->em->flush();

        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/location');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#mapa-localizaciones');

        // Uso de cada una
        $usos = [];
        $crawler->filter('#lista-localizaciones [data-loc-id]')->each(function ($item) use (&$usos) {
            $usos[$item->filter('.small.text-muted')->text()] = $item->filter('.usos .badge')->each(fn ($b) => $b->text());
        });
        self::assertSame([
            'Praia de Portocelo, Marín' => ['2 viajes'],
            'Rúa da Casa 1, Marín' => ['Casa', '1 viaje'],
            'Rúa do Traballo 2, Pontevedra' => ['Trabajo', '1 viaje'],
            'Sitio sin usar, Vigo' => [],
        ], $usos);

        // Solo la que no se usa se puede borrar
        self::assertSame(1, $crawler->filter('#lista-localizaciones form[action^="/location/"]')->count());
        self::assertSelectorExists('#loc-' . $libre->getId() . ' form[action="/location/' . $libre->getId() . '"]');
        self::assertSelectorExists('#loc-' . $casa->getId() . ' button[disabled]');

        // Datos del mapa: solo las mías, con su tipo de icono
        preg_match('/const puntos = (\[.*?\]);/s', (string) $this->client->getResponse()->getContent(), $m);
        $puntos = json_decode($m[1] ?? 'null', true);
        self::assertCount(4, $puntos);
        $tipos = array_column($puntos, 'tipo', 'id');
        self::assertSame('casa', $tipos[$casa->getId()]);
        self::assertSame('trabajo', $tipos[$trabajo->getId()]);
        self::assertSame('otra', $tipos[$playa->getId()]);
        self::assertSame(42.3912345, $puntos[0]['lat']);
        self::assertStringNotContainsString('Domicilio de otro', (string) $this->client->getResponse()->getContent());
        // Leaflet con comprobación de integridad
        self::assertSelectorExists('script[src*="leaflet@1.9.4"][integrity^="sha256-"]');
    }

    public function testSinLocalizacionesElMapaSirveParaCrearLaPrimera(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/location');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#sin-localizaciones');
        self::assertSelectorExists('#mapa-localizaciones');
        self::assertSelectorExists('#form-nueva');
    }

    public function testCrearPulsandoEnElMapa(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/location');

        // El globo envía el formulario «nueva» a la acción de crear, que vuelve al listado
        $form = $crawler->filter('#form-nueva')->form([
            'location[address]' => 'Praia de Portocelo, Marín',
            'location[nombre]' => 'La playa',
            'location[latitude]' => '42.383',
            'location[longitude]' => '-8.733',
            'location[street]' => 'Portocelo',
            'location[city]' => 'Marín',
        ]);
        self::assertSame('/location/map?redirect_to=/location', urldecode(parse_url($form->getUri(), PHP_URL_PATH) . '?' . parse_url($form->getUri(), PHP_URL_QUERY)));
        $this->client->submit($form);

        $nueva = $this->em->getRepository(Location::class)->findOneBy(['address' => 'Praia de Portocelo, Marín']);
        self::assertNotNull($nueva);
        self::assertSame($yo->getId(), $nueva->getUser()?->getId());
        self::assertSame('La playa', $nueva->getNombre());
        self::assertSame(42.383, $nueva->getLatitude());
        self::assertResponseRedirects('/location#loc-' . $nueva->getId());

        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Localización creada: La playa.');
        self::assertSelectorTextContains('#loc-' . $nueva->getId() . ' .nombre', 'La playa');

        // Sin dirección o con coordenadas imposibles no se crea (antes: error 500)
        foreach ([['', '1', '1'], ['Algún sitio', '', ''], ['Algún sitio', '95', '1']] as [$direccion, $lat, $lng]) {
            $crawler = $this->client->request('GET', '/location');
            $this->client->submit($crawler->filter('#form-nueva')->form(['location[address]' => $direccion, 'location[latitude]' => $lat, 'location[longitude]' => $lng]));
            self::assertResponseStatusCodeSame(422);
            self::assertSelectorExists('.invalid-feedback, .form-error-message, .text-danger, ul li');
        }
        self::assertSame(1, $this->em->getRepository(Location::class)->count([]));
    }

    public function testNombreDeLaLocalizacion(): void
    {
        $sinDatos = (new Location())->setAddress('Dirección completa');
        self::assertSame('Dirección completa', (string) $sinDatos);
        self::assertSame('Marín', (string) (new Location())->setAddress('x')->setCity('Marín'), 'antes salía «, Marín»');
        self::assertSame('Rúa Nova, Marín', (string) (new Location())->setAddress('x')->setStreet('Rúa Nova')->setCity('Marín'));
    }
}
