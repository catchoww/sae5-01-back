<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124145234 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Opens a riddle once per participation: a unique key on riddle_progress';
    }

    public function up(Schema $schema): void
    {
        // A double « halte suivante » may already have opened a riddle twice: keep one progress per riddle,
        // the solved one first, and move the attempts of the others onto it. The game it locked plays again.
        $kept = 'SELECT id, FIRST_VALUE(id) OVER (PARTITION BY participation_id, riddle_id ORDER BY solved_at IS NULL, id) AS kept_id FROM riddle_progress';
        $this->addSql("UPDATE attempt SET riddle_progress_id = duplicate.kept_id FROM ($kept) AS duplicate WHERE attempt.riddle_progress_id = duplicate.id AND duplicate.id <> duplicate.kept_id");
        $this->addSql("DELETE FROM riddle_progress USING ($kept) AS duplicate WHERE riddle_progress.id = duplicate.id AND duplicate.id <> duplicate.kept_id");
        $this->addSql('CREATE UNIQUE INDEX UNIQ_3954974F6ACE3B73D25EE088 ON riddle_progress (participation_id, riddle_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_3954974F6ACE3B73D25EE088');
    }
}
