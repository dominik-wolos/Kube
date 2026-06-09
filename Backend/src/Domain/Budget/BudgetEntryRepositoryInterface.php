<?php

declare(strict_types=1);

namespace App\Domain\Budget;

use App\Entity\BudgetEntry;

/**
 * Domain repository for accessing budget entries.
 *
 * Note: Currently returns Doctrine entities for minimal change. This can be
 * adapted to pure domain models later without changing controllers.
 */
interface BudgetEntryRepositoryInterface
{
    /**
     * @return BudgetEntry[]
     */
    public function findByOccurredBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): array;
}
