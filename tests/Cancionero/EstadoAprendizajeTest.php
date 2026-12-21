<?php

namespace App\Tests\Cancionero;

use App\Entity\Tema;
use App\Entity\User;
use App\Enum\TemaEstado;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * El estado de aprendizaje es privado: solo lo ve, filtra y ordena el
 * propietario del tema (doc/ETIQUETAS.md, sección 9).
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

    /** @return string[] */
    private function titulos(array $query = []): array
    {
        $crawler = $this->client->request('GET', '/tema', $query);
        self::assertResponseIsSuccessful();

        return $crawler->filter('#temas tbody td:first-child a')->each(fn ($a) => $a->text());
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

        // Otro usuario: ni en la ficha ni en el listado
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertSelectorNotExists('#estado-aprendizaje');
        $crawler = $this->client->request('GET', '/tema');
        self::assertSame(['Alfonsina y el mar'], $crawler->filter('#temas tbody td:first-child a')->each(fn ($a) => $a->text()));
        self::assertSame(0, $crawler->filter('#temas tbody .badge')->reduce(fn ($b) => $b->text() === 'Dominado')->count());

        // El administrador tampoco
        $this->client->loginUser($this->crearAdmin());
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertSelectorNotExists('#estado-aprendizaje');

        // Yo sí
        $this->client->loginUser($yo);
        $this->client->request('GET', '/tema/' . $tema->getId());
        self::assertSelectorTextContains('#estado-aprendizaje', 'Dominado');
    }

    public function testFiltrarYOrdenarPorEstadoSoloUsaLosPropios(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $this->tema($yo, 'Mío dominado', TemaEstado::DOMINADO);
        $this->tema($yo, 'Mío por aprender', TemaEstado::POR_APRENDER);
        $this->tema($yo, 'Mío aprendiendo', TemaEstado::APRENDIENDO);
        $this->tema($otro, 'Ajeno dominado', TemaEstado::DOMINADO);
        $this->tema($otro, 'Ajeno aprendiendo', TemaEstado::APRENDIENDO);

        $this->client->loginUser($yo);
        // El filtro no revela el estado de los temas ajenos
        self::assertSame(['Mío dominado'], $this->titulos(['estado' => 'dominado']));

        // Los propios por avance; los ajenos al final, por título
        self::assertSame(
            ['Mío por aprender', 'Mío aprendiendo', 'Mío dominado', 'Ajeno aprendiendo', 'Ajeno dominado'],
            $this->titulos(['orden' => 'estado'])
        );
        self::assertSame(
            ['Mío dominado', 'Mío aprendiendo', 'Mío por aprender', 'Ajeno aprendiendo', 'Ajeno dominado'],
            $this->titulos(['orden' => 'estado', 'direccion' => 'desc'])
        );

        // Tampoco el administrador filtra por el estado de otros
        $this->client->loginUser($this->crearAdmin());
        self::assertSame([], $this->titulos(['estado' => 'dominado']));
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
