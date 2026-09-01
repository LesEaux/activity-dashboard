<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260827120000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add calendar editing and manual matching fields.'; }
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE planned_training_session ADD cancelled TINYINT(1) NOT NULL, ADD match_locked TINYINT(1) NOT NULL, ADD manual_status VARCHAR(20) DEFAULT NULL, ADD matched_source VARCHAR(20) DEFAULT NULL, ADD matched_external_id VARCHAR(255) DEFAULT NULL');
    }
    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE planned_training_session DROP cancelled, DROP match_locked, DROP manual_status, DROP matched_source, DROP matched_external_id');
    }
}
