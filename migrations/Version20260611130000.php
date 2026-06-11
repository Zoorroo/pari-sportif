<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sport_event and outcome tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE sport_event (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, sport VARCHAR(100) NOT NULL, participants CLOB NOT NULL, start_date DATETIME NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE TABLE outcome (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, sport_event_id INTEGER NOT NULL, label VARCHAR(255) NOT NULL, current_odds NUMERIC(6, 2) NOT NULL, CONSTRAINT FK_2F70D555BFC7BAF9 FOREIGN KEY (sport_event_id) REFERENCES sport_event (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_2F70D555BFC7BAF9 ON outcome (sport_event_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE outcome');
        $this->addSql('DROP TABLE sport_event');
    }
}
