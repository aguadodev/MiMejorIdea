<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Tests\DatabaseWebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tras iniciar sesión se va al panel de control, salvo que el login lo
 * provocara una página protegida: entonces se vuelve a ella.
 */
final class LoginRedirectTest extends DatabaseWebTestCase
{
    private function crearUsuarioConClave(): User
    {
        $user = $this->crearUsuario('ana@example.test');
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, 'clave-de-prueba'));
        $this->em->flush();

        return $user;
    }

    private function enviarLogin(string $clave = 'clave-de-prueba'): void
    {
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form')->form([
            '_username' => 'ana@example.test',
            '_password' => $clave,
        ]);
        // El token CSRF del login es "stateless" (doble envío): simulamos lo que hace el JS
        $token = 'tokenDePruebaDeTreintaYDosCaracteres';
        $form['_csrf_token'] = $token;
        $this->client->getCookieJar()->set(new Cookie('csrf-token_' . $token, 'csrf-token'));
        $this->client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
    }

    public function testSinDestinoPrevioVaAlPanelDeControl(): void
    {
        $this->crearUsuarioConClave();
        $this->enviarLogin();

        self::assertResponseRedirects('http://localhost/dashboard');
    }

    public function testSiVeniaDeUnaPaginaProtegidaVuelveAElla(): void
    {
        $this->crearUsuarioConClave();
        $this->client->request('GET', '/receta/new');
        self::assertResponseRedirects('/login');

        $this->enviarLogin();

        self::assertResponseRedirects('http://localhost/receta/new');
    }

    public function testCuentaDesactivadaOSinVerificar(): void
    {
        $user = $this->crearUsuarioConClave();
        $user->setEnabled(false);
        $this->em->flush();

        // Con la contraseña mal no se revela nada del estado de la cuenta
        $this->enviarLogin('otra-clave');
        $this->client->followRedirect();
        self::assertSelectorTextNotContains('form', 'desactivada');

        // Con la contraseña bien, el motivo concreto
        $this->enviarLogin();
        self::assertResponseRedirects('http://localhost/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('form', 'Tu cuenta está desactivada');

        $user = $this->em->getRepository(User::class)->find($user->getId());
        $user->setEnabled(true);
        $user->setIsVerified(false);
        $this->em->flush();

        $this->enviarLogin();
        $this->client->followRedirect();
        self::assertSelectorTextContains('form', 'Todavía no has verificado tu correo');
    }
}
