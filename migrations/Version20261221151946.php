<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Etiquetas privadas con enlace secreto (doc/ETIQUETAS.md): columna token
 * en las etiquetas de temas y de recetas. No cambia datos: ninguna etiqueta
 * queda compartida.
 */
final class Version20261221151946 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enlace secreto de las etiquetas de temas y recetas';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE receta_etiqueta ADD token VARCHAR(32) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_A7F49DDD5F37A13B ON receta_etiqueta (token)');
        $this->addSql('ALTER TABLE tema_etiqueta ADD token VARCHAR(32) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C538080D5F37A13B ON tema_etiqueta (token)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_A7F49DDD5F37A13B ON receta_etiqueta');
        $this->addSql('ALTER TABLE receta_etiqueta DROP token');
        $this->addSql('DROP INDEX UNIQ_C538080D5F37A13B ON tema_etiqueta');
        $this->addSql('ALTER TABLE tema_etiqueta DROP token');
    }
}
