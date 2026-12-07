<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207190926 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cancionero: temas musicales, enlaces y etiquetas';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE tema (id INT AUTO_INCREMENT NOT NULL, titulo VARCHAR(255) NOT NULL, autor VARCHAR(255) DEFAULT NULL, tonalidad VARCHAR(10) DEFAULT NULL, cejilla SMALLINT DEFAULT NULL, afinacion VARCHAR(100) DEFAULT NULL, tempo SMALLINT DEFAULT NULL, dificultad SMALLINT DEFAULT NULL, estado VARCHAR(20) NOT NULL, visibilidad VARCHAR(20) NOT NULL, adaptacion LONGTEXT DEFAULT NULL, notas LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, propietario_id INT NOT NULL, INDEX IDX_61E3A53853C8D32C (propietario_id), INDEX idx_tema_titulo (titulo), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tema_tema_etiqueta (tema_id INT NOT NULL, tema_etiqueta_id INT NOT NULL, INDEX IDX_528D57B0A64A8A17 (tema_id), INDEX IDX_528D57B08E426430 (tema_etiqueta_id), PRIMARY KEY (tema_id, tema_etiqueta_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tema_enlace (id INT AUTO_INCREMENT NOT NULL, tipo VARCHAR(20) NOT NULL, url VARCHAR(500) NOT NULL, descripcion VARCHAR(255) DEFAULT NULL, tema_id INT NOT NULL, INDEX IDX_439413FBA64A8A17 (tema_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tema_etiqueta (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(50) NOT NULL, user_id INT NOT NULL, INDEX IDX_C538080DA76ED395 (user_id), UNIQUE INDEX uniq_tema_etiqueta_user_nombre (user_id, nombre), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tema ADD CONSTRAINT FK_61E3A53853C8D32C FOREIGN KEY (propietario_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tema_tema_etiqueta ADD CONSTRAINT FK_528D57B0A64A8A17 FOREIGN KEY (tema_id) REFERENCES tema (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tema_tema_etiqueta ADD CONSTRAINT FK_528D57B08E426430 FOREIGN KEY (tema_etiqueta_id) REFERENCES tema_etiqueta (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tema_enlace ADD CONSTRAINT FK_439413FBA64A8A17 FOREIGN KEY (tema_id) REFERENCES tema (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tema_etiqueta ADD CONSTRAINT FK_C538080DA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tema DROP FOREIGN KEY FK_61E3A53853C8D32C');
        $this->addSql('ALTER TABLE tema_tema_etiqueta DROP FOREIGN KEY FK_528D57B0A64A8A17');
        $this->addSql('ALTER TABLE tema_tema_etiqueta DROP FOREIGN KEY FK_528D57B08E426430');
        $this->addSql('ALTER TABLE tema_enlace DROP FOREIGN KEY FK_439413FBA64A8A17');
        $this->addSql('ALTER TABLE tema_etiqueta DROP FOREIGN KEY FK_C538080DA76ED395');
        $this->addSql('DROP TABLE tema');
        $this->addSql('DROP TABLE tema_tema_etiqueta');
        $this->addSql('DROP TABLE tema_enlace');
        $this->addSql('DROP TABLE tema_etiqueta');
    }
}
