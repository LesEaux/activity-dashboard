<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260702110323 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE hevy_workout (id INT AUTO_INCREMENT NOT NULL, hevy_id VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, routine_id VARCHAR(255) DEFAULT NULL, start_time DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', end_time DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', created_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', raw_data JSON NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE hevy_workout_exercise (id INT AUTO_INCREMENT NOT NULL, workout_id INT DEFAULT NULL, exercise_index INT NOT NULL, title VARCHAR(255) NOT NULL, notes LONGTEXT DEFAULT NULL, exercise_template_id VARCHAR(255) DEFAULT NULL, superset_id VARCHAR(255) DEFAULT NULL, raw_data JSON NOT NULL, INDEX IDX_C1AD1EF5A6CCCFC9 (workout_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE hevy_workout_set (id INT AUTO_INCREMENT NOT NULL, exercise_id INT DEFAULT NULL, set_index INT NOT NULL, type VARCHAR(255) NOT NULL, weight_kg DOUBLE PRECISION DEFAULT NULL, reps INT DEFAULT NULL, distance_meters DOUBLE PRECISION DEFAULT NULL, duration_seconds INT DEFAULT NULL, rpe DOUBLE PRECISION DEFAULT NULL, raw_data JSON NOT NULL, INDEX IDX_B22AA36FE934951A (exercise_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE hevy_workout_exercise ADD CONSTRAINT FK_C1AD1EF5A6CCCFC9 FOREIGN KEY (workout_id) REFERENCES hevy_workout (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE hevy_workout_set ADD CONSTRAINT FK_B22AA36FE934951A FOREIGN KEY (exercise_id) REFERENCES hevy_workout_exercise (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            ALTER TABLE hevy_workout_exercise DROP FOREIGN KEY FK_C1AD1EF5A6CCCFC9
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE hevy_workout_set DROP FOREIGN KEY FK_B22AA36FE934951A
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE hevy_workout
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE hevy_workout_exercise
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE hevy_workout_set
        SQL);
    }
}
