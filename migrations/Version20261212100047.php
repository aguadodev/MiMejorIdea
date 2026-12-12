<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Cocina, fase 1 (doc/COCINA.md): recetas al estilo de los temas.
 *
 * Conserva los datos existentes:
 * - receta.notas pasa a llamarse receta.elaboracion y se crea un campo
 *   "notas" nuevo (privado del autor).
 * - Las recetas existentes quedan visibles para todos ('publico').
 * - La relación receta_ingrediente gana id, cantidad, unidad, nota y
 *   posición; las relaciones existentes se mantienen (sin cantidad).
 * - Un ingrediente en uso ya no se puede borrar (FK sin ON DELETE CASCADE).
 */
final class Version20261212100047 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Cocina fase 1: cantidades, etiquetas, enlaces y visibilidad de recetas';
    }

    public function up(Schema $schema): void
    {
        // ---- etiquetas y enlaces de recetas ----
        $this->addSql('CREATE TABLE receta_etiqueta (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(50) NOT NULL, user_id INT NOT NULL, INDEX IDX_A7F49DDDA76ED395 (user_id), UNIQUE INDEX uniq_receta_etiqueta_user_nombre (user_id, nombre), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE receta_receta_etiqueta (receta_id INT NOT NULL, receta_etiqueta_id INT NOT NULL, INDEX IDX_56E9281F54F853F8 (receta_id), INDEX IDX_56E9281F9D2FA1A6 (receta_etiqueta_id), PRIMARY KEY (receta_id, receta_etiqueta_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE receta_enlace (id INT AUTO_INCREMENT NOT NULL, tipo VARCHAR(20) NOT NULL, url VARCHAR(500) NOT NULL, descripcion VARCHAR(255) DEFAULT NULL, receta_id INT NOT NULL, INDEX IDX_CA90132054F853F8 (receta_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE receta_etiqueta ADD CONSTRAINT FK_A7F49DDDA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE receta_receta_etiqueta ADD CONSTRAINT FK_56E9281F54F853F8 FOREIGN KEY (receta_id) REFERENCES receta (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE receta_receta_etiqueta ADD CONSTRAINT FK_56E9281F9D2FA1A6 FOREIGN KEY (receta_etiqueta_id) REFERENCES receta_etiqueta (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE receta_enlace ADD CONSTRAINT FK_CA90132054F853F8 FOREIGN KEY (receta_id) REFERENCES receta (id) ON DELETE CASCADE');

        // ---- receta: notas -> elaboracion, campos nuevos ----
        $this->addSql('ALTER TABLE receta CHANGE notas elaboracion LONGTEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE receta ADD notas LONGTEXT DEFAULT NULL, ADD tipo VARCHAR(20) DEFAULT NULL, ADD raciones SMALLINT DEFAULT NULL, ADD tiempo_preparacion SMALLINT DEFAULT NULL, ADD tiempo_coccion SMALLINT DEFAULT NULL, ADD dificultad SMALLINT DEFAULT NULL, ADD visibilidad VARCHAR(20) DEFAULT NULL, ADD created_at DATETIME DEFAULT NULL, ADD updated_at DATETIME DEFAULT NULL');
        // Las recetas existentes, visibles para todos (como hasta ahora)
        $this->addSql("UPDATE receta SET visibilidad = 'publico', created_at = NOW(), updated_at = NOW()");
        $this->addSql('ALTER TABLE receta MODIFY visibilidad VARCHAR(20) NOT NULL, MODIFY created_at DATETIME NOT NULL, MODIFY updated_at DATETIME NOT NULL, CHANGE user_id user_id INT NOT NULL');
        // Faltaba la clave foránea del autor (no hay recetas huérfanas)
        $this->addSql('ALTER TABLE receta ADD CONSTRAINT FK_B093494EA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX idx_receta_titulo ON receta (titulo)');

        // ---- receta_ingrediente: de relación simple a línea con cantidad ----
        $this->addSql('ALTER TABLE receta_ingrediente DROP FOREIGN KEY `FK_F7A6A613769E458D`');
        $this->addSql('ALTER TABLE receta_ingrediente ADD id INT AUTO_INCREMENT NOT NULL, ADD cantidad NUMERIC(10, 3) DEFAULT NULL, ADD unidad VARCHAR(10) DEFAULT NULL, ADD nota VARCHAR(100) DEFAULT NULL, ADD posicion SMALLINT DEFAULT 0 NOT NULL, DROP PRIMARY KEY, ADD PRIMARY KEY (id)');
        // Sin ON DELETE CASCADE: un ingrediente en uso no se puede borrar
        $this->addSql('ALTER TABLE receta_ingrediente ADD CONSTRAINT FK_F7A6A613769E458D FOREIGN KEY (ingrediente_id) REFERENCES ingrediente (id)');
        // Posición inicial de cada ingrediente dentro de su receta
        $this->addSql('UPDATE receta_ingrediente ri JOIN (SELECT id, ROW_NUMBER() OVER (PARTITION BY receta_id ORDER BY id) - 1 AS pos FROM receta_ingrediente) n ON n.id = ri.id SET ri.posicion = n.pos');
    }

    public function down(Schema $schema): void
    {
        // Atención: se pierden cantidades, unidades, notas de línea, etiquetas,
        // enlaces y los campos nuevos. Falla si una receta repite un ingrediente.
        $this->addSql('ALTER TABLE receta_receta_etiqueta DROP FOREIGN KEY FK_56E9281F54F853F8');
        $this->addSql('ALTER TABLE receta_receta_etiqueta DROP FOREIGN KEY FK_56E9281F9D2FA1A6');
        $this->addSql('ALTER TABLE receta_enlace DROP FOREIGN KEY FK_CA90132054F853F8');
        $this->addSql('ALTER TABLE receta_etiqueta DROP FOREIGN KEY FK_A7F49DDDA76ED395');
        $this->addSql('DROP TABLE receta_receta_etiqueta');
        $this->addSql('DROP TABLE receta_enlace');
        $this->addSql('DROP TABLE receta_etiqueta');

        $this->addSql('ALTER TABLE receta DROP FOREIGN KEY FK_B093494EA76ED395');
        $this->addSql('DROP INDEX idx_receta_titulo ON receta');
        $this->addSql('ALTER TABLE receta DROP notas, DROP tipo, DROP raciones, DROP tiempo_preparacion, DROP tiempo_coccion, DROP dificultad, DROP visibilidad, DROP created_at, DROP updated_at, CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE receta CHANGE elaboracion notas LONGTEXT DEFAULT NULL');

        $this->addSql('ALTER TABLE receta_ingrediente DROP FOREIGN KEY FK_F7A6A613769E458D');
        $this->addSql('ALTER TABLE receta_ingrediente MODIFY id INT NOT NULL');
        $this->addSql('ALTER TABLE receta_ingrediente DROP id, DROP cantidad, DROP unidad, DROP nota, DROP posicion, DROP PRIMARY KEY, ADD PRIMARY KEY (receta_id, ingrediente_id)');
        $this->addSql('ALTER TABLE receta_ingrediente ADD CONSTRAINT `FK_F7A6A613769E458D` FOREIGN KEY (ingrediente_id) REFERENCES ingrediente (id) ON DELETE CASCADE');
    }
}
