<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261119230625 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the emblem image a designer can upload for a hunt';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE treasure_hunt ADD emblem_image_path VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE treasure_hunt DROP emblem_image_path');
    }
}
