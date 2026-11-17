<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261117133117 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the area, difficulty and emblem of a hunt; existing hunts get an empty area, medium and the compass';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE treasure_hunt ADD area VARCHAR(80) DEFAULT '' NOT NULL");
        $this->addSql("ALTER TABLE treasure_hunt ADD difficulty VARCHAR(20) DEFAULT 'medium' NOT NULL");
        $this->addSql("ALTER TABLE treasure_hunt ADD emblem VARCHAR(20) DEFAULT 'compass' NOT NULL");
        $this->addSql('ALTER TABLE treasure_hunt ALTER area DROP DEFAULT');
        $this->addSql('ALTER TABLE treasure_hunt ALTER difficulty DROP DEFAULT');
        $this->addSql('ALTER TABLE treasure_hunt ALTER emblem DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE treasure_hunt DROP area');
        $this->addSql('ALTER TABLE treasure_hunt DROP difficulty');
        $this->addSql('ALTER TABLE treasure_hunt DROP emblem');
    }
}
