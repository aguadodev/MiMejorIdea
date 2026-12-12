<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Enum\RecetaTipo;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Fase 3: «¿Qué cocino?» con lo que tengo en casa, y básicos de despensa.
 */
final class QueCocinoTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    private function id(string $nombre): int
    {
        return $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => $nombre])->getId();
    }

    /** @return array<string, string> título => texto de lo que falta */
    private function resultados(array $query): array
    {
        $crawler = $this->client->request('GET', '/receta/que-cocino', $query);
        self::assertResponseIsSuccessful();

        $filas = [];
        $crawler->filter('#que-cocino-resultados .resultado')->each(function ($tarjeta) use (&$filas): void {
            $filas[$tarjeta->filter('.card-title')->text()] = $tarjeta->filter('.faltan')->text();
        });

        return $filas;
    }

    private function crearRecetario(): void
    {
        $yo = $this->crearUsuario('yo@example.test');
        $pub = Visibilidad::PUBLICO;
        $this->crearReceta($yo, 'Tortilla', $pub, RecetaTipo::PRINCIPAL, preparacion: 30, ingredientes: ['Huevos' => '6', 'Patatas' => '500', 'Cebolla' => '100', 'AOVE' => '50', 'Sal' => null]);
        $this->crearReceta($yo, 'Huevos fritos', $pub, RecetaTipo::PRINCIPAL, preparacion: 5, ingredientes: ['Huevos' => '2', 'AOVE' => '50']);
        $this->crearReceta($yo, 'Crema de puerros', $pub, RecetaTipo::ENTRANTE, preparacion: 40, ingredientes: ['Puerro' => '400', 'Patatas' => '200', 'Nata' => '100']);
        $this->crearReceta($yo, 'Lentejas', $pub, RecetaTipo::PRINCIPAL, preparacion: 60, ingredientes: ['Lentejas' => '300']);
        $this->crearReceta($yo, 'Privada con huevos', Visibilidad::PRIVADO, ingredientes: ['Huevos' => '1']);

        foreach (['AOVE', 'Sal'] as $basico) {
            $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => $basico])->setBasico(true);
        }
        $this->em->flush();
    }

    public function testSinIngredientesNoBusca(): void
    {
        $this->crearRecetario();
        $this->client->request('GET', '/receta/que-cocino');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-info', 'Elige al menos un ingrediente');
        self::assertSelectorNotExists('#que-cocino-resultados');
    }

    public function testOrdenaPorLoQueFaltaYDiceQueFalta(): void
    {
        $this->crearRecetario();

        // Visitante: solo recetas públicas. Los básicos (AOVE, sal) se dan por tenidos.
        $filas = $this->resultados(['tengo' => [$this->id('Huevos'), $this->id('Patatas')]]);

        self::assertSame(['Huevos fritos', 'Tortilla', 'Crema de puerros'], array_keys($filas));
        self::assertStringContainsString('¡Lo tienes todo!', $filas['Huevos fritos']);
        self::assertSame('Te falta 1: Cebolla', $filas['Tortilla']);
        // En el orden de la receta
        self::assertSame('Te faltan 2: Puerro y Nata', $filas['Crema de puerros']);
        self::assertSelectorTextContains('#que-cocino-resultados', 'Tienes 2 de 3');
        self::assertSelectorTextContains('#que-cocino-resultados', 'Básicos de despensa: AOVE y Sal');
    }

    public function testContarBasicosYLimitarLoQueFalta(): void
    {
        $this->crearRecetario();
        $tengo = [$this->id('Huevos'), $this->id('Patatas')];

        $filas = $this->resultados(['tengo' => $tengo, 'basicos' => '1']);
        self::assertSame('Te falta 1: AOVE', $filas['Huevos fritos']);
        self::assertSame('Te faltan 3: Cebolla, AOVE y Sal', $filas['Tortilla']);

        self::assertSame(['Huevos fritos'], array_keys($this->resultados(['tengo' => $tengo, 'faltan' => '0'])));
        self::assertSame(['Huevos fritos', 'Tortilla'], array_keys($this->resultados(['tengo' => $tengo, 'faltan' => '1'])));
        self::assertSame(['Crema de puerros'], array_keys($this->resultados(['tengo' => $tengo, 'tipo' => 'entrante'])));
        self::assertSame(['Huevos fritos', 'Tortilla'], array_keys($this->resultados(['tengo' => $tengo, 'tiempoMax' => '30'])));
    }

    public function testRespetaLaVisibilidad(): void
    {
        $this->crearRecetario();
        $huevos = $this->id('Huevos');

        self::assertArrayNotHasKey('Privada con huevos', $this->resultados(['tengo' => [$huevos]]));

        $this->client->loginUser($this->em->getRepository(\App\Entity\User::class)->findOneBy(['email' => 'yo@example.test']));
        self::assertArrayHasKey('Privada con huevos', $this->resultados(['tengo' => [$huevos]]));

        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        self::assertArrayNotHasKey('Privada con huevos', $this->resultados(['tengo' => [$huevos]]));
    }

    public function testParametrosManipuladosSeIgnoran(): void
    {
        $this->crearRecetario();

        $crawler = $this->client->request('GET', '/receta/que-cocino', [
            'tengo' => [(string) $this->id('Huevos'), '99999', '<script>'],
            'faltan' => '-5',
            'tipo' => 'veneno',
            'tiempoMax' => ['x'],
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.is-invalid');
        // De «tengo» solo se descartan los valores que no valen; lo demás se ignora
        self::assertCount(2, $crawler->filter('#que-cocino-resultados .resultado')); // Tortilla y Huevos fritos
        self::assertSame([(string) $this->id('Huevos')], $crawler->filter('#tengo option[selected]')->extract(['value']));
    }

    public function testSoloElAdministradorMarcaLosBasicos(): void
    {
        $this->crearIngrediente('Pimienta');
        $id = $this->id('Pimienta');

        // Alta de cualquier usuario: sin la casilla
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/ingrediente/new');
        self::assertSelectorNotExists('#ingrediente_basico');

        $this->client->loginUser($this->crearAdmin());
        $crawler = $this->client->request('GET', '/ingrediente/' . $id . '/edit');
        $form = $crawler->selectButton('Guardar')->form();
        $form['ingrediente[basico]']->tick();
        $this->client->submit($form);

        $this->em->clear();
        self::assertTrue($this->em->getRepository(Ingrediente::class)->find($id)->isBasico());

        $this->client->request('GET', '/ingrediente');
        self::assertSelectorTextContains('#ingredientes', 'Básico');
    }

    public function testEnlaces(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/receta');
        self::assertSelectorExists('a[href="/receta/que-cocino"]');
    }
}
