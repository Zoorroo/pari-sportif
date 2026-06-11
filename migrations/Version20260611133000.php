<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611133000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add image_path column to sport_event';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sport_event ADD COLUMN image_path VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TEMPORARY TABLE __temp__sport_event AS SELECT id, name, sport, participants, start_date, status, created_at FROM sport_event');
        $this->addSql('DROP TABLE sport_event');
        $this->addSql('CREATE TABLE sport_event (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, sport VARCHAR(100) NOT NULL, participants CLOB NOT NULL, start_date DATETIME NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('INSERT INTO sport_event (id, name, sport, participants, start_date, status, created_at) SELECT id, name, sport, participants, start_date, status, created_at FROM __temp__sport_event');
        $this->addSql('DROP TABLE __temp__sport_event');
    }
}
