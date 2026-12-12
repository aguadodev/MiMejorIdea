<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Funcionalidades activadas por cada usuario («Mis intereses» del panel).
 * A los usuarios existentes se les activan las que ya usan, para que no
 * desaparezcan de su menú: Cocina si tienen recetas, Cancionero si tienen
 * temas y Coche compartido si tienen viajes, solicitudes o localizaciones.
 */
final class Version20261212140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Añade user.funcionalidades y activa a cada usuario las funcionalidades que ya usa';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD funcionalidades JSON DEFAULT NULL');

        $usuarios = [];
        $consultas = [
            'cocina' => ['SELECT DISTINCT user_id FROM receta'],
            'cancionero' => ['SELECT DISTINCT propietario_id FROM tema'],
            'coche' => [
                'SELECT DISTINCT conductor_id FROM viaje',
                'SELECT DISTINCT pasajero_id FROM viaje_solicitud',
                'SELECT DISTINCT user_id FROM location WHERE user_id IS NOT NULL',
            ],
        ];
        foreach ($consultas as $funcionalidad => $sqls) {
            foreach ($sqls as $sql) {
                foreach ($this->connection->fetchFirstColumn($sql) as $id) {
                    $usuarios[(int) $id][$funcionalidad] = true;
                }
            }
        }

        foreach ($usuarios as $id => $funcionalidades) {
            // Mismo orden que el enum Funcionalidad
            $valores = array_values(array_filter(['cocina', 'cancionero', 'coche'], fn ($f) => isset($funcionalidades[$f])));
            $this->addSql('UPDATE user SET funcionalidades = ? WHERE id = ?', [json_encode($valores), $id]);
        }

        $this->addSql("UPDATE user SET funcionalidades = '[]' WHERE funcionalidades IS NULL");
        $this->addSql('ALTER TABLE user MODIFY funcionalidades JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP funcionalidades');
    }
}
