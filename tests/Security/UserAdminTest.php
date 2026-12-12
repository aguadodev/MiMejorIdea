<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Enum\Funcionalidad;
use App\Tests\DatabaseWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Gestión de usuarios por el administrador (/admin/usuarios).
 */
final class UserAdminTest extends DatabaseWebTestCase
{
    private function buscarUsuario(string $email): ?User
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    public function testSoloEntraElAdministrador(): void
    {
        $this->client->request('GET', '/admin/usuarios');
        self::assertResponseRedirects('/login');

        $this->client->loginUser($this->crearUsuario('ana@example.test'));
        $this->client->request('GET', '/admin/usuarios');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/dashboard');
        self::assertSelectorNotExists('#panel-administracion');
    }

    public function testListadoConFiltros(): void
    {
        $this->client->loginUser($this->crearAdmin());
        $this->crearUsuario('ana@example.test', 'ana');
        $this->crearUsuario('bea@example.test')->setEnabled(false);
        $this->crearUsuario('carla@example.test')->setIsVerified(false);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/admin/usuarios');
        self::assertResponseIsSuccessful();
        self::assertCount(4, $crawler->filter('#usuarios tbody tr'));
        self::assertSelectorTextContains('#usuarios', 'Desactivada');
        self::assertSelectorTextContains('#usuarios', 'Correo sin verificar');

        $crawler = $this->client->request('GET', '/admin/usuarios?estado=desactivados');
        self::assertCount(1, $crawler->filter('#usuarios tbody tr'));
        self::assertSelectorTextContains('#usuarios', 'bea@example.test');

        $crawler = $this->client->request('GET', '/admin/usuarios?q=ANA');
        self::assertCount(1, $crawler->filter('#usuarios tbody tr'));
        self::assertSelectorTextContains('#usuarios', 'ana');

        $crawler = $this->client->request('GET', '/admin/usuarios?estado=admin');
        self::assertCount(1, $crawler->filter('#usuarios tbody tr'));

        // Un valor manipulado se ignora
        $crawler = $this->client->request('GET', '/admin/usuarios?estado=<script>');
        self::assertResponseIsSuccessful();
        self::assertCount(4, $crawler->filter('#usuarios tbody tr'));
    }

