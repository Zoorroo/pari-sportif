<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611131000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add bet and self_exclusion tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE bet (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, user_id INTEGER NOT NULL, sport_event_id INTEGER NOT NULL, outcome_id INTEGER NOT NULL, amount NUMERIC(12, 2) NOT NULL, locked_odds NUMERIC(6, 2) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_FBF0EC9BA76ED395 FOREIGN KEY (user_id) REFERENCES utilisateur (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_FBF0EC9BBFC7BAF9 FOREIGN KEY (sport_event_id) REFERENCES sport_event (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_FBF0EC9B7A6ABB46 FOREIGN KEY (outcome_id) REFERENCES outcome (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_FBF0EC9BA76ED395 ON bet (user_id)');
        $this->addSql('CREATE INDEX IDX_FBF0EC9BBFC7BAF9 ON bet (sport_event_id)');
        $this->addSql('CREATE INDEX IDX_FBF0EC9B7A6ABB46 ON bet (outcome_id)');
        $this->addSql('CREATE TABLE self_exclusion (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, user_id INTEGER NOT NULL, end_date DATE NOT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_4C018D85A76ED395 FOREIGN KEY (user_id) REFERENCES utilisateur (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_4C018D85A76ED395 ON self_exclusion (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE self_exclusion');
        $this->addSql('DROP TABLE bet');
    }
}
