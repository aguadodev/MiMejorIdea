<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Tests\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CrearAdminCommandTest extends DatabaseWebTestCase
{
    private function tester(): CommandTester
    {
        return new CommandTester((new Application(self::$kernel))->find('app:crear-admin'));
    }

    private function buscar(string $email): ?User
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    private function claveValida(User $user, string $clave): bool
    {
        return static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, $clave);
    }

    public function testCreaUnAdministradorNuevo(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['clave-segura-1', 'clave-segura-1']);

        $tester->execute(['email' => 'jefa@example.test', '--username' => 'jefa']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Administrador «jefa» creado', $tester->getDisplay());
        self::assertStringNotContainsString('clave-segura-1', $tester->getDisplay());

        $user = $this->buscar('jefa@example.test');
        self::assertTrue($user->esAdmin());
        self::assertTrue($user->isEnabled());
        self::assertTrue($user->isVerified());
        self::assertTrue($this->claveValida($user, 'clave-segura-1'));
    }

    public function testLaContraseñaSeVuelveAPedirSiEsCortaONoCoincide(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['corta', 'clave-segura-1', 'otra-distinta', 'clave-segura-2', 'clave-segura-2']);

        $tester->execute(['email' => 'jefa@example.test']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('al menos 8 caracteres', $tester->getDisplay());
        self::assertStringContainsString('no coinciden', $tester->getDisplay());
        self::assertTrue($this->claveValida($this->buscar('jefa@example.test'), 'clave-segura-2'));
    }

    public function testTresIntentosFallidosNoGuardanNada(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['corta', 'corta', 'corta']);

        self::assertSame(Command::FAILURE, $tester->execute(['email' => 'jefa@example.test']));
        self::assertNull($this->buscar('jefa@example.test'));
    }

    public function testPromueveAUnUsuarioExistenteSinTocarSuContraseña(): void
    {
        $ana = $this->crearUsuario('ana@example.test', 'ana');
        $ana->setEnabled(false);
        $ana->setIsVerified(false);
        $this->em->flush();
        $hash = $ana->getPassword();

        $tester = $this->tester();
        $tester->execute(['email' => 'ANA@example.test'], ['interactive' => false]);

        $tester->assertCommandIsSuccessful();
        $ana = $this->buscar('ana@example.test');
        self::assertTrue($ana->esAdmin());
        self::assertTrue($ana->isEnabled());
        self::assertTrue($ana->isVerified());
        self::assertSame($hash, $ana->getPassword());
        self::assertSame(1, $this->em->getRepository(User::class)->count([]));
    }

    public function testCambiarClaveDeUnUsuarioExistente(): void
    {
        $this->crearAdmin('jefa@example.test');

        $tester = $this->tester();
        $tester->setInputs(['clave-nueva-123', 'clave-nueva-123']);
        $tester->execute(['email' => 'jefa@example.test', '--cambiar-clave' => true]);

        $tester->assertCommandIsSuccessful();
        self::assertTrue($this->claveValida($this->buscar('jefa@example.test'), 'clave-nueva-123'));
    }

    public function testErrores(): void
    {
        $tester = $this->tester();
        self::assertSame(Command::INVALID, $tester->execute(['email' => 'no-es-un-correo']));

        // Sin consola interactiva no se puede pedir la contraseña de un usuario nuevo
        self::assertSame(Command::FAILURE, $tester->execute(['email' => 'jefa@example.test'], ['interactive' => false]));
        self::assertNull($this->buscar('jefa@example.test'));

        // Nombre de usuario no válido: no se guarda
        $tester->setInputs(['clave-segura-1', 'clave-segura-1']);
        self::assertSame(Command::INVALID, $tester->execute(['email' => 'jefa@example.test', '--username' => 'a b']));
        self::assertNull($this->buscar('jefa@example.test'));
    }
}