    public function testCrearUsuarioConContraseñaCifrada(): void
    {
        $this->client->loginUser($this->crearAdmin());

        $crawler = $this->client->request('GET', '/admin/usuarios/new');
        $form = $crawler->selectButton('Crear usuario')->form([
            'user[email]' => 'nuevo@example.test',
            'user[username]' => 'nuevo',
            'user[plainPassword][first]' => 'una-clave-larga',
            'user[plainPassword][second]' => 'una-clave-larga',
        ]);
        $form['user[funcionalidades]'][0]->tick();
        $this->client->submit($form);

        $nuevo = $this->buscarUsuario('nuevo@example.test');
        self::assertNotNull($nuevo);
        self::assertResponseRedirects('/admin/usuarios/' . $nuevo->getId());
        self::assertNotSame('una-clave-larga', $nuevo->getPassword());
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($nuevo, 'una-clave-larga'));
        self::assertTrue($nuevo->isVerified());
        self::assertTrue($nuevo->isEnabled());
        self::assertFalse($nuevo->esAdmin());
        self::assertSame([Funcionalidad::COCINA], $nuevo->getFuncionalidades());

        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Usuario «nuevo» creado.');
    }

    public function testErroresAlCrear(): void
    {
        $this->client->loginUser($this->crearAdmin());
        $this->crearUsuario('ana@example.test');

        $crawler = $this->client->request('GET', '/admin/usuarios/new');
        $this->client->submit($crawler->selectButton('Crear usuario')->form([
            'user[email]' => 'ANA@example.test',
            'user[plainPassword][first]' => 'corta',
            'user[plainPassword][second]' => 'corta',
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Ya hay otro usuario con este correo electrónico.');
        self::assertSelectorTextContains('form', 'La contraseña debe tener al menos 8 caracteres.');

        $this->client->submit($crawler->selectButton('Crear usuario')->form([
            'user[email]' => 'otra@example.test',
            'user[plainPassword][first]' => 'una-clave-larga',
            'user[plainPassword][second]' => 'otra-clave-larga',
        ]));
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Las contraseñas no coinciden.');
    }

    public function testEditarOtroUsuario(): void
    {
        $this->client->loginUser($this->crearAdmin());
        $ana = $this->crearUsuario('ana@example.test');
        $hashAnterior = $ana->getPassword();

        // Sin contraseña: se conserva. Se le hace administradora.
        $crawler = $this->client->request('GET', '/admin/usuarios/' . $ana->getId() . '/edit');
        $form = $crawler->selectButton('Guardar')->form(['user[email]' => 'ana.nueva@example.test']);
        $form['user[administrador]']->tick();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/usuarios/' . $ana->getId());

        $ana = $this->buscarUsuario('ana.nueva@example.test');
        self::assertSame($hashAnterior, $ana->getPassword());
        self::assertTrue($ana->esAdmin());
        self::assertNotNull($ana->getUpdatedAt());

        // Con contraseña nueva y quitándole el rol
        $crawler = $this->client->request('GET', '/admin/usuarios/' . $ana->getId() . '/edit');
        $form = $crawler->selectButton('Guardar')->form([
            'user[plainPassword][first]' => 'otra-clave-larga',
            'user[plainPassword][second]' => 'otra-clave-larga',
        ]);
        $form['user[administrador]']->untick();
        $this->client->submit($form);

        $ana = $this->buscarUsuario('ana.nueva@example.test');
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($ana, 'otra-clave-larga'));
        self::assertFalse($ana->esAdmin());
    }

    public function testActivarYDesactivar(): void
    {
        $admin = $this->crearAdmin();
        $this->client->loginUser($admin);
        $ana = $this->crearUsuario('ana@example.test');

        $crawler = $this->client->request('GET', '/admin/usuarios/' . $ana->getId());
        $this->client->submit($crawler->filter('.form-activar')->form());
        self::assertResponseRedirects('/admin/usuarios/' . $ana->getId());
        self::assertFalse($this->buscarUsuario('ana@example.test')->isEnabled());

        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'desactivada');
        $this->client->submit($crawler->filter('.form-activar')->form());
        self::assertTrue($this->buscarUsuario('ana@example.test')->isEnabled());

        // Sin token válido no cambia
        $this->client->request('POST', '/admin/usuarios/' . $ana->getId() . '/activar', ['_token' => 'malo']);
        self::assertTrue($this->buscarUsuario('ana@example.test')->isEnabled());
    }

    public function testElAdministradorNoPuedeDesactivarseNiQuitarseElRolNiBorrarse(): void
    {
        $admin = $this->crearAdmin();
        $this->client->loginUser($admin);
        $id = $admin->getId();

        $crawler = $this->client->request('GET', '/admin/usuarios/' . $id);
        self::assertSelectorNotExists('.form-activar');
        self::assertSelectorNotExists('form[action$="/admin/usuarios/' . $id . '"]');

        // Los campos salen deshabilitados; aunque se manipulen, no se aplican
        $crawler = $this->client->request('GET', '/admin/usuarios/' . $id . '/edit');
        self::assertSelectorExists('#user_administrador[disabled]');
        self::assertSelectorExists('#user_enabled[disabled]');
        $token = $crawler->filter('#user__token')->attr('value');
        $this->client->request('POST', '/admin/usuarios/' . $id . '/edit', ['user' => [
            'email' => 'admin@example.test',
            'isVerified' => '1',
            '_token' => $token,
        ]]);
        self::assertResponseRedirects();
        $admin = $this->buscarUsuario('admin@example.test');
        self::assertTrue($admin->esAdmin());
        self::assertTrue($admin->isEnabled());

        // Botones forzados a mano
        $this->client->request('POST', '/admin/usuarios/' . $id . '/activar', ['_token' => 'da-igual']);
        $this->client->request('POST', '/admin/usuarios/' . $id, ['_token' => 'da-igual']);
        $admin = $this->buscarUsuario('admin@example.test');
        self::assertNotNull($admin);
        self::assertTrue($admin->isEnabled());
    }

    public function testCambiarSuPropiaContraseñaNoCierraLaSesion(): void
    {
        $admin = $this->crearAdmin();
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/usuarios/' . $admin->getId() . '/edit');
        $this->client->submit($crawler->selectButton('Guardar')->form([
            'user[plainPassword][first]' => 'mi-clave-nueva',
            'user[plainPassword][second]' => 'mi-clave-nueva',
        ]));
        self::assertResponseRedirects();

        $this->client->request('GET', '/admin/usuarios');
        self::assertResponseIsSuccessful();
    }

    public function testSoloSeBorranUsuariosSinContenido(): void
    {
        $this->client->loginUser($this->crearAdmin());
        $conContenido = $this->crearUsuario('ana@example.test');
        $this->crearLocalizacion($conContenido);
        $sinContenido = $this->crearUsuario('bea@example.test');

        $this->client->request('GET', '/admin/usuarios/' . $conContenido->getId());
        self::assertSelectorTextContains('#usuario-contenido', '1 ubicación');
        self::assertSelectorNotExists('form[action$="/admin/usuarios/' . $conContenido->getId() . '"]');

        $this->client->request('POST', '/admin/usuarios/' . $conContenido->getId(), ['_token' => 'da-igual']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'tiene contenido');
        self::assertNotNull($this->buscarUsuario('ana@example.test'));

        $crawler = $this->client->request('GET', '/admin/usuarios/' . $sinContenido->getId());
        $this->client->submit($crawler->filter('form[action$="/admin/usuarios/' . $sinContenido->getId() . '"]')->form());
        self::assertResponseRedirects('/admin/usuarios');
        self::assertNull($this->buscarUsuario('bea@example.test'));
    }

    public function testDesactivarCierraLaSesionAbierta(): void
    {
        $ana = $this->crearUsuario('ana@example.test');
        $this->client->loginUser($ana);
        $this->client->request('GET', '/dashboard');
        self::assertResponseIsSuccessful();

        // El administrador la desactiva mientras tiene la sesión abierta
        $ana->setEnabled(false);
        $this->em->flush();

        $this->client->request('GET', '/dashboard');
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'Tu cuenta está desactivada');

        $this->client->request('GET', '/dashboard');
        self::assertResponseRedirects('/login');
    }

    public function testElPanelEnlazaLaGestion(): void
    {
        $this->client->loginUser($this->crearAdmin());
        $this->crearUsuario('bea@example.test')->setEnabled(false);
        $this->em->flush();

        $this->client->request('GET', '/dashboard');
        self::assertSelectorExists('#panel-administracion a[href="/admin/usuarios"]');
        self::assertSelectorTextContains('#panel-administracion', '1 desactivado');
    }
}
