<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260602000100 extends AbstractMigration
{
    public function isTransactional(): bool
    {
        return false;
    }

    public function getDescription(): string
    {
        return 'Add budget categories table and connect budget entries to categories';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE categories (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(80) NOT NULL, name VARCHAR(255) NOT NULL, monthly_limit INT DEFAULT NULL, UNIQUE INDEX uniq_category_code (code), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql("INSERT INTO categories (code, name, monthly_limit) VALUES
            ('housing', 'Mieszkanie', 2200),
            ('food', 'Jedzenie', 1600),
            ('transport', 'Transport', 650),
            ('health', 'Zdrowie', 450),
            ('education', 'Edukacja', 500),
            ('entertainment', 'Rozrywka', 400),
            ('salary', 'Wynagrodzenie', NULL),
            ('other', 'Inne', 500)");

        $this->addSql('ALTER TABLE budget_entries ADD category_id INT DEFAULT NULL');
        $this->addSql('UPDATE budget_entries entry INNER JOIN categories category ON category.code = entry.category SET entry.category_id = category.id');
        $this->addSql("UPDATE budget_entries entry SET entry.category_id = (SELECT id FROM categories WHERE code = 'other' LIMIT 1) WHERE entry.category_id IS NULL");
        $this->addSql('ALTER TABLE budget_entries MODIFY category_id INT NOT NULL');
        $this->addSql('ALTER TABLE budget_entries ADD CONSTRAINT FK_7C7A69212469DE2 FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT');
        $this->addSql('CREATE INDEX IDX_7C7A69212469DE2 ON budget_entries (category_id)');
        $this->addSql('ALTER TABLE budget_entries DROP category');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE budget_entries ADD category VARCHAR(80) DEFAULT NULL');
        $this->addSql('UPDATE budget_entries entry INNER JOIN categories category ON category.id = entry.category_id SET entry.category = category.code');
        $this->addSql("UPDATE budget_entries SET category = 'other' WHERE category IS NULL");
        $this->addSql('ALTER TABLE budget_entries MODIFY category VARCHAR(80) NOT NULL');
        $this->addSql('ALTER TABLE budget_entries DROP FOREIGN KEY FK_7C7A69212469DE2');
        $this->addSql('DROP INDEX IDX_7C7A69212469DE2 ON budget_entries');
        $this->addSql('ALTER TABLE budget_entries DROP category_id');
        $this->addSql('DROP TABLE categories');
    }
}
