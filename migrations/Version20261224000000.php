<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link each claim to the member who sent it';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE claim ADD claimant_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE claim ADD CONSTRAINT FK_A769DE279F409843 FOREIGN KEY (claimant_id) REFERENCES user (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_A769DE279F409843 ON claim (claimant_id)');
        // Attach the existing claims to their account, using the email.
        $this->addSql('UPDATE claim c INNER JOIN user u ON u.email = c.claimant_email SET c.claimant_id = u.id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE claim DROP FOREIGN KEY FK_A769DE279F409843');
        $this->addSql('DROP INDEX IDX_A769DE279F409843 ON claim');
        $this->addSql('ALTER TABLE claim DROP claimant_id');
    }
}
