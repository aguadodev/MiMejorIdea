<?php

namespace App\Tests;

use App\Entity\Location;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base para pruebas funcionales: recrea el esquema en una base de datos
 * SQLite de pruebas (ver .env.test) antes de cada test.
 */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->em);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    protected function crearUsuario(string $email, ?string $username = null): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setUsername($username);
        $user->setRoles(['ROLE_USER']);
        $user->setPassword('no-se-usa-en-pruebas');
        $user->setIsVerified(true);
        $user->setEnabled(true);

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /** Administrador de toda la aplicación */
    protected function crearAdmin(string $email = 'admin@example.test'): User
    {
        $admin = $this->crearUsuario($email, 'admin');
        $admin->setRoles(['ROLE_ADMIN']);
        $this->em->flush();

        return $admin;
    }

    protected function crearLocalizacion(?User $user, string $address = 'Rúa Falsa 123, Marín'): Location
    {
        $location = new Location();
        $location->setAddress($address);
        $location->setLatitude(42.3912345);
        $location->setLongitude(-8.7012345);
        $location->setStreet('Rúa Falsa');
        $location->setCity('Marín');
        $location->setUser($user);

        $this->em->persist($location);
        $this->em->flush();

        return $location;
    }
}
