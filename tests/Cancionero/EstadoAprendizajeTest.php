<?php

namespace App\Tests\Cancionero;

use App\Entity\Tema;
use App\Entity\User;
use App\Enum\TemaEstado;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * El estado de aprendizaje es privado: solo lo ve el propietario del tema,
 * en la ficha (doc/ETIQUETAS.md, sección 9).
 */
final class EstadoAprendizajeTest extends DatabaseWebTestCase
{
    private function tema(User $propietario, string $titulo, TemaEstado $estado, Visibilidad $visibilidad = Visibilidad::PUBLICO): Tema
    {
        $tema = (new Tema())->setTitulo($titulo)->setPropietario($propietario)
            ->setVisibilidad($visibilidad)->setEstado($estado);
        $this->em->persist($tema);
        $this->em->flush();

        return $tema;
    }

    public function testSoloElPropietarioVeElEstado(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $tema = $this->tema($yo, 'Alfonsina y el mar', TemaEstado::DOMINADO);

        // Sin cuenta
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#estado-aprendizaje');
        self::assertStringNotContainsString('Dominado', (string) $this->client->getResponse()->getContent());

        // Otro usuario
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertSelectorNotExists('#estado-aprendizaje');

        // El administrador tampoco
        $this->client->loginUser($this->crearAdmin());
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertSelectorNotExists('#estado-aprendizaje');

        // Yo sí
        $this->client->loginUser($yo);
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertSelectorTextContains('#estado-aprendizaje', 'Dominado');
    }

    public function testElAdministradorNoTocaElEstadoAlEditarUnTemaAjeno(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $tema = $this->tema($yo, 'Mío', TemaEstado::APRENDIENDO, Visibilidad::PRIVADO);
        $this->client->loginUser($this->crearAdmin());

        $crawler = $this->client->request('GET', '/tema/' . $tema->getId() . '/edit');
        self::assertSelectorNotExists('#tema_estado');
        $this->client->submit($crawler->filter('form[name="tema"]')->form(['tema[titulo]' => 'Mío (revisado)']));
        self::assertResponseRedirects();

        $this->em->clear();
        $tema = $this->em->getRepository(Tema::class)->find($tema->getId());
        self::assertSame('Mío (revisado)', $tema->getTitulo());
        self::assertSame(TemaEstado::APRENDIENDO, $tema->getEstado());

        // El propietario sí lo edita
        $this->client->loginUser($yo);
        $this->client->request('GET', '/tema/' . $tema->getId() . '/edit');
        self::assertSelectorExists('#tema_estado');
    }
}
