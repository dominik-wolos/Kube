<?php

declare(strict_types=1);

namespace App\Infrastructure\Budget;

use App\Domain\Budget\BudgetEntryRepositoryInterface;
use App\Entity\BudgetEntry;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

class DoctrineBudgetEntryRepository implements BudgetEntryRepositoryInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return BudgetEntry[]
     */
    public function findByOccurredBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('entry')
            ->from(BudgetEntry::class, 'entry')
            ->andWhere('entry.occurredAt >= :startDate')
            ->andWhere('entry.occurredAt < :endDate')
            ->setParameter('startDate', $start, Types::DATE_IMMUTABLE)
            ->setParameter('endDate', $end, Types::DATE_IMMUTABLE)
            ->orderBy('entry.occurredAt', 'DESC')
            ->addOrderBy('entry.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
