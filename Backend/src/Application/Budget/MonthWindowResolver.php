<?php

declare(strict_types=1);

namespace App\Application\Budget;

final class MonthWindowResolver
{
    /**
     * @return array{0:\DateTimeImmutable,1:\DateTimeImmutable,2:string}
     */
    public function resolve(?string $requestedMonth): array
    {
        $month = $requestedMonth;

        if (!is_string($month) || preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            $month = (new \DateTimeImmutable('first day of this month'))->format('Y-m');
        }

        $startDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');

        if (!$startDate instanceof \DateTimeImmutable || $startDate->format('Y-m') !== $month) {
            $startDate = new \DateTimeImmutable('first day of this month');
            $month = $startDate->format('Y-m');
        }

        $endDate = $startDate->modify('first day of next month');

        return [$startDate, $endDate, $month];
    }
}
