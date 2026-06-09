<?php

declare(strict_types=1);

namespace App\Application\Budget;

use App\Entity\BudgetEntry;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;

final class BudgetEntryHydrator
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function hydrate(BudgetEntry $entry, array $payload): void
    {
        $entry->setTitle($this->cleanString($payload['title'] ?? ''));
        $entry->setAmount(number_format((float) ($payload['amount'] ?? 0), 2, '.', ''));
        $entry->setType($this->cleanString($payload['type'] ?? BudgetEntry::TYPE_EXPENSE));
        $category = $this->resolveCategoryByCode($this->cleanString($payload['category'] ?? ''));
        $entry->setCategory($category);
        $entry->setOccurredAt($this->parseDate($payload['occurredAt'] ?? null) ?? new \DateTimeImmutable());
        $entry->setNote($this->nullableString($payload['note'] ?? null));
    }

    private function cleanString(mixed $value): string
    {
        return trim((string) $value);
    }

    private function nullableString(mixed $value): ?string
    {
        $cleaned = $this->cleanString($value);

        return $cleaned === '' ? null : $cleaned;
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

    private function resolveCategoryByCode(string $code): Category
    {
        // Try exact code
        $repo = $this->entityManager->getRepository(Category::class);
        $category = $repo->findOneBy(['code' => $code]);

        if ($category instanceof Category) {
            return $category;
        }

        // Fallback to a managed 'other' category. Create & persist if missing.
        $fallback = $repo->findOneBy(['code' => 'other']);
        if ($fallback instanceof Category) {
            return $fallback;
        }

        $other = new Category();
        $other->setCode('other');
        $other->setName('Other');
        $this->entityManager->persist($other); // ensure managed relation (no cascade defined)

        return $other;
    }
}
