<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Entity\ListaCompra;
use App\Entity\ListaCompraItem;
use App\Entity\Menu;
use App\Entity\MenuComida;
use App\Entity\Producto;
use App\Entity\ProductoEnlace;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\MenuMomento;
use App\Enum\Pasillo;
use App\Enum\Unidad;
use App\Enum\Visibilidad;
use App\Service\IngredienteFusionador;
use App\Tests\DatabaseWebTestCase;
use App\Util\Supermercado;

/**
 * Sección 8.2 y 8.3: sugerencias al añadir a mano, «Mis productos»,
 * habituales, productos en la lista hecha desde el menú y enlaces a las
 * tiendas online («modo súper»).
 */
final class ProductoTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    private function producto(User $user, string $nombre, ?Pasillo $pasillo = null, bool $habitual = false, ?string $cantidad = null, ?Ingrediente $ingrediente = null): Producto
    {
        $producto = (new Producto())->setUser($user)->setNombre($nombre)->setPasillo($pasillo)
            ->setHabitual($habitual)->setCantidadHabitual($cantidad)->setIngrediente($ingrediente);
        $this->em->persist($producto);
        $this->em->flush();

        return $producto;
    }

    private function lista(User $user, string ...$nombres): ListaCompra
    {
        $lista = (new ListaCompra())->setUser($user)->setNombre('Compra');
        foreach ($nombres as $nombre) {
            $lista->addItem((new ListaCompraItem())->setNombre($nombre)->setManual(true));
        }
        $this->em->persist($lista);
        $this->em->flush();

        return $lista;
    }

    /** @return array<string, string> nombre => cantidad */
    private function items(ListaCompra $lista): array
    {
        $this->em->clear();
        $items = [];
        foreach ($this->em->getRepository(ListaCompra::class)->find($lista->getId())->getItems() as $item) {
            $items[$item->getNombre()] = (string) $item->getCantidad();
        }
        ksort($items);

        return $items;
    }

    public function testSupermercadoSeDeduceDeLaUrl(): void
    {
        self::assertSame('froiz', Supermercado::clave('https://tienda.froiz.com/producto/123'));
        self::assertSame('gadis', Supermercado::clave('https://www.gadisline.com/leche-entera'));
        self::assertSame('dia', Supermercado::clave('https://www.dia.es/x'));
        self::assertSame('ejemplo.es', Supermercado::clave('https://tienda.ejemplo.es/a?b=c'), '«media» no es Dia');
        self::assertSame('media.es', Supermercado::clave('https://www.media.es/'));
        self::assertNull(Supermercado::clave('no es una url'));
        self::assertSame('Gadis', Supermercado::nombre('gadis'));
        self::assertSame('ejemplo.es', Supermercado::nombre('ejemplo.es'));
    }

    public function testCrearYEditarUnProductoConEnlacesEsPrivado(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $leche = $this->crearIngrediente('Leche');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/mis-productos/new');
        $valores = $crawler->filter('#form-producto')->form()->getPhpValues();
        $valores['producto'] = array_merge($valores['producto'], [
            'nombre' => 'Leche entera Larsa', 'pasillo' => 'lacteos', 'ingrediente' => (string) $leche->getId(),
            'envaseCantidad' => '1', 'envaseUnidad' => 'l', 'habitual' => '1', 'cantidadHabitual' => '6 briks',
            'enlaces' => [
                ['url' => 'https://www.gadisline.com/leche-larsa', 'enMiLista' => '1'],
                ['url' => 'https://tienda.froiz.com/p/leche'],
            ],
        ]);
        $this->client->request('POST', '/mis-productos/new', $valores);
        self::assertResponseRedirects('/mis-productos');

        $this->em->clear();
        $producto = $this->em->getRepository(Producto::class)->findOneBy(['nombre' => 'Leche entera Larsa']);
        self::assertSame('1 l', $producto->getEnvase());
        self::assertSame(['froiz', 'gadis'], $producto->getEnlaces()->map(fn (ProductoEnlace $e) => $e->getSupermercado())->getValues());
        self::assertTrue($producto->getEnlace('gadis')->isEnMiLista());

        $crawler = $this->client->request('GET', '/mis-productos');
        self::assertSelectorTextContains('#productos', 'Leche entera Larsa');
        self::assertSame(['Froiz', 'Gadis'], $crawler->filter('#productos .badge')->each(fn ($b) => $b->text()));

        // Dos enlaces del mismo súper, una URL que no vale y un nombre repetido
        $crawler = $this->client->request('GET', '/mis-productos/' . $producto->getId() . '/edit');
        $valores = $crawler->filter('#form-producto')->form()->getPhpValues();
        $valores['producto']['enlaces'][] = ['url' => 'https://tienda.froiz.com/otra'];
        $this->client->request('POST', '/mis-productos/' . $producto->getId() . '/edit', $valores);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Hay dos enlaces de Froiz');

        $this->producto($this->em->getRepository(User::class)->find($yo->getId()), 'Pan');
        $crawler = $this->client->request('GET', '/mis-productos/new');
        $valores = $crawler->filter('#form-producto')->form()->getPhpValues();
        $valores['producto'] = array_merge($valores['producto'], ['nombre' => 'pan', 'enlaces' => [['url' => 'javascript:alert(1)']]]);
        $this->client->request('POST', '/mis-productos/new', $valores);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Ya tienes un producto con ese nombre.');
        self::assertSelectorTextContains('body', 'No es una dirección web válida.');

        // Es solo mío
        $this->client->loginUser($otro);
        $this->client->request('GET', '/mis-productos/' . $producto->getId() . '/edit');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/mis-productos');
        self::assertSelectorNotExists('#productos');
    }

    public function testSugerenciasYEnlaceDeLoAnadidoAMano(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $this->crearIngrediente('Garbanzos')->setPasillo(Pasillo::DESPENSA);
        $papel = $this->producto($yo, 'Papel higiénico', Pasillo::DROGUERIA, cantidad: '1 paquete de 12');
        $anterior = $this->lista($yo, 'Pilas AA');
        $anterior->getItems()->first()->setCantidad('4')->setPasillo(Pasillo::DROGUERIA);
        $this->lista($otro, 'Cosa ajena');
        $lista = $this->lista($yo);
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        $opciones = $crawler->filter('#sugerencias-productos option')->each(fn ($o) => $o->attr('value'));
        self::assertContains('Papel higiénico', $opciones);
        self::assertContains('Pilas AA', $opciones);
        self::assertContains('Garbanzos', $opciones);
        self::assertNotContains('Cosa ajena', $opciones);
        $datos = json_decode($crawler->filter('#sugerencias-datos')->text(), true);
        self::assertContains(['nombre' => 'Pilas AA', 'pasillo' => 'drogueria', 'cantidad' => '4'], $datos);

        // Escribirlo igual que un producto mío lo enlaza y le pone su pasillo
        $this->client->submit($crawler->selectButton('Añadir')->form(['lista_compra_item[nombre]' => 'papel higiénico']));
        $this->client->followRedirect();
        $this->client->submit($this->client->getCrawler()->selectButton('Añadir')->form(['lista_compra_item[nombre]' => 'garbanzos']));
        $this->em->clear();
        $items = $this->em->getRepository(ListaCompra::class)->find($lista->getId())->getItems();
        self::assertSame($papel->getId(), $items[0]->getProducto()->getId());
        self::assertSame(Pasillo::DROGUERIA, $items[0]->getPasillo());
        self::assertSame('Garbanzos', $items[1]->getIngrediente()->getNombre());
        self::assertSame(Pasillo::DESPENSA, $items[1]->getPasillo());
    }

    public function testAnadirHabituales(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $papel = $this->producto($yo, 'Papel higiénico', Pasillo::DROGUERIA, true, '1 paquete');
        $yogures = $this->producto($yo, 'Yogures', Pasillo::LACTEOS, true, '8');
        $this->producto($yo, 'Cava', Pasillo::BEBIDAS);
        $lista = $this->lista($yo);
        $lista->addItem((new ListaCompraItem())->setNombre('Yogures')->setProducto($yogures));
        $this->em->flush();
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        $crawler = $this->client->click($crawler->filter('#anadir-habituales')->link());
        self::assertSame(['Papel higiénico · 1 paquete (Droguería y limpieza)', 'Yogures · 8 (Lácteos y huevos) ya está en la lista'],
            $crawler->filter('#form-habituales label')->each(fn ($l) => preg_replace('/\s+/', ' ', trim($l->text()))));
        self::assertSame([(string) $papel->getId()], $crawler->filter('#form-habituales [name="productos[]"]:checked')->each(fn ($c) => $c->attr('value')));

        $this->client->submit($crawler->filter('#form-habituales')->form());
        self::assertResponseRedirects('/lista-compra/' . $lista->getId());
        self::assertSame(['Papel higiénico' => '1 paquete', 'Yogures' => ''], $this->items($lista));

        // Sin habituales no sale el botón
        $otro = $this->crearUsuario('otro@example.test');
        $this->client->loginUser($otro);
        $this->client->request('GET', '/lista-compra/' . $this->lista($otro)->getId());
        self::assertSelectorNotExists('#anadir-habituales');
    }

    public function testLaListaDelMenuUsaMisProductosYCuentaEnvases(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $leche = $this->crearIngrediente('Leche')->setPasillo(Pasillo::LACTEOS);
        $huevos = $this->crearIngrediente('Huevos')->setPasillo(Pasillo::LACTEOS);
        $this->crearIngrediente('Harina')->setPasillo(Pasillo::DESPENSA);
        $this->producto($yo, 'Leche Larsa 1 l', Pasillo::LACTEOS, ingrediente: $leche)->setEnvaseCantidad('1')->setEnvaseUnidad(Unidad::LITRO);
        $this->producto($yo, 'Huevos camperos', Pasillo::LACTEOS, ingrediente: $huevos)->setEnvaseCantidad('6')->setEnvaseUnidad(Unidad::UNIDAD);
        // Envase incompatible (g para algo que se mide en ml): no se cuentan envases
        $this->producto($yo, 'Harina Gallo', Pasillo::DESPENSA, ingrediente: $this->crearIngrediente('Harina'))->setEnvaseCantidad('1')->setEnvaseUnidad(Unidad::KILO);
        $this->em->flush();

        $receta = (new Receta())->setTitulo('Crepes')->setUser($yo)->setRaciones(4)->setVisibilidad(Visibilidad::PRIVADO)
            ->addIngrediente($leche, '1.75', Unidad::LITRO)
            ->addIngrediente($huevos, '7', Unidad::UNIDAD)
            ->addIngrediente($this->crearIngrediente('Harina'), '250', Unidad::MILILITRO);
        $menu = (new Menu())->setUser($yo)->setSemana(new \DateTimeImmutable('2026-12-14'))->setComensales(4);
        $menu->addComida((new MenuComida())->setDia(0)->setMomento(MenuMomento::CENA)->setReceta($receta));
        $this->em->persist($receta);
        $this->em->persist($menu);
        $this->em->flush();

        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        $this->client->submit($crawler->filter('#generar-lista')->form());
        $this->client->followRedirect();

        $lista = $this->em->getRepository(ListaCompra::class)->findOneBy([], ['id' => 'DESC']);
        self::assertSame([
            'Harina Gallo' => '250 ml',
            'Huevos camperos' => '7 uds (2 × 6 uds)',
            'Leche Larsa 1 l' => '1,75 l (2 × 1 l)',
        ], $this->items($lista));
    }

    public function testModoSuperYGuardarComoProducto(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $leche = $this->producto($yo, 'Leche', Pasillo::LACTEOS);
        $leche->addEnlace((new ProductoEnlace())->setUrl('https://www.gadisline.com/leche')->setEnMiLista(true));
        $pan = $this->producto($yo, 'Pan', Pasillo::PANADERIA);
        $pan->addEnlace((new ProductoEnlace())->setUrl('https://www.gadisline.com/pan'));
        $pan->addEnlace((new ProductoEnlace())->setUrl('https://tienda.froiz.com/pan'));
        $lista = $this->lista($yo, 'Pilas');
        $lista->addItem((new ListaCompraItem())->setNombre('Leche')->setProducto($leche));
        $lista->addItem((new ListaCompraItem())->setNombre('Pan')->setProducto($pan));
        $this->em->flush();
        $this->client->loginUser($yo);

        // Sin elegir súper no hay enlaces; se ofrecen los supermercados de mis enlaces
        $crawler = $this->client->request('GET', '/lista-compra/' . $lista->getId());
        self::assertSame(['Froiz', 'Gadis'], $crawler->filter('#modo-super [data-super]')->each(fn ($a) => $a->text()));
        self::assertSelectorNotExists('.ir-tienda');

        $crawler = $this->client->click($crawler->filter('#modo-super [data-super="gadis"]')->link());
        self::assertSame(['https://www.gadisline.com/leche', 'https://www.gadisline.com/pan'], $crawler->filter('.ir-tienda')->each(fn ($a) => $a->attr('href')));
        self::assertSame('noopener noreferrer', $crawler->filter('.ir-tienda')->attr('rel'));
        self::assertSelectorTextContains('#item-' . $lista->getItems()[1]->getId() . ' .en-mi-lista', 'ya en tu lista de Gadis');
        self::assertSelectorTextContains('#resumen-super', 'De lo pendiente: 1 ya en tu lista de Gadis (revisa que esté en el carro), 1 con enlace para añadir y 1 sin enlace');

        // Un súper que no está entre mis enlaces se ignora
        $this->client->request('GET', '/lista-compra/' . $lista->getId(), ['super' => 'mercadona']);
        self::assertSelectorNotExists('.ir-tienda');

        // «Pilas» no tiene producto: guardarlo y volver a la lista en modo Gadis tras añadir el enlace
        $pilas = $lista->getItems()[0];
        $this->client->request('GET', '/lista-compra/' . $lista->getId(), ['super' => 'gadis']);
        $this->client->submit($this->client->getCrawler()->filter('#item-' . $pilas->getId() . ' .tienda form')->form());
        $this->em->clear();
        $producto = $this->em->getRepository(Producto::class)->findOneBy(['nombre' => 'Pilas']);
        self::assertResponseRedirects('/mis-productos/' . $producto->getId() . '/edit?lista=' . $lista->getId() . '&super=gadis');
        self::assertSame($producto->getId(), $this->em->getRepository(ListaCompraItem::class)->find($pilas->getId())->getProducto()->getId());

        $crawler = $this->client->followRedirect();
        $valores = $crawler->filter('#form-producto')->form()->getPhpValues();
        $valores['producto']['enlaces'] = [['url' => 'https://www.gadisline.com/pilas']];
        $this->client->request('POST', $this->client->getRequest()->getUri(), $valores);
        self::assertResponseRedirects('/lista-compra/' . $lista->getId() . '?super=gadis');
        $crawler = $this->client->followRedirect();
        self::assertSame(3, $crawler->filter('.ir-tienda')->count());

        // Lo comprado ya no necesita enlace
        $this->client->submit($crawler->filter('#item-' . $pilas->getId() . ' .form-comprado')->form());
        self::assertResponseRedirects('/lista-compra/' . $lista->getId() . '?super=gadis#item-' . $pilas->getId());
        $this->client->followRedirect();
        self::assertSelectorNotExists('#item-' . $pilas->getId() . ' .tienda');
    }

    public function testFusionarIngredientesPasaMisProductos(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $aceite = $this->crearIngrediente('Aceite');
        $aove = $this->crearIngrediente('AOVE');
        $producto = $this->producto($yo, 'Aceite Abril', ingrediente: $aove);

        static::getContainer()->get(IngredienteFusionador::class)->fusionar($aove, $aceite);

        $this->em->clear();
        self::assertSame($aceite->getId(), $this->em->getRepository(Producto::class)->find($producto->getId())->getIngrediente()->getId());
    }
}
