<?php

namespace App\Tests\Cocina;

use App\Entity\Menu;
use App\Entity\MenuComida;
use App\Entity\Receta;
use App\Entity\User;
use App\Enum\MenuMomento;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Fase 4: menús semanales.
 */
final class MenuTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    private function crearMenu(User $user, string $fecha = '2026-12-14', int $comensales = 2): Menu
    {
        $menu = (new Menu())->setUser($user)->setSemana(new \DateTimeImmutable($fecha))->setComensales($comensales);
        $this->em->persist($menu);
        $this->em->flush();

        return $menu;
    }

    private function anadir(Menu $menu, int $dia, MenuMomento $momento, Receta|string $que, ?int $raciones = null): MenuComida
    {
        $comida = (new MenuComida())->setDia($dia)->setMomento($momento)->setRaciones($raciones);
        \is_string($que) ? $comida->setTitulo($que) : $comida->setReceta($que);
        $menu->addComida($comida);
        $this->em->flush();

        return $comida;
    }

    /** @return string[] títulos de un hueco de la cuadrícula */
    private function hueco(\Symfony\Component\DomCrawler\Crawler $crawler, int $dia, MenuMomento $momento): array
    {
        return $crawler->filter(sprintf('#menu-cuadricula td[data-dia="%d"][data-momento="%s"] .comida .titulo', $dia, $momento->value))
            ->each(fn ($n) => trim(preg_replace('/\s+/', ' ', $n->text())));
    }

    public function testHayQueIniciarSesion(): void
    {
        $this->client->request('GET', '/menu');
        self::assertResponseRedirects('/login');
    }

    public function testEstaSemanaCreaElMenuYLuegoLoAbre(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->client->loginUser($yo);
        $lunes = Menu::lunesDe(new \DateTimeImmutable())->format('Y-m-d');

        $this->client->request('GET', '/menu/semana');
        self::assertResponseRedirects('/menu/new?semana=' . $lunes);
        $crawler = $this->client->followRedirect();
        self::assertSame($lunes, $crawler->filter('#menu_semana')->attr('value'));

        $this->client->submit($crawler->selectButton('Crear el menú')->form(['menu[comensales]' => 3]));
        $menu = $this->em->getRepository(Menu::class)->findOneBy(['user' => $yo]);
        self::assertResponseRedirects('/menu/' . $menu->getId());
        self::assertSame(3, $menu->getComensales());

        $this->client->request('GET', '/menu/semana');
        self::assertResponseRedirects('/menu/' . $menu->getId());

        // Las fechas imposibles no se aceptan
        $this->client->request('GET', '/menu/semana/2026-02-30');
        self::assertResponseStatusCodeSame(404);
    }

    public function testLaSemanaEmpiezaEnLunesYNoSeRepite(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $this->client->loginUser($yo);

        // Miércoles 16/12/2026 → semana del lunes 14
        $crawler = $this->client->request('GET', '/menu/new');
        $this->client->submit($crawler->selectButton('Crear el menú')->form(['menu[semana]' => '2026-12-16', 'menu[comensales]' => 2]));
        $menu = $this->em->getRepository(Menu::class)->findOneBy(['user' => $yo]);
        self::assertSame('2026-12-14', $menu->getSemana()->format('Y-m-d'));
        self::assertSame('Semana del 14 al 20/12/2026', $menu->getNombre());

        $crawler = $this->client->request('GET', '/menu/new');
        $this->client->submit($crawler->selectButton('Crear el menú')->form(['menu[semana]' => '2026-12-20', 'menu[comensales]' => 2]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Ya tienes un menú para esa semana.');

        // Otro usuario sí puede tener la misma semana
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $crawler = $this->client->request('GET', '/menu/new');
        $this->client->submit($crawler->selectButton('Crear el menú')->form(['menu[semana]' => '2026-12-14', 'menu[comensales]' => 2]));
        self::assertResponseRedirects();
    }

    public function testAnadirYQuitarComidas(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $tortilla = $this->crearReceta($otro, 'Tortilla', Visibilidad::COMPARTIDO);
        $secreta = $this->crearReceta($otro, 'Receta secreta', Visibilidad::PRIVADO);
        $menu = $this->crearMenu($yo);
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        self::assertResponseIsSuccessful();
        // Solo las recetas que veo
        self::assertCount(1, $crawler->filter('#menu_comida_receta option:contains("Tortilla")'));
        self::assertCount(0, $crawler->filter('#menu_comida_receta option:contains("Receta secreta")'));

        $this->client->submit($crawler->selectButton('Añadir')->form([
            'menu_comida[dia]' => 0, 'menu_comida[momento]' => 'cena', 'menu_comida[receta]' => $tortilla->getId(), 'menu_comida[raciones]' => 4,
        ]));
        self::assertResponseRedirects('/menu/' . $menu->getId() . '#dia-0');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Añadido: Tortilla, lunes cena.');
        self::assertSame(['Tortilla 4'], $this->hueco($crawler, 0, MenuMomento::CENA));

        // Texto libre
        $this->client->submit($crawler->selectButton('Añadir')->form([
            'menu_comida[dia]' => 5, 'menu_comida[momento]' => 'comida', 'menu_comida[titulo]' => 'Comer fuera',
        ]));
        $crawler = $this->client->followRedirect();
        self::assertSame(['Comer fuera'], $this->hueco($crawler, 5, MenuMomento::COMIDA));

        // Ni receta ni texto
        $this->client->submit($crawler->selectButton('Añadir')->form(['menu_comida[dia]' => 1]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#anadir-comida', 'Elige una receta o escribe qué vais a comer.');

        // Una receta privada de otro, metida a mano en el formulario
        $form = $crawler->selectButton('Añadir')->form();
        $form->disableValidation();
        $this->client->submit($form, ['menu_comida[receta]' => $secreta->getId()]);
        self::assertResponseStatusCodeSame(422);
        $this->em->clear();
        self::assertCount(2, $this->em->getRepository(Menu::class)->find($menu->getId())->getComidas());

        // Quitar
        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        $this->client->submit($crawler->filter('#menu-cuadricula td[data-dia="0"][data-momento="cena"] form')->form());
        $crawler = $this->client->followRedirect();
        self::assertSame([], $this->hueco($crawler, 0, MenuMomento::CENA));
    }

    public function testUnMenuVacioNoDaLista(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $menu = $this->crearMenu($yo);
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        self::assertSelectorExists('#generar-lista[disabled]');
        $this->client->submit($crawler->filter('#generar-lista')->form());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-warning', 'El menú está vacío');
        self::assertSame(0, $this->em->getRepository(\App\Entity\ListaCompra::class)->count([]));
    }

    public function testSoloLoVeSuPropietario(): void
    {
        $menu = $this->crearMenu($this->crearUsuario('yo@example.test'));

        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        $this->client->request('GET', '/menu/' . $menu->getId());
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/menu/' . $menu->getId() . '/comida', ['menu_comida' => ['dia' => 0, 'momento' => 'cena', 'titulo' => 'x']]);
        self::assertResponseStatusCodeSame(403);

        // Tampoco el administrador: los menús son privados
        $this->client->loginUser($this->crearAdmin());
        $this->client->request('GET', '/menu/' . $menu->getId());
        self::assertResponseStatusCodeSame(403);
    }

    public function testCopiarLaSemanaAnterior(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $lentejas = $this->crearReceta($yo, 'Lentejas');
        $anterior = $this->crearMenu($yo, '2026-12-07');
        $this->anadir($anterior, 2, MenuMomento::COMIDA, $lentejas, 6);
        $this->anadir($anterior, 4, MenuMomento::CENA, 'Pizza');
        $menu = $this->crearMenu($yo, '2026-12-14');
        $this->anadir($menu, 0, MenuMomento::DESAYUNO, 'Se sustituye');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        $this->client->submit($crawler->filter('#copiar-anterior')->form());
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Copiadas 2 comidas de la semana anterior.');
        self::assertSame(['Lentejas 6'], $this->hueco($crawler, 2, MenuMomento::COMIDA));
        self::assertSame(['Pizza'], $this->hueco($crawler, 4, MenuMomento::CENA));
        self::assertSame([], $this->hueco($crawler, 0, MenuMomento::DESAYUNO));
        // El de la semana anterior sigue igual
        $this->em->clear();
        self::assertCount(2, $this->em->getRepository(Menu::class)->find($anterior->getId())->getComidas());

        // Sin semana anterior
        $primero = $this->crearMenu($this->em->find(User::class, $yo->getId()), '2026-11-30');
        $crawler = $this->client->request('GET', '/menu/' . $primero->getId());
        $this->client->submit($crawler->filter('#copiar-anterior')->form());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-warning', 'La semana anterior no tiene menú');
    }

    public function testUnaRecetaBorradaSigueEnElMenu(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $autor = $this->crearUsuario('autor@example.test');
        $receta = $this->crearReceta($autor, 'Pollo al horno', Visibilidad::COMPARTIDO);
        $menu = $this->crearMenu($yo);
        $this->anadir($menu, 3, MenuMomento::COMIDA, $receta);

        $this->client->loginUser($autor);
        $crawler = $this->client->request('GET', '/receta/' . $receta->getId());
        $this->client->submit($crawler->filter('form[action="/receta/' . $receta->getId() . '"]')->form());
        self::assertResponseRedirects();

        $this->client->loginUser($yo);
        $crawler = $this->client->request('GET', '/menu/' . $menu->getId());
        self::assertSame(['Pollo al horno'], $this->hueco($crawler, 3, MenuMomento::COMIDA));
        self::assertCount(1, $crawler->filter('#menu-cuadricula .text-decoration-line-through'));
    }

    public function testAnadirAlMenuDesdeLaFicha(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $receta = $this->crearReceta($yo, 'Crema de calabaza');
        $this->client->loginUser($yo);

        $crawler = $this->client->request('GET', '/receta/' . $receta->getId());
        $this->client->click($crawler->selectLink('Añadir al menú')->link());
        self::assertResponseRedirects();
        self::assertStringContainsString('receta=' . $receta->getId(), $this->client->getResponse()->headers->get('Location'));

        // Sin menú: se crea y se vuelve con la receta elegida
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Crear el menú')->form());
        $crawler = $this->client->followRedirect();
        self::assertSame((string) $receta->getId(), $crawler->filter('#menu_comida_receta option[selected]')->attr('value'));
    }

    public function testEnlacesDelPanelYDelMenuLateral(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $yo->setFuncionalidades([\App\Enum\Funcionalidad::COCINA]);
        $this->em->flush();
        $this->client->loginUser($yo);

        $this->client->request('GET', '/dashboard');
        self::assertSelectorTextContains('#panel-menu', 'Sin menú esta semana');
        self::assertSelectorExists('.sidebar a[href="/menu/semana"]');

        $menu = $this->crearMenu($yo, (new \DateTimeImmutable())->format('Y-m-d'));
        $this->anadir($menu, 0, MenuMomento::CENA, 'Sopa');
        $this->client->request('GET', '/dashboard');
        self::assertSelectorTextContains('#panel-menu', 'Menú de esta semana: 1 comida');
    }
}
