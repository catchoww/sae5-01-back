<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds subtype-specific columns to riddle (ChoiceRiddle, FreeTextRiddle, GeoRiddle).
 */
final class Version20260928125138 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add subtype-specific columns to riddle';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE riddle ADD choices JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE riddle ADD correct_choice_ids JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE riddle ADD accepted_answers JSON DEFAULT NULL');
        $this->addSql('ALTER TABLE riddle ADD case_sensitive BOOLEAN DEFAULT false');
        $this->addSql('ALTER TABLE riddle ADD accent_sensitive BOOLEAN DEFAULT false');
        $this->addSql('ALTER TABLE riddle ADD latitude NUMERIC(10, 8) DEFAULT NULL');
        $this->addSql('ALTER TABLE riddle ADD longitude NUMERIC(11, 8) DEFAULT NULL');
        $this->addSql('ALTER TABLE riddle ADD radius_meter INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE riddle DROP COLUMN choices');
        $this->addSql('ALTER TABLE riddle DROP COLUMN correct_choice_ids');
        $this->addSql('ALTER TABLE riddle DROP COLUMN accepted_answers');
        $this->addSql('ALTER TABLE riddle DROP COLUMN case_sensitive');
        $this->addSql('ALTER TABLE riddle DROP COLUMN accent_sensitive');
        $this->addSql('ALTER TABLE riddle DROP COLUMN latitude');
        $this->addSql('ALTER TABLE riddle DROP COLUMN longitude');
        $this->addSql('ALTER TABLE riddle DROP COLUMN radius_meter');
    }
}
