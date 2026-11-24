<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261123172201 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the date an account was created, shown as « À bord depuis »';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD created_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        // The real date of the existing accounts is lost: they get the day of the migration.
        $this->addSql('UPDATE users SET created_at = NOW()');
        $this->addSql('ALTER TABLE users ALTER created_at SET NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP created_at');
    }
}
