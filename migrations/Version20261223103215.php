<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Nombre propio y privado de cada localización («Casa de la abuela»,
 * «Gimnasio»...). Opcional: las existentes quedan sin nombre y se siguen
 * mostrando como «Calle, Ciudad». Ver doc/LOCALIZACIONES.md, sección 4.
 */
final class Version20261223103215 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Localizaciones: nombre propio (privado del dueño)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE location ADD nombre VARCHAR(80) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE location DROP nombre');
    }
}
