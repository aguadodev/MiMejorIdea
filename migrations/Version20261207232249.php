<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207232249 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cancionero: año de publicación en lugar de afinación';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tema ADD anio SMALLINT DEFAULT NULL, DROP afinacion');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tema ADD afinacion VARCHAR(100) DEFAULT NULL, DROP anio');
    }
}
