<?php

namespace App\Tests\Cocina;

use App\Entity\Ingrediente;
use App\Entity\Receta;
use App\Entity\RecetaIngrediente;
use App\Entity\User;
use App\Enum\Visibilidad;
use App\Tests\DatabaseWebTestCase;

/**
 * Cocina, fase 2 (doc/COCINA.md): catálogo de ingredientes, permisos,
 * fusión de duplicados y borrado.
 */
final class IngredienteControllerTest extends DatabaseWebTestCase
{
    use CocinaTrait;

    // --------------------------------------------------------------- listado

    public function testListadoCuentaSoloLasRecetasVisibles(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $this->crearReceta($autor, 'Pública', Visibilidad::PUBLICO, ingredientes: ['Tomate' => '100', 'Sal' => null]);
        $this->crearReceta($autor, 'Registrados', Visibilidad::COMPARTIDO, ingredientes: ['Tomate' => '50']);
        $this->crearReceta($autor, 'Privada', ingredientes: ['Tomate' => '20', 'Azafrán' => null]);

        // Anónimo: solo la pública
        self::assertSame(['Azafrán' => 0, 'Sal' => 1, 'Tomate' => 1], $this->listado());
        self::assertSelectorNotExists('a[href="/ingrediente/new"]');
        self::assertSelectorNotExists('a[href="/ingrediente/duplicados"]');

        // Otro usuario registrado: pública y compartida
        $this->client->loginUser($this->crearUsuario('otro@example.test'));
        self::assertSame(['Azafrán' => 0, 'Sal' => 1, 'Tomate' => 2], $this->listado());
        self::assertSelectorExists('a[href="/ingrediente/new"]');
        self::assertSelectorNotExists('.btn[title="Editar"]');

        // El autor: también su privada
        $this->client->loginUser($autor);
        self::assertSame(['Azafrán' => 1, 'Sal' => 1, 'Tomate' => 3], $this->listado());
    }

    public function testFiltrosYOrdenDelListado(): void
    {
        $user = $this->crearUsuario('yo@example.test');
        $this->crearReceta($user, 'Una', ingredientes: ['Tomate' => '1', 'Tomate cherry' => '1']);
        $this->crearReceta($user, 'Otra', ingredientes: ['Tomate' => '1']);
        $this->crearIngrediente('Comino');
        $this->client->loginUser($user);

        self::assertSame(['Tomate', 'Tomate cherry'], array_keys($this->listado(['q' => '  TOMATE '])));
        self::assertSame(['Comino'], array_keys($this->listado(['uso' => 'sin'])));
        self::assertSame(['Tomate', 'Tomate cherry'], array_keys($this->listado(['uso' => 'con'])));
        self::assertSame(['Tomate', 'Tomate cherry', 'Comino'], array_keys($this->listado(['orden' => 'recetas', 'direccion' => 'desc'])));
        self::assertSame(['Tomate cherry', 'Tomate', 'Comino'], array_keys($this->listado(['orden' => 'nombre', 'direccion' => 'desc'])));

        // Parámetros manipulados: se ignoran
        self::assertSame(['Comino', 'Tomate', 'Tomate cherry'], array_keys($this->listado(['orden' => 'id; DROP', 'uso' => 'x'])));
    }

    public function testFichaMuestraSoloLasRecetasVisiblesYAvisaAlAdmin(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $publica = $this->crearReceta($autor, 'Gazpacho', Visibilidad::PUBLICO, ingredientes: ['Tomate' => '1000']);
        $this->crearReceta($autor, 'Salsa secreta', ingredientes: ['Tomate' => '300']);
        $tomate = $this->buscarIngrediente('Tomate');

        $crawler = $this->client->request('GET', '/ingrediente/' . $tomate->getId());
        self::assertResponseIsSuccessful();
        self::assertSame(['Gazpacho'], $crawler->filter('#ingrediente-recetas a')->each(fn ($a) => $a->text()));
        self::assertSelectorTextContains('#ingrediente-recetas', '1.000 g');
        self::assertSelectorTextNotContains('#ingrediente-recetas', 'privadas');

        $this->client->loginUser($this->crearAdmin());
        $this->client->request('GET', '/ingrediente/' . $tomate->getId());
        self::assertSelectorTextNotContains('#ingrediente-recetas', 'Salsa secreta');
        self::assertSelectorTextContains('#ingrediente-recetas', 'Además lo usan 1 receta(s) privadas');
        // En uso: se puede editar y fusionar, pero no se ofrece borrar
        self::assertSelectorExists('a[href="/ingrediente/' . $tomate->getId() . '/edit"]');
        self::assertSelectorNotExists('form[action="/ingrediente/' . $tomate->getId() . '"]');
        self::assertNotNull($publica->getId());
    }

    // -------------------------------------------------------------- permisos

