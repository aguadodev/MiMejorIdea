<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Entity\ListaCompra;
use App\Entity\ListaCompraItem;
use App\Entity\Menu;
use App\Entity\MenuComida;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\MenuMomento;
use App\Enum\Pasillo;
use App\Enum\Unidad;
use App\Enum\Visibilidad;
use App\Service\IngredienteFusionador;
use App\Tests\DatabaseWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Fase 4: lista de la compra de un menú; marcar, añadir, quitar y compartir.
 */
final class ListaCompraTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    private function ingrediente(string $nombre, ?Pasillo $pasillo = null, bool $basico = false): Ingrediente
    {
        $ingrediente = $this->crearIngrediente($nombre)->setPasillo($pasillo)->setBasico($basico);
        $this->em->flush();

        return $ingrediente;
    }

    /**
     * @param list<array{0: string, 1: ?string, 2: ?Unidad}> $lineas nombre, cantidad, unidad
     */
    private function receta(User $autor, string $titulo, ?int $raciones, array $lineas, Visibilidad $visibilidad = Visibilidad::PRIVADO): Receta
    {
        $receta = (new Receta())->setTitulo($titulo)->setUser($autor)->setRaciones($raciones)->setVisibilidad($visibilidad);
        foreach ($lineas as [$nombre, $cantidad, $unidad]) {
            $receta->addIngrediente($this->crearIngrediente($nombre), $cantidad, $unidad);
        }
        $this->em->persist($receta);
        $this->em->flush();

        return $receta;
    }

    /** @param list<array{0: int, 1: Receta|string, 2?: ?int}> $comidas día, receta o texto, raciones */
    private function menu(User $user, int $comensales, array $comidas): Menu
    {
        $menu = (new Menu())->setUser($user)->setSemana(new \DateTimeImmutable('2026-12-14'))->setComensales($comensales);
        foreach ($comidas as $c) {
            $comida = (new MenuComida())->setDia($c[0])->setMomento(MenuMomento::COMIDA)->setRaciones($c[2] ?? null);
            \is_string($c[1]) ? $comida->setTitulo($c[1]) : $comida->setReceta($c[1]);
            $menu->addComida($comida);
        }
        $this->em->persist($menu);
        $this->em->flush();

        return $menu;
    }

    private function generar(Menu $menu): Crawler
    {
        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        $this->client->submit($crawler->filter('#generar-lista')->form());
        self::assertResponseRedirects();

        return $this->client->followRedirect();
    }

    /** @return array<string, array<string, string>> pasillo => [producto => «cantidad | detalle»] */
    private function productos(Crawler $crawler): array
    {
        $grupos = [];
        $crawler->filter('#lista-items .pasillo')->each(function (Crawler $h) use (&$grupos): void {
            $items = [];
            $h->nextAll()->first()->filter('.item')->each(function (Crawler $li) use (&$items): void {
                $items[$li->filter('.nombre')->text()] = trim(
                    ($li->filter('.cantidad')->count() ? ltrim($li->filter('.cantidad')->text(), '· ') : '')
                    . ' | ' . ($li->filter('.detalle')->count() ? $li->filter('.detalle')->text() : '')
                );
            });
            $grupos[$h->text()] = $items;
        });

        return $grupos;
    }

    private function lista(): ListaCompra
    {
        $this->em->clear();

        return $this->em->getRepository(ListaCompra::class)->findOneBy([], ['id' => 'DESC']);
    }

    public function testGeneraLaListaSumandoEscalandoYAgrupando(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->ingrediente('Tomate', Pasillo::FRUTERIA);
        $this->ingrediente('Cebolla', Pasillo::FRUTERIA);
        $this->ingrediente('Leche', Pasillo::LACTEOS);
        $this->ingrediente('Huevos', Pasillo::LACTEOS);
        $this->ingrediente('Garbanzos', Pasillo::DESPENSA);
        $this->ingrediente('AOVE', Pasillo::DESPENSA, basico: true);
        $this->ingrediente('Sal', null, basico: true);

        // Para 4 raciones
        $salmorejo = $this->receta($yo, 'Salmorejo', 4, [
            ['Tomate', '1', Unidad::KILO], ['AOVE', '100', Unidad::MILILITRO], ['Sal', null, null], ['Huevos', '2', null],
        ]);
        // Para 2 raciones
        $tortilla = $this->receta($yo, 'Tortilla', 2, [
            ['Huevos', '3', Unidad::UNIDAD], ['Cebolla', null, null], ['Tomate', '100', Unidad::GRAMO], ['Leche', '250', Unidad::MILILITRO],
        ]);
        // Sin raciones: tal cual
        $hummus = $this->receta($yo, 'Hummus', null, [['Garbanzos', '1', Unidad::LATA], ['Leche', '0.5', Unidad::LITRO]]);

        $menu = $this->menu($yo, 2, [
            [0, $salmorejo],          // 2 de 4: ×0,5 → 500 g tomate, 1 huevo
            [1, $tortilla, 3],        // 3 de 2: ×1,5 → 4,5 → 5 huevos, 150 g tomate, 375 ml leche
            [2, $hummus],             // 1 lata, 0,5 l leche
            [3, 'Comer fuera'],
            [4, $salmorejo, 8],       // ×2 → 2 kg tomate, 4 huevos
        ]);

        $this->client->loginUser($yo);
        $crawler = $this->generar($menu);
        self::assertSelectorTextContains('.alert-success', 'Lista de la compra creada con 5 productos.');
        self::assertSelectorTextContains('.alert-info', 'se han tomado sus cantidades tal cual: Hummus.');

        self::assertSame([
            'Frutas y verduras' => [
                'Cebolla' => '| sin cantidad (lo usan: Tortilla)',
                'Tomate' => '2,65 kg | Para: Salmorejo y Tortilla',
            ],
            'Lácteos y huevos' => [
                'Huevos' => '10 uds | Para: Salmorejo y Tortilla',
                'Leche' => '875 ml | Para: Tortilla y Hummus',
            ],
            'Despensa' => [
                'Garbanzos' => '1 lata | Para: Hummus',
            ],
        ], $this->productos($crawler));
        self::assertSelectorTextContains('#lista-basicos', 'AOVE y Sal');

        $lista = $this->lista();
        self::assertSame($menu->getId(), $lista->getMenu()->getId());
        self::assertSame('Compra · Semana del 14 al 20/12/2026', $lista->getNombre());

        // Es una copia: cambiar la receta no cambia la lista
        $receta = $this->em->find(Receta::class, $salmorejo->getId());
        $receta->getLineas()->first()->setCantidad('5');
        $this->em->flush();
        $this->client->request('GET', '/lista-compra/' . $lista->getId());
        self::assertSelectorTextContains('#lista-items', '2,65 kg');
    }

    public function testRecetasQueYaNoSeVenNoAportanIngredientes(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $compartida = $this->receta($otro, 'Paella', 4, [['Arroz', '400', Unidad::GRAMO]], Visibilidad::COMPARTIDO);
        $mia = $this->receta($yo, 'Ensalada', 2, [['Lechuga', '1', Unidad::UNIDAD]]);
        $menu = $this->menu($yo, 2, [[0, $compartida], [1, $mia]]);

        $compartida->setVisibilidad(Visibilidad::PRIVADO);
        $this->em->flush();

        $this->client->loginUser($yo);
        $crawler = $this->generar($menu);
        self::assertSelectorTextContains('.alert-warning', 'No se han incluido los ingredientes de: Paella (ya no la puedes ver).');
        self::assertSame(['Otros' => ['Lechuga' => '1 ud | Para: Ensalada']], $this->productos($crawler));
    }

    public function testMarcarAnadirYQuitar(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->ingrediente('Patatas', Pasillo::FRUTERIA);
        $this->ingrediente('Lentejas', Pasillo::DESPENSA);
        $receta = $this->receta($yo, 'Guiso', 2, [['Patatas', '500', Unidad::GRAMO], ['Lentejas', '300', Unidad::GRAMO]]);
        $this->client->loginUser($yo);
        $crawler = $this->generar($this->menu($yo, 2, [[0, $receta]]));
        $lista = $this->lista();
        $patatas = $lista->getItems()->filter(fn (ListaCompraItem $i) => $i->getNombre() === 'Patatas')->first();

        // Marcar con el formulario normal
        $this->client->submit($crawler->filter('#item-' . $patatas->getId() . ' .form-comprado')->form());
        self::assertResponseRedirects('/lista-compra/' . $lista->getId() . '#item-' . $patatas->getId());
        $crawler = $this->client->followRedirect();
        self::assertSelectorExists('#item-' . $patatas->getId() . '.comprado');
        self::assertSelectorTextContains('[data-pendientes]', '1');

        // Desmarcar con fetch(): 204, sin recargar
        $form = $crawler->filter('#item-' . $patatas->getId() . ' .form-comprado')->form();
        $this->client->xmlHttpRequest('POST', $form->getUri(), $form->getPhpValues());
        self::assertResponseStatusCodeSame(204);
        self::assertFalse($this->lista()->getItems()->filter(fn (ListaCompraItem $i) => $i->getNombre() === 'Patatas')->first()->isComprado());

        // Sin token CSRF válido no cambia
        $this->client->xmlHttpRequest('POST', $form->getUri(), ['_token' => 'malo']);
        self::assertResponseStatusCodeSame(403);

        // Añadir a mano
        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        $this->client->submit($crawler->selectButton('Añadir')->form([
            'lista_compra_item[nombre]' => 'Papel de cocina', 'lista_compra_item[cantidad]' => '2 rollos', 'lista_compra_item[pasillo]' => 'drogueria',
        ]));
        $crawler = $this->client->followRedirect();
        self::assertSame(['Papel de cocina' => '2 rollos |'], $this->productos($crawler)['Droguería y limpieza']);

        $this->client->submit($crawler->selectButton('Añadir')->form(['lista_compra_item[nombre]' => ' ']));
        self::assertResponseStatusCodeSame(422);

        // Quitar lo que ya hay en casa
        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        $lentejas = $lista->getItems()->filter(fn (ListaCompraItem $i) => $i->getNombre() === 'Lentejas')->first();
        $this->client->submit($crawler->filter('#item-' . $lentejas->getId() . ' form:not(.form-comprado)')->form());
        $crawler = $this->client->followRedirect();
        self::assertSelectorNotExists('#item-' . $lentejas->getId());

        // Quitar todo lo comprado
        $this->client->submit($crawler->filter('#item-' . $patatas->getId() . ' .form-comprado')->form());
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->filter('#quitar-comprados')->form());
        $this->client->followRedirect();
        self::assertSame(['Papel de cocina'], $this->lista()->getItems()->map(fn (ListaCompraItem $i) => $i->getNombre())->getValues());
    }

    public function testTextoParaWhatsapp(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->ingrediente('Tomate', Pasillo::FRUTERIA);
        $this->ingrediente('Pan', Pasillo::PANADERIA);
        $receta = $this->receta($yo, 'Tostadas', 1, [['Pan', '1', Unidad::UNIDAD], ['Tomate', '1200', Unidad::GRAMO]]);
        $this->client->loginUser($yo);
        $crawler = $this->generar($this->menu($yo, 1, [[0, $receta]]));

        $texto = $crawler->filter('#lista-texto')->text(null, false);
        self::assertSame("*Compra · Semana del 14 al 20/12/2026*\n\n*Frutas y verduras*\n- Tomate: 1,2 kg\n\n*Panadería*\n- Pan: 1 ud\n", $texto);
        self::assertStringStartsWith('https://wa.me/?text=%2ACompra', $crawler->filter('#whatsapp-texto')->attr('href'));

        // Lo comprado no se manda
        $this->client->submit($crawler->filter('#lista-items .item')->first()->filter('.form-comprado')->form());
        $crawler = $this->client->followRedirect();
        self::assertStringNotContainsString('Tomate', $crawler->filter('#lista-texto')->text(null, false));
    }

    public function testCompartirConEnlaceSecreto(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $lista = (new ListaCompra())->setUser($yo)->setNombre('Súper');
        $lista->addItem((new ListaCompraItem())->setNombre('Leche')->setManual(true));
        $this->em->persist($lista);
        $this->em->flush();
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        $this->client->submit($crawler->filter('#crear-enlace')->form());
        $crawler = $this->client->followRedirect();
        $enlace = $crawler->filter('#enlace-compartido')->attr('value');
        self::assertMatchesRegularExpression('#^http://localhost/lista-compra/compartida/[0-9a-f]{32}$#', $enlace);

        // Sin sesión: se ve y se marca, pero no se borra ni se añade
        $this->client->getCookieJar()->clear();
        $crawler = $this->client->request('GET', $enlace);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Súper');
        self::assertSelectorNotExists('#anadir-producto');
        self::assertCount(1, $crawler->filter('#lista-items .item form'));
        $this->client->submit($crawler->filter('.form-comprado')->form());
        $this->client->followRedirect();
        self::assertSelectorExists('.item.comprado');

        $this->client->request('GET', '/lista-compra/compartida/' . str_repeat('0', 32));
        self::assertResponseStatusCodeSame(404);
        // La lista normal sigue pidiendo sesión
        $this->client->request('GET', '/lista-compra/' . $lista->getId());
        self::assertResponseRedirects('/login');

        // Dejar de compartir
        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        $this->client->submit($crawler->selectButton('Dejar de compartir')->form());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'El enlace ya no funciona');
        $this->client->request('GET', $enlace);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSoloElPropietario(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $lista = (new ListaCompra())->setUser($yo)->setNombre('Mía');
        $item = (new ListaCompraItem())->setNombre('Pan');
        $lista->addItem($item);
        $this->em->persist($lista);
        $this->em->flush();

        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        foreach (['GET /', 'GET /imprimir', 'POST /item/' . $item->getId() . '/comprado', 'POST /compartir'] as $peticion) {
            [$metodo, $ruta] = explode(' ', $peticion);
            $this->client->request($metodo, '/lista-compra/' . $lista->getId() . rtrim($ruta, '/'));
            self::assertResponseStatusCodeSame(403, $peticion);
        }
        // Un producto de otra lista
        $otra = (new ListaCompra())->setUser($this->em->find(User::class, $yo->getId()))->setNombre('Otra');
        $this->em->persist($otra);
        $this->em->flush();
        $this->client->loginUser($yo);
        $this->client->request('POST', '/lista-compra/' . $otra->getId() . '/item/' . $item->getId() . '/comprado');
        self::assertResponseStatusCodeSame(404);
    }

    public function testListaVaciaYBorrar(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/lista-compra/new');
        $this->client->submit($crawler->selectButton('Crear la lista')->form(['lista_compra[nombre]' => 'Fiesta']));
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('h2', 'Fiesta');
        self::assertSelectorExists('#lista-vacia');

        $this->client->request('GET', '/lista-compra');
        self::assertSelectorTextContains('#listas', 'Fiesta');

        $this->client->submit($crawler->selectButton('Borrar la lista')->form());
        self::assertResponseRedirects('/lista-compra');
        self::assertSame(0, $this->em->getRepository(ListaCompra::class)->count([]));
    }

    public function testFusionarIngredientesPasaLosProductosDeLasListas(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $aceite = $this->ingrediente('Aceite');
        $aove = $this->ingrediente('AOVE');
        $lista = (new ListaCompra())->setUser($yo)->setNombre('L');
        $lista->addItem((new ListaCompraItem())->setNombre('AOVE')->setIngrediente($aove));
        $this->em->persist($lista);
        $this->em->flush();

        static::getContainer()->get(IngredienteFusionador::class)->fusionar($aove, $aceite);

        self::assertSame($aceite->getId(), $this->lista()->getItems()->first()->getIngrediente()->getId());
    }
}
