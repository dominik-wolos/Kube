<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260602000200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add current month sample budget entries for the application dashboard';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("INSERT INTO budget_entries (title, amount, type, category_id, occurred_at, note, created_at, updated_at) VALUES
            ('Wynagrodzenie', 6400.00, 'income', (SELECT id FROM categories WHERE code = 'salary'), '2026-06-01', 'Stały miesięczny wpływ', NOW(), NOW()),
            ('Czynsz i media', 2180.00, 'expense', (SELECT id FROM categories WHERE code = 'housing'), '2026-06-02', 'Mieszkanie oraz media', NOW(), NOW()),
            ('Zakupy spożywcze', 286.40, 'expense', (SELECT id FROM categories WHERE code = 'food'), '2026-06-02', 'Zakupy na początek miesiąca', NOW(), NOW()),
            ('Bilet miesięczny', 180.00, 'expense', (SELECT id FROM categories WHERE code = 'transport'), '2026-06-02', 'Komunikacja miejska', NOW(), NOW())");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM budget_entries WHERE occurred_at BETWEEN '2026-06-01' AND '2026-06-30' AND title IN ('Wynagrodzenie', 'Czynsz i media', 'Zakupy spożywcze', 'Bilet miesięczny')");
    }
}

