<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Cocina, fase 4: menús semanales y listas de la compra, y el pasillo del
 * súper en los ingredientes (para agrupar la lista).
 *
 * Los pasillos de los ingredientes actuales son una propuesta; el
 * administrador puede cambiarlos desde la edición de cada ingrediente. Los
 * que no están aquí quedan sin pasillo («Otros»).
 */
final class Version20261212180000 extends AbstractMigration
{
    private const PASILLOS = [
        'fruteria' => [
            'aguacate', 'ajo', 'brócoli', 'calabacín', 'calabaza', 'cebolla', 'ensalada', 'limón', 'manzana',
            'patatas', 'pera', 'pimiento rojo', 'pimiento verde', 'puerro', 'tomate', 'tomate cherry', 'zanahoria',
        ],
        'panaderia' => ['pan de molde'],
        'carniceria' => ['costilla', 'pollo', 'panceta'],
        'pescaderia' => ['calamares', 'gambas', 'pescado'],
        'charcuteria' => ['jamón cocido', 'queso feta', 'queso en lonchas', 'queso para gratinar', 'queso gratinar', 'queso semicurado'],
        'lacteos' => ['huevos', 'leche', 'mantequilla', 'queso de untar', 'quesitos', 'levadura fresca'],
        'despensa' => [
            'aceite', 'aove', 'alcaparras', 'alubias', 'alubias rojas cocidas', 'arándanos deshidratados', 'arroz',
            'atún en aceite de oliva', 'avena', 'caldo de pollo', 'canela', 'canelones', 'comino', 'curry', 'cuscús',
            'cuscús integral', 'dátiles', 'espaguetis', 'fideos', 'garbanzos cocidos', 'harina', 'harina de fuerza',
            'harina de repostería', 'harina integral', 'judías blancas cocidas', 'lentejas', 'levadura química',
            'macarrones', 'miel', 'nachos', 'nueces', 'orégano', 'pasta', 'pimentón dulce', 'pimienta negra', 'pisto',
            'queso en polvo', 'salsa boloñesa', 'sésamo', 'tahini', 'tomate frito', 'tomate frito casero', 'vinagre', 'sal',
        ],
        'congelados' => ['guisantes congelados', 'verduras congeladas'],
        'bebidas' => ['agua'],
    ];

    public function getDescription(): string
    {
        return 'Menús semanales, listas de la compra e ingrediente.pasillo';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, semana DATE NOT NULL, comensales SMALLINT NOT NULL, notas LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_7D053A93A76ED395 (user_id), UNIQUE INDEX uniq_menu_user_semana (user_id, semana), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu_comida (id INT AUTO_INCREMENT NOT NULL, dia SMALLINT NOT NULL, momento VARCHAR(20) NOT NULL, titulo VARCHAR(255) NOT NULL, raciones SMALLINT DEFAULT NULL, de_receta TINYINT(1) DEFAULT 0 NOT NULL, menu_id INT NOT NULL, receta_id INT DEFAULT NULL, INDEX IDX_42E9440FCCD7E912 (menu_id), INDEX IDX_42E9440F54F853F8 (receta_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lista_compra (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(100) NOT NULL, basicos VARCHAR(1000) DEFAULT NULL, token VARCHAR(64) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, menu_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_2BFA4A3E5F37A13B (token), INDEX IDX_2BFA4A3EA76ED395 (user_id), INDEX IDX_2BFA4A3ECCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lista_compra_item (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(255) NOT NULL, cantidad VARCHAR(100) DEFAULT NULL, detalle VARCHAR(255) DEFAULT NULL, pasillo VARCHAR(20) DEFAULT NULL, comprado TINYINT(1) DEFAULT 0 NOT NULL, manual TINYINT(1) DEFAULT 0 NOT NULL, lista_id INT NOT NULL, ingrediente_id INT DEFAULT NULL, INDEX IDX_66A5E0D46736D68F (lista_id), INDEX IDX_66A5E0D4769E458D (ingrediente_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE menu ADD CONSTRAINT FK_7D053A93A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE menu_comida ADD CONSTRAINT FK_42E9440FCCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE menu_comida ADD CONSTRAINT FK_42E9440F54F853F8 FOREIGN KEY (receta_id) REFERENCES receta (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE lista_compra ADD CONSTRAINT FK_2BFA4A3EA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lista_compra ADD CONSTRAINT FK_2BFA4A3ECCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE lista_compra_item ADD CONSTRAINT FK_66A5E0D46736D68F FOREIGN KEY (lista_id) REFERENCES lista_compra (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lista_compra_item ADD CONSTRAINT FK_66A5E0D4769E458D FOREIGN KEY (ingrediente_id) REFERENCES ingrediente (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE ingrediente ADD pasillo VARCHAR(20) DEFAULT NULL');
        foreach (self::PASILLOS as $pasillo => $nombres) {
            $this->addSql(
                sprintf('UPDATE ingrediente SET pasillo = ? WHERE LOWER(nombre) IN (%s)', implode(', ', array_fill(0, \count($nombres), '?'))),
                [$pasillo, ...$nombres],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingrediente DROP pasillo');
        $this->addSql('ALTER TABLE lista_compra_item DROP FOREIGN KEY FK_66A5E0D46736D68F');
        $this->addSql('ALTER TABLE lista_compra_item DROP FOREIGN KEY FK_66A5E0D4769E458D');
        $this->addSql('ALTER TABLE lista_compra DROP FOREIGN KEY FK_2BFA4A3EA76ED395');
        $this->addSql('ALTER TABLE lista_compra DROP FOREIGN KEY FK_2BFA4A3ECCD7E912');
        $this->addSql('ALTER TABLE menu_comida DROP FOREIGN KEY FK_42E9440FCCD7E912');
        $this->addSql('ALTER TABLE menu_comida DROP FOREIGN KEY FK_42E9440F54F853F8');
        $this->addSql('ALTER TABLE menu DROP FOREIGN KEY FK_7D053A93A76ED395');
        $this->addSql('DROP TABLE lista_compra_item');
        $this->addSql('DROP TABLE lista_compra');
        $this->addSql('DROP TABLE menu_comida');
        $this->addSql('DROP TABLE menu');
    }
}
