<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260530000100 extends AbstractMigration
{
    public function isTransactional(): bool
    {
        return false;
    }

    public function getDescription(): string
    {
        return 'Create budget entries table with sample household budget data';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE budget_entries (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, amount NUMERIC(10, 2) NOT NULL, type VARCHAR(20) NOT NULL, category VARCHAR(80) NOT NULL, occurred_at DATE NOT NULL, note LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql("INSERT INTO budget_entries (title, amount, type, category, occurred_at, note, created_at, updated_at) VALUES
            ('Wynagrodzenie', 6200.00, 'income', 'salary', '2026-05-02', 'Stały miesięczny wpływ', NOW(), NOW()),
            ('Czynsz i media', 2150.00, 'expense', 'housing', '2026-05-03', 'Mieszkanie oraz opłaty eksploatacyjne', NOW(), NOW()),
            ('Zakupy spożywcze', 340.50, 'expense', 'food', '2026-05-06', 'Tygodniowe zakupy domowe', NOW(), NOW()),
            ('Bilet miesięczny', 180.00, 'expense', 'transport', '2026-05-07', 'Komunikacja miejska', NOW(), NOW()),
            ('Kurs online', 129.99, 'expense', 'education', '2026-05-10', 'Rozwój zawodowy', NOW(), NOW()),
            ('Kino', 76.00, 'expense', 'entertainment', '2026-05-12', 'Wyjście weekendowe', NOW(), NOW())");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE budget_entries');
    }
}
