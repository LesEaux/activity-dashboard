<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260825133000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the detailed Hevy exercise template catalogue.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE hevy_exercise_template (hevy_id VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, primary_muscle_group VARCHAR(80) NOT NULL, secondary_muscle_groups JSON NOT NULL, equipment VARCHAR(80) DEFAULT NULL, exercise_type VARCHAR(80) DEFAULT NULL, custom TINYINT(1) NOT NULL, raw_data JSON NOT NULL, PRIMARY KEY(hevy_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE hevy_exercise_template');
    }
}
