<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Entity\Menu;
use App\Entity\MenuComida;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\MenuMomento;
use App\Enum\Pasillo;
use App\Enum\Unidad;
use App\Enum\Visibilidad;
use App\Repository\RecetaRepository;
use App\Service\QueCocino;
use App\Tests\DatabaseWebTestCase;

/**
 * Sección 8.1: ingredientes opcionales y sustitutos («o bien») en las
 * recetas, en «¿Qué cocino?», en el filtro «Sin» y en la lista de la compra.
 */
final class IngredientesOpcionalesTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    /** Carbonara: pasta; nata (o leche evaporada); perejil opcional. */
    private function carbonara(User $autor): Receta
    {
        foreach (['Pasta' => Pasillo::DESPENSA, 'Nata' => Pasillo::LACTEOS, 'Leche evaporada' => Pasillo::LACTEOS, 'Perejil' => Pasillo::FRUTERIA] as $nombre => $pasillo) {
            $this->crearIngrediente($nombre)->setPasillo($pasillo);
        }
        $receta = (new Receta())->setTitulo('Carbonara')->setUser($autor)->setRaciones(2)->setVisibilidad(Visibilidad::PRIVADO)
            ->addIngrediente($this->crearIngrediente('Pasta'), '200', Unidad::GRAMO)
            ->addIngrediente($this->crearIngrediente('Nata'), '200', Unidad::MILILITRO)
            ->addAlternativa($this->crearIngrediente('Leche evaporada'), '150', Unidad::MILILITRO)
            ->addIngrediente($this->crearIngrediente('Perejil'), null, null, 'para decorar');
        $receta->getLineas()->last()->setOpcional(true);
        $receta->renumerarLineas();
        $this->em->persist($receta);
        $this->em->flush();

        return $receta;
    }

    private function ingrediente(string $nombre): Ingrediente
    {
        return $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => $nombre]);
    }

    public function testElFormularioGuardaOpcionalesYSustitutos(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/receta/new');
        $valores = $crawler->filter('form[name="receta"]')->form()->getPhpValues();
        $valores['receta'] = array_merge($valores['receta'], ['titulo' => 'Bechamel', 'raciones' => '4', 'enlaces' => [], 'lineas' => [
            // Un sustituto en la primera fila no tiene a quién sustituir: pasa a principal
            ['cantidad' => '50', 'unidad' => 'g', 'ingrediente' => 'Mantequilla', 'nota' => '', 'alternativa' => '1'],
            ['cantidad' => '40', 'unidad' => 'ml', 'ingrediente' => 'Aceite', 'nota' => '', 'alternativa' => '1'],
            ['cantidad' => '', 'unidad' => '', 'ingrediente' => 'Margarina', 'nota' => '', 'alternativa' => '1'],
            ['cantidad' => '500', 'unidad' => 'ml', 'ingrediente' => 'Leche', 'nota' => ''],
            ['cantidad' => '', 'unidad' => '', 'ingrediente' => 'Nuez moscada', 'nota' => '', 'opcional' => '1'],
        ]]);
        $this->client->request('POST', '/receta/new', $valores);
        self::assertResponseRedirects();

        $this->em->clear();
        $receta = $this->em->getRepository(Receta::class)->findOneBy(['titulo' => 'Bechamel']);
        $lineas = $receta->getLineas()->toArray();
        self::assertSame([null, 'Mantequilla', 'Mantequilla', null, null], array_map(fn ($l) => $l->getAlternativaDe()?->getIngrediente()->getNombre(), $lineas));
        self::assertSame([false, false, false, false, true], array_map(fn ($l) => $l->isOpcional(), $lineas));

        // La ficha: el principal con sus sustitutos, y lo opcional marcado
        $crawler = $this->client->request('GET', '/receta/' . $receta->getId());
        $filas = $crawler->filter('.lista-ingredientes > li')->each(fn ($li) => preg_replace('/\s+/', ' ', trim($li->text())));
        self::assertSame(['50 g Mantequilla (o 40 ml Aceite) (o Margarina)', '500 ml Leche', 'Nuez moscada opcional'], $filas);

        // Al editar, las casillas salen marcadas
        $crawler = $this->client->request('GET', '/receta/' . $receta->getId() . '/edit');
        self::assertSame(2, $crawler->filter('[data-alternativa]:checked')->count());
        self::assertSame(1, $crawler->filter('[data-opcional]:checked')->count());
    }

    public function testQueCocinoAceptaSustitutosYNoExigeLoOpcional(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->carbonara($yo);
        $queCocino = static::getContainer()->get(QueCocino::class);

        // Con leche evaporada en lugar de nata: lo tienes todo (el perejil es opcional)
        [$r] = $queCocino->buscar($yo, [$this->ingrediente('Pasta'), $this->ingrediente('Leche evaporada')]);
        self::assertSame([], $r['faltan']);
        self::assertSame(['Pasta', 'Leche evaporada'], array_map(fn ($i) => $i->getNombre(), $r['tengo']));
        self::assertSame(['Perejil'], array_map(fn ($i) => $i->getNombre(), $r['opcionales']));
        self::assertSame(2, $r['total']);

        // Sin ninguna de las dos: falta la nata, y se dice que vale la leche evaporada
        [$r] = $queCocino->buscar($yo, [$this->ingrediente('Pasta')]);
        self::assertSame(['Nata'], array_map(fn ($i) => $i->getNombre(), $r['faltan']));
        self::assertSame(['Leche evaporada'], array_map(fn ($i) => $i->getNombre(), $r['alternativas'][$this->ingrediente('Nata')->getId()]));

        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/receta/que-cocino', ['tengo' => [(string) $this->ingrediente('Pasta')->getId()]]);
        self::assertStringContainsString('Nata (o Leche evaporada)', $crawler->filter('.faltan')->text());
        self::assertStringContainsString('Perejil', $crawler->filter('.opcionales')->text());
    }

    public function testFiltroSinTieneEnCuentaSustitutosYOpcionales(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->carbonara($yo);
        $recetas = static::getContainer()->get(RecetaRepository::class);
        $titulos = fn (array $sin) => array_map(fn (Receta $r) => $r->getTitulo(), $recetas->buscar($yo, ['sin' => array_map($this->ingrediente(...), $sin)]));

        self::assertSame(['Carbonara'], $titulos(['Nata']), 'se puede hacer con leche evaporada');
        self::assertSame(['Carbonara'], $titulos(['Leche evaporada']), 'el sustituto no es necesario');
        self::assertSame(['Carbonara'], $titulos(['Perejil']), 'es opcional');
        self::assertSame([], $titulos(['Nata', 'Leche evaporada']));
        self::assertSame([], $titulos(['Pasta']));

        // «Que lleve» encuentra también los sustitutos y lo opcional
        self::assertCount(1, $recetas->buscar($yo, ['con' => [$this->ingrediente('Leche evaporada'), $this->ingrediente('Perejil')]]));
    }

    public function testLaListaCompraElPrincipalYMarcaLoOpcional(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $carbonara = $this->carbonara($yo);
        $menu = (new Menu())->setUser($yo)->setSemana(new \DateTimeImmutable('2026-12-14'))->setComensales(2);
        $menu->addComida((new MenuComida())->setDia(0)->setMomento(MenuMomento::CENA)->setReceta($carbonara));
        $this->em->persist($menu);
        $this->em->flush();

        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        $this->client->submit($crawler->filter('#generar-lista')->form());
        $crawler = $this->client->followRedirect();

        $items = [];
        $crawler->filter('#lista-items .item')->each(function ($li) use (&$items): void {
            $items[$li->filter('.nombre')->text()] = $li->filter('.detalle')->text();
        });
        self::assertSame([
            'Perejil' => 'Opcional · sin cantidad (lo usan: Carbonara)',
            'Nata' => 'Para: Carbonara; se puede cambiar por Leche evaporada',
            'Pasta' => 'Para: Carbonara',
        ], $items);
    }
}
