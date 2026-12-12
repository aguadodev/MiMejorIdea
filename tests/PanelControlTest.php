<?php

namespace App\Tests;

use App\Entity\User;
use App\Entity\Viaje;
use App\Entity\ViajeSolicitud;
use App\Enum\Funcionalidad;
use App\Enum\Visibilidad;
use App\Tests\Cocina\CocinaTrait;

/**
 * Panel de control: «Mis intereses», bloques por funcionalidad activada y
 * bloque de administración.
 */
final class PanelControlTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    public function testSinInteresesNoHayBloquesNiSeccionesEnElMenu(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));

        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-info', 'Todavía no has elegido ninguna funcionalidad');
        self::assertSelectorNotExists('#panel-cocina');
        self::assertSelectorNotExists('#panel-administracion');
        self::assertSelectorNotExists('.sidebar a[href="#cocina"]');
        self::assertSelectorNotExists('.sidebar a[href="#cancionero"]');
        self::assertSelectorNotExists('.sidebar a[href="#car"]');
    }

    public function testGuardarInteresesActivaBloquesYMenu(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->crearReceta($yo, 'Tortilla', Visibilidad::PUBLICO);
        $this->client->loginUser($yo);

        $this->client->request('GET', '/dashboard');
        $this->client->submitForm('Guardar intereses', [
            'intereses[funcionalidades]' => ['cocina', 'cancionero'],
        ]);
        self::assertResponseRedirects('/dashboard');

        $this->em->clear();
        $yo = $this->em->find(User::class, $yo->getId());
        self::assertSame([Funcionalidad::COCINA, Funcionalidad::CANCIONERO], $yo->getFuncionalidades());

        $this->client->followRedirect();
        self::assertSelectorTextContains('#panel-cocina', '1 receta tuya');
        self::assertSelectorTextContains('#panel-cocina', 'Tortilla');
        self::assertSelectorTextContains('#panel-cancionero', '0 temas tuyos');
        self::assertSelectorNotExists('#panel-coche');
        self::assertSelectorExists('.sidebar a[href="#cocina"]');
        self::assertSelectorExists('.sidebar a[href="#cancionero"]');
        self::assertSelectorNotExists('.sidebar a[href="#car"]');

        // Desactivar todo
        $form = $this->client->getCrawler()->selectButton('Guardar intereses')->form();
        foreach ($form['intereses[funcionalidades]'] as $casilla) {
            $casilla->untick();
        }
        $this->client->submit($form);
        self::assertResponseRedirects('/dashboard');
        $this->em->clear();
        self::assertSame([], $this->em->find(User::class, $yo->getId())->getFuncionalidades());
    }

    public function testValoresManipuladosSeRechazan(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $crawler = $this->client->request('GET', '/dashboard');
        $token = $crawler->filter('#intereses__token')->attr('value');

        $this->client->request('POST', '/dashboard', ['intereses' => ['funcionalidades' => ['admin'], '_token' => $token]]);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('POST', '/dashboard', ['intereses' => ['funcionalidades' => ['cocina']]]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testBloqueDeCocheCompartido(): void
    {
        $conductor = $this->crearUsuario('conductor@example.test');
        $conductor->setFuncionalidades([Funcionalidad::COCHE]);
        $pasajero = $this->crearUsuario('pasajero@example.test');
        $origen = $this->crearLocalizacion($conductor, 'Rúa Real 1, Marín');
        $destino = $this->crearLocalizacion($conductor, 'Praza Maior 2, Vigo');

        $viaje = (new Viaje())
            ->setConductor($conductor)->setStartLocation($origen)->setEndLocation($destino)
            ->setPlazas(3)->setFechaHora(new \DateTime('+1 day'));
        $viaje->publicar();
        $this->em->persist($viaje);
        $this->em->persist((new ViajeSolicitud())->setViaje($viaje)->setPasajero($pasajero));
        $this->em->flush();
        $this->client->loginUser($conductor);

        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#panel-coche', '1 solicitud(es) de plaza pendientes');
        self::assertSelectorExists('#panel-coche a[href="/viaje/' . $viaje->getId() . '"]');

        // El pasajero ve su plaza pedida
        $pasajero->setFuncionalidades([Funcionalidad::COCHE]);
        $this->em->flush();
        $this->client->loginUser($pasajero);
        $this->client->request('GET', '/dashboard');
        self::assertSelectorTextContains('#panel-coche', 'Tus plazas pedidas');
        self::assertSelectorTextContains('#panel-coche', 'Pendiente');
    }

    public function testElAdministradorVeLaAdministracionYTodoElMenu(): void
    {
        $this->crearIngrediente('Queso gratinar');
        $this->crearIngrediente('Queso para gratinar');
        $this->client->loginUser($this->crearAdmin());

        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#panel-administracion', '1 posible duplicado');
        self::assertSelectorTextContains('#panel-administracion', '2 ingredientes sin uso');
        self::assertSelectorExists('#panel-administracion a[href="/ingrediente/duplicados"]');
        foreach (['#cocina', '#cancionero', '#car'] as $seccion) {
            self::assertSelectorExists('.sidebar a[href="' . $seccion . '"]', $seccion);
        }
        // Sin intereses propios no tiene bloques personales
        self::assertSelectorNotExists('#panel-cocina');
    }
}
