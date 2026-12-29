<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261229004833 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds clients, and links every invoice to one.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE client (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(40) DEFAULT NULL)');
        // Invoices made before clients existed get a placeholder client, because every invoice now needs one.
        $this->addSql("INSERT INTO client (name, email) SELECT 'Unknown client', 'unknown@example.com' WHERE EXISTS (SELECT 1 FROM invoice)");
        $this->addSql('CREATE TEMPORARY TABLE __temp__invoice AS SELECT id FROM invoice');
        $this->addSql('DROP TABLE invoice');
        $this->addSql('CREATE TABLE invoice (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, client_id INTEGER NOT NULL, CONSTRAINT FK_9065174419EB6921 FOREIGN KEY (client_id) REFERENCES client (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO invoice (id, client_id) SELECT id, (SELECT MIN(id) FROM client) FROM __temp__invoice');
        $this->addSql('DROP TABLE __temp__invoice');
        $this->addSql('CREATE INDEX IDX_9065174419EB6921 ON invoice (client_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE client');
        $this->addSql('CREATE TEMPORARY TABLE __temp__invoice AS SELECT id FROM invoice');
        $this->addSql('DROP TABLE invoice');
        $this->addSql('CREATE TABLE invoice (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL)');
        $this->addSql('INSERT INTO invoice (id) SELECT id FROM __temp__invoice');
        $this->addSql('DROP TABLE __temp__invoice');
    }
}
