<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260929091438 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE team_membership (team_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (team_id, user_id))');
        $this->addSql('CREATE INDEX IDX_B826A040296CD8AE ON team_membership (team_id)');
        $this->addSql('CREATE INDEX IDX_B826A040A76ED395 ON team_membership (user_id)');
        $this->addSql('ALTER TABLE team_membership ADD CONSTRAINT FK_B826A040296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE team_membership ADD CONSTRAINT FK_B826A040A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE team_membership DROP CONSTRAINT FK_B826A040296CD8AE');
        $this->addSql('ALTER TABLE team_membership DROP CONSTRAINT FK_B826A040A76ED395');
        $this->addSql('DROP TABLE team_membership');
    }
}
