<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611132000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add limit_modification_request table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE limit_modification_request (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, user_id INTEGER NOT NULL, limit_type VARCHAR(30) NOT NULL, old_value NUMERIC(12, 2) DEFAULT NULL, new_value NUMERIC(12, 2) DEFAULT NULL, requested_at DATETIME NOT NULL, effective_at DATETIME NOT NULL, applied BOOLEAN NOT NULL, CONSTRAINT FK_8F9E2A1BA76ED395 FOREIGN KEY (user_id) REFERENCES utilisateur (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_8F9E2A1BA76ED395 ON limit_modification_request (user_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE limit_modification_request');
    }
}
