<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Admin special dates: extra seatings outside the Fri/Sat schedule';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE special_date (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, seating_date DATE NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SPECIAL_DATE_SEATING_DATE ON special_date (seating_date)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE special_date');
    }
}