    public function testCualquierUsuarioCreaPeroSoloElAdminEditaFusionaYBorra(): void
    {
        $sal = $this->crearIngrediente('Sal');
        $id = $sal->getId();

        $this->client->request('GET', '/ingrediente/new');
        self::assertResponseRedirects('/login');

        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/ingrediente/new');
        self::assertResponseIsSuccessful();

        foreach (['/edit', '/fusionar'] as $sufijo) {
            $this->client->request('GET', '/ingrediente/' . $id . $sufijo);
            self::assertResponseStatusCodeSame(403, $sufijo);
        }
        $this->client->request('GET', '/ingrediente/duplicados');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/ingrediente/' . $id, ['_token' => 'x']);
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->crearAdmin());
        foreach (['/edit', '/fusionar'] as $sufijo) {
            $this->client->request('GET', '/ingrediente/' . $id . $sufijo);
            self::assertResponseIsSuccessful($sufijo);
        }
        $this->client->request('GET', '/ingrediente/duplicados');
        self::assertResponseIsSuccessful();
    }

    public function testCrearNormalizaElNombreYNoAdmiteDuplicadosPorMayusculas(): void
    {
        $this->crearIngrediente('Tomate');
        $this->client->loginUser($this->crearUsuario('yo@example.test'));

        $this->client->request('GET', '/ingrediente/new');
        $this->client->submitForm('Añadir', ['ingrediente[nombre]' => '  tomate ']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback, .form-error-message', 'Ya existe el ingrediente «Tomate».');

        $this->client->submitForm('Añadir', ['ingrediente[nombre]' => "  Pimentón   de  la Vera ", 'ingrediente[notas]' => 'Dulce o picante']);
        $nuevo = $this->buscarIngrediente('Pimentón de la Vera');
        self::assertResponseRedirects('/ingrediente/' . $nuevo->getId());
        self::assertSame('Dulce o picante', $nuevo->getNotas());
    }

    public function testAdminRenombraSinChocarConOtro(): void
    {
        $this->crearIngrediente('Tomate');
        $queso = $this->crearIngrediente('Queso gratinar');
        $this->client->loginUser($this->crearAdmin());

        $this->client->request('GET', '/ingrediente/' . $queso->getId() . '/edit');
        $this->client->submitForm('Guardar', ['ingrediente[nombre]' => 'TOMATE']);
        self::assertResponseStatusCodeSame(422);

        // Cambiar solo mayúsculas del propio nombre sí se puede
        $this->client->submitForm('Guardar', ['ingrediente[nombre]' => 'Queso para gratinar']);
        self::assertResponseRedirects('/ingrediente/' . $queso->getId());
        $this->em->clear();
        self::assertSame('Queso para gratinar', $this->em->find(Ingrediente::class, $queso->getId())->getNombre());
    }

    public function testElNombreSeEscapaEnLosMensajes(): void
    {
        $this->client->loginUser($this->crearUsuario('yo@example.test'));
        $this->client->request('GET', '/ingrediente/new');
        $this->client->submitForm('Añadir', ['ingrediente[nombre]' => '<img src=x onerror=alert(1)>']);
        $this->client->followRedirect();

        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('<img src=x', $html);
        self::assertSelectorTextContains('.alert-success', 'Ingrediente «<img src=x onerror=alert(1)>» añadido.');
    }

    // ---------------------------------------------------------------- borrar

    public function testAdminBorraIngredienteSinUsoPeroNoUnoEnUso(): void
    {
        $user = $this->crearUsuario('autor@example.test');
        $this->crearReceta($user, 'Con harina', ingredientes: ['Harina' => '100']);
        $harina = $this->buscarIngrediente('Harina');
        $comino = $this->crearIngrediente('Comino');
        $this->client->loginUser($this->crearAdmin());

        // Token incorrecto: no se borra
        $this->client->request('POST', '/ingrediente/' . $comino->getId(), ['_token' => 'falso']);
        self::assertResponseRedirects('/ingrediente/' . $comino->getId());

        // En uso: no se borra
        $crawler = $this->client->request('GET', '/ingrediente/' . $comino->getId());
        $token = $crawler->filter('form[action="/ingrediente/' . $comino->getId() . '"] input[name="_token"]')->attr('value');
        $this->client->request('POST', '/ingrediente/' . $harina->getId(), ['_token' => 'da-igual']);
        self::assertResponseRedirects('/ingrediente/' . $harina->getId());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'lo usan 1 receta(s)');

        // Sin uso: se borra
        $this->client->request('POST', '/ingrediente/' . $comino->getId(), ['_token' => $token]);
        self::assertResponseRedirects('/ingrediente');

        $this->em->clear();
        self::assertNotNull($this->em->find(Ingrediente::class, $harina->getId()));
        self::assertNull($this->em->find(Ingrediente::class, $comino->getId()));
    }

    // -------------------------------------------------------------- fusionar

    public function testFusionarPasaLasRecetasAlDestinoYBorraElOrigen(): void
    {
        $autor = $this->crearUsuario('autor@example.test');
        $otro = $this->crearUsuario('otro@example.test');
        $gratinado = $this->crearReceta($autor, 'Gratinado', ingredientes: ['Queso gratinar' => '100', 'Patata' => '500']);
        $pizza = $this->crearReceta($otro, 'Pizza', ingredientes: ['Queso para gratinar' => '200', 'Queso gratinar' => '50']);
        // buscarIngrediente() vacía el EntityManager: el origen se modifica al final
        $destino = $this->buscarIngrediente('Queso para gratinar');
        $origen = $this->buscarIngrediente('Queso gratinar');
        $origen->setNotas('Mozzarella o emmental');
        $this->em->flush();
        $this->client->loginUser($this->crearAdmin());

        // El destino llega preseleccionado desde la página de duplicados
        $crawler = $this->client->request('GET', '/ingrediente/' . $origen->getId() . '/fusionar?destino=' . $destino->getId());
        self::assertResponseIsSuccessful();
        self::assertSame((string) $destino->getId(), $crawler->filter('#ingrediente_fusion_destino option[selected]')->attr('value'));
        // No se ofrece fusionarlo consigo mismo
        self::assertCount(0, $crawler->filter('#ingrediente_fusion_destino option[value="' . $origen->getId() . '"]'));

        $this->client->submitForm('Fusionar y borrar «Queso gratinar»');
        self::assertResponseRedirects('/ingrediente/' . $destino->getId());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', '«Queso gratinar» fusionado en «Queso para gratinar»: 2 línea(s)');

        $this->em->clear();
        self::assertNull($this->em->find(Ingrediente::class, $origen->getId()));
        $destino = $this->em->find(Ingrediente::class, $destino->getId());
        self::assertStringContainsString('(De «Queso gratinar») Mozzarella o emmental', (string) $destino->getNotas());

        // Las cantidades se conservan; la pizza mantiene sus dos líneas
        self::assertSame(['Queso para gratinar 100', 'Patata 500'], $this->lineas($gratinado->getId()));
        self::assertSame(['Queso para gratinar 200', 'Queso para gratinar 50'], $this->lineas($pizza->getId()));
    }

    public function testFusionarRechazaDestinosNoValidos(): void
    {
        $sal = $this->crearIngrediente('Sal');
        $this->client->loginUser($this->crearAdmin());

        $crawler = $this->client->request('GET', '/ingrediente/' . $sal->getId() . '/fusionar');
        $token = $crawler->filter('#ingrediente_fusion__token')->attr('value');

        foreach (['', (string) $sal->getId(), '999'] as $destino) {
            $this->client->request('POST', '/ingrediente/' . $sal->getId() . '/fusionar', [
                'ingrediente_fusion' => ['destino' => $destino, '_token' => $token],
            ]);
            self::assertResponseStatusCodeSame(422, 'destino=' . $destino);
        }

        $this->em->clear();
        self::assertNotNull($this->em->find(Ingrediente::class, $sal->getId()));
    }

    public function testPaginaDeDuplicadosEnlazaConLaFusion(): void
    {
        $a = $this->crearIngrediente('Queso gratinar');
        $b = $this->crearIngrediente('Queso para gratinar');
        $this->crearIngrediente('Lentejas');
        $this->client->loginUser($this->crearAdmin());

        $crawler = $this->client->request('GET', '/ingrediente/duplicados');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('#duplicados tbody tr'));
        self::assertSelectorExists(sprintf('a[href="/ingrediente/%d/fusionar?destino=%d"]', $a->getId(), $b->getId()));
        self::assertSelectorExists(sprintf('a[href="/ingrediente/%d/fusionar?destino=%d"]', $b->getId(), $a->getId()));
    }

    // --------------------------------------------------------------- helpers

    private function crearAdmin(): User
    {
        $admin = $this->crearUsuario('admin@example.test', 'admin');
        $admin->setRoles(['ROLE_ADMIN']);
        $this->em->flush();

        return $admin;
    }

    private function buscarIngrediente(string $nombre): Ingrediente
    {
        $this->em->clear();
        $ingrediente = $this->em->getRepository(Ingrediente::class)->findOneBy(['nombre' => $nombre]);
        self::assertNotNull($ingrediente, $nombre);

        return $ingrediente;
    }

    /**
     * Listado de ingredientes como [nombre => recetas], en el orden mostrado.
     *
     * @return array<string, int>
     */
    private function listado(array $query = []): array
    {
        $crawler = $this->client->request('GET', '/ingrediente', $query);
        self::assertResponseIsSuccessful();

        $filas = [];
        $crawler->filter('#ingredientes tbody tr')->each(function ($tr) use (&$filas): void {
            if ($tr->filter('td')->count() > 1) {
                $filas[$tr->filter('td')->eq(0)->text()] = (int) $tr->filter('td')->eq(1)->text();
            }
        });

        return $filas;
    }

    /**
     * @return string[] "Ingrediente cantidad" de cada línea de la receta, en orden
     */
    private function lineas(int $recetaId): array
    {
        $this->em->clear();
        $receta = $this->em->find(Receta::class, $recetaId);

        return array_map(
            fn (RecetaIngrediente $l) => $l->getIngrediente()->getNombre() . ' ' . $l->getCantidadNumero(),
            $receta->getLineas()->toArray()
        );
    }
}
