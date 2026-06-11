<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611125100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add gaming_limits and wallet_transaction tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE gaming_limits (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner_id INTEGER NOT NULL, daily_deposit_limit NUMERIC(12, 2) DEFAULT NULL, weekly_deposit_limit NUMERIC(12, 2) DEFAULT NULL, daily_bet_limit NUMERIC(12, 2) DEFAULT NULL, weekly_bet_limit NUMERIC(12, 2) DEFAULT NULL, CONSTRAINT FK_5A2BDB47E3C61F9 FOREIGN KEY (owner_id) REFERENCES utilisateur (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5A2BDB47E3C61F9 ON gaming_limits (owner_id)');
        $this->addSql('CREATE TABLE wallet_transaction (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, wallet_id INTEGER NOT NULL, type VARCHAR(20) NOT NULL, amount NUMERIC(12, 2) NOT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_7DAF972712520F3 FOREIGN KEY (wallet_id) REFERENCES wallet (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_7DAF972712520F3 ON wallet_transaction (wallet_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE wallet_transaction');
        $this->addSql('DROP TABLE gaming_limits');
    }
}
