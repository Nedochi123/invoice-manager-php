<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261229170841 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds accounts, gives every client an owner, and adds invoice dates.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password_hash VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_88BDF3E9E7927C74 ON app_user (email)');
        // Clients made before sign-in existed go to a demo account. '!' matches no password, so it stays locked until
        // someone runs: php bin/console app:set-password demo@example.com
        $this->addSql("INSERT INTO app_user (email, password_hash) SELECT 'demo@example.com', '!' WHERE EXISTS (SELECT 1 FROM client)");
        $this->addSql('CREATE TEMPORARY TABLE __temp__client AS SELECT id, name, email, phone FROM client');
        $this->addSql('DROP TABLE client');
        $this->addSql('CREATE TABLE client (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(40) DEFAULT NULL, owner_id INTEGER NOT NULL, CONSTRAINT FK_C74404557E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO client (id, name, email, phone, owner_id) SELECT id, name, email, phone, (SELECT MIN(id) FROM app_user) FROM __temp__client');
        $this->addSql('DROP TABLE __temp__client');
        $this->addSql('CREATE INDEX IDX_C74404557E3C61F9 ON client (owner_id)');
        // Old invoices become due in 14 days. Those with a payment must already have been sent; the rest become drafts.
        $this->addSql('CREATE TEMPORARY TABLE __temp__invoice AS SELECT id, client_id FROM invoice');
        $this->addSql('DROP TABLE invoice');
        $this->addSql('CREATE TABLE invoice (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, sent_at DATETIME DEFAULT NULL, cancelled_at DATETIME DEFAULT NULL, due_on DATE NOT NULL, client_id INTEGER NOT NULL, CONSTRAINT FK_9065174419EB6921 FOREIGN KEY (client_id) REFERENCES client (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql("INSERT INTO invoice (id, client_id, due_on, sent_at) SELECT id, client_id, DATE('now', '+14 days'), (SELECT MIN(paid_at) FROM payment WHERE payment.invoice_id = __temp__invoice.id) FROM __temp__invoice");
        $this->addSql('DROP TABLE __temp__invoice');
        $this->addSql('CREATE INDEX IDX_9065174419EB6921 ON invoice (client_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE app_user');
        $this->addSql('CREATE TEMPORARY TABLE __temp__client AS SELECT id, name, email, phone FROM client');
        $this->addSql('DROP TABLE client');
        $this->addSql('CREATE TABLE client (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(40) DEFAULT NULL)');
        $this->addSql('INSERT INTO client (id, name, email, phone) SELECT id, name, email, phone FROM __temp__client');
        $this->addSql('DROP TABLE __temp__client');
        $this->addSql('CREATE TEMPORARY TABLE __temp__invoice AS SELECT id, client_id FROM invoice');
        $this->addSql('DROP TABLE invoice');
        $this->addSql('CREATE TABLE invoice (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, client_id INTEGER NOT NULL, CONSTRAINT FK_9065174419EB6921 FOREIGN KEY (client_id) REFERENCES client (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO invoice (id, client_id) SELECT id, client_id FROM __temp__invoice');
        $this->addSql('DROP TABLE __temp__invoice');
        $this->addSql('CREATE INDEX IDX_9065174419EB6921 ON invoice (client_id)');
    }
}
