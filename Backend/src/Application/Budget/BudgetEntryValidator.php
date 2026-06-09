<?php

declare(strict_types=1);

namespace App\Application\Budget;

use App\Entity\BudgetEntry;

final class BudgetEntryValidator
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, string>
     */
    public function validate(array $payload): array
    {
        $errors = [];

        if ($this->cleanString($payload['title'] ?? '') === '') {
            $errors['title'] = 'Title is required.';
        }

        if (!$this->isSupportedType($this->cleanString($payload['type'] ?? ''))) {
            $errors['type'] = 'Type must be income or expense.';
        }

        if ($this->cleanString($payload['category'] ?? '') === '') {
            $errors['category'] = 'Category is required.';
        }

        if (!$this->isPositiveAmount($payload['amount'] ?? null)) {
            $errors['amount'] = 'Amount must be greater than zero.';
        }

        if (!$this->parseDate($payload['occurredAt'] ?? null) instanceof \DateTimeImmutable) {
            $errors['occurredAt'] = 'Date must use YYYY-MM-DD format.';
        }

        return $errors;
    }

    private function cleanString(mixed $value): string
    {
        return trim((string) $value);
    }

    private function isSupportedType(string $type): bool
    {
        return in_array($type, [BudgetEntry::TYPE_INCOME, BudgetEntry::TYPE_EXPENSE], true);
    }

    private function isPositiveAmount(mixed $value): bool
    {
        return is_numeric($value) && (float) $value > 0;
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }
}
