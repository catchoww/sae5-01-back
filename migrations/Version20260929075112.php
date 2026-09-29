<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260929075112 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE participation ADD treasure_hunt_id INT NOT NULL');
        $this->addSql('ALTER TABLE participation ADD CONSTRAINT FK_AB55E24F9E2B9CCD FOREIGN KEY (treasure_hunt_id) REFERENCES treasure_hunt (id) NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_AB55E24F9E2B9CCD ON participation (treasure_hunt_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE participation DROP CONSTRAINT FK_AB55E24F9E2B9CCD');
        $this->addSql('DROP INDEX IDX_AB55E24F9E2B9CCD');
        $this->addSql('ALTER TABLE participation DROP treasure_hunt_id');
    }
}
