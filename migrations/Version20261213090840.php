<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Cocina, sección 8 de doc/COCINA.md: «Mis productos» (producto, enlaces a
 * las tiendas online), producto en los elementos de la lista de la compra, y
 * líneas de receta opcionales o sustitutas («o bien»). No cambia datos: todas
 * las líneas actuales quedan obligatorias y sin sustitutos.
 */
final class Version20261213090840 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mis productos con enlaces a tiendas; ingredientes opcionales y sustitutos';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE producto (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(100) NOT NULL, pasillo VARCHAR(20) DEFAULT NULL, envase_cantidad NUMERIC(10, 3) DEFAULT NULL, envase_unidad VARCHAR(10) DEFAULT NULL, habitual TINYINT(1) DEFAULT 0 NOT NULL, cantidad_habitual VARCHAR(100) DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, ingrediente_id INT DEFAULT NULL, INDEX IDX_A7BB0615A76ED395 (user_id), INDEX IDX_A7BB0615769E458D (ingrediente_id), UNIQUE INDEX uniq_producto_user_nombre (user_id, nombre), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE producto_enlace (id INT AUTO_INCREMENT NOT NULL, url VARCHAR(500) NOT NULL, supermercado VARCHAR(60) NOT NULL, en_mi_lista TINYINT(1) DEFAULT 0 NOT NULL, producto_id INT NOT NULL, INDEX IDX_29331D377645698E (producto_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE producto ADD CONSTRAINT FK_A7BB0615A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE producto ADD CONSTRAINT FK_A7BB0615769E458D FOREIGN KEY (ingrediente_id) REFERENCES ingrediente (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE producto_enlace ADD CONSTRAINT FK_29331D377645698E FOREIGN KEY (producto_id) REFERENCES producto (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lista_compra_item ADD producto_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE lista_compra_item ADD CONSTRAINT FK_66A5E0D47645698E FOREIGN KEY (producto_id) REFERENCES producto (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_66A5E0D47645698E ON lista_compra_item (producto_id)');
        $this->addSql('ALTER TABLE receta_ingrediente ADD opcional TINYINT(1) DEFAULT 0 NOT NULL, ADD alternativa_de_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE receta_ingrediente ADD CONSTRAINT FK_F7A6A613E10EEFF2 FOREIGN KEY (alternativa_de_id) REFERENCES receta_ingrediente (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_F7A6A613E10EEFF2 ON receta_ingrediente (alternativa_de_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lista_compra_item DROP FOREIGN KEY FK_66A5E0D47645698E');
        $this->addSql('DROP INDEX IDX_66A5E0D47645698E ON lista_compra_item');
        $this->addSql('ALTER TABLE lista_compra_item DROP producto_id');
        $this->addSql('ALTER TABLE producto DROP FOREIGN KEY FK_A7BB0615A76ED395');
        $this->addSql('ALTER TABLE producto DROP FOREIGN KEY FK_A7BB0615769E458D');
        $this->addSql('ALTER TABLE producto_enlace DROP FOREIGN KEY FK_29331D377645698E');
        $this->addSql('DROP TABLE producto_enlace');
        $this->addSql('DROP TABLE producto');
        $this->addSql('ALTER TABLE receta_ingrediente DROP FOREIGN KEY FK_F7A6A613E10EEFF2');
        $this->addSql('DROP INDEX IDX_F7A6A613E10EEFF2 ON receta_ingrediente');
        $this->addSql('ALTER TABLE receta_ingrediente DROP opcional, DROP alternativa_de_id');
    }
}
