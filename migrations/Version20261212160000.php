<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Cocina, fase 3: «básico de despensa» en los ingredientes. «¿Qué cocino?»
 * da por hecho que se tienen y no los cuenta entre lo que falta.
 *
 * Se marcan los evidentes (agua, sal, pimienta y aceite); el administrador
 * puede cambiarlo después desde la edición de cada ingrediente.
 */
final class Version20261212160000 extends AbstractMigration
{
    private const BASICOS = [
        'agua', 'sal', 'sal fina', 'sal gorda', 'pimienta', 'pimienta negra',
        'aceite', 'aceite de oliva', 'aceite de oliva virgen extra', 'aove',
    ];

    public function getDescription(): string
    {
        return 'Añade ingrediente.basico (básico de despensa) y marca agua, sal, pimienta y aceite';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingrediente ADD basico TINYINT(1) DEFAULT 0 NOT NULL');
        $this->addSql(
            sprintf('UPDATE ingrediente SET basico = 1 WHERE LOWER(nombre) IN (%s)', implode(', ', array_fill(0, \count(self::BASICOS), '?'))),
            self::BASICOS,
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ingrediente DROP basico');
    }
}
