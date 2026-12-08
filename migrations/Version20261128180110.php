<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128180110 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE item_match (id INT AUTO_INCREMENT NOT NULL, score INT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, lost_item_id INT NOT NULL, found_item_id INT NOT NULL, UNIQUE INDEX uniq_match_pair (lost_item_id, found_item_id), INDEX IDX_50FCDED526954510 (lost_item_id), INDEX IDX_50FCDED5B975C6E8 (found_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, message VARCHAR(255) NOT NULL, type VARCHAR(20) NOT NULL, link VARCHAR(255) DEFAULT NULL, seen TINYINT NOT NULL, created_at DATETIME NOT NULL, recipient_id INT NOT NULL, INDEX IDX_BF5476CAE92F8F78 (recipient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE item_match ADD CONSTRAINT FK_50FCDED526954510 FOREIGN KEY (lost_item_id) REFERENCES item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE item_match ADD CONSTRAINT FK_50FCDED5B975C6E8 FOREIGN KEY (found_item_id) REFERENCES item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE item_match DROP FOREIGN KEY FK_50FCDED526954510');
        $this->addSql('ALTER TABLE item_match DROP FOREIGN KEY FK_50FCDED5B975C6E8');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('DROP TABLE item_match');
        $this->addSql('DROP TABLE notification');
    }
}
