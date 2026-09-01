<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260825160000 extends AbstractMigration
{
    public function getDescription(): string { return 'Create planned training sessions for the calendar import.'; }
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE planned_training_session (id INT AUTO_INCREMENT NOT NULL, external_id VARCHAR(255) NOT NULL, scheduled_date DATE NOT NULL COMMENT '(DC2Type:date_immutable)', start_time TIME DEFAULT NULL COMMENT '(DC2Type:time_immutable)', sport VARCHAR(40) NOT NULL, session_type VARCHAR(80) NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, planned_duration_minutes INT DEFAULT NULL, planned_distance_km DOUBLE PRECISION DEFAULT NULL, planned_elevation_m INT DEFAULT NULL, rpe INT DEFAULT NULL, heart_rate_zone INT DEFAULT NULL, exercises JSON NOT NULL, targets JSON NOT NULL, recovery JSON NOT NULL, coach_notes LONGTEXT DEFAULT NULL, raw_data JSON NOT NULL, UNIQUE INDEX uniq_planned_session_external_id (external_id), INDEX idx_planned_session_date (scheduled_date), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    }
    public function down(Schema $schema): void { $this->addSql('DROP TABLE planned_training_session'); }
}
