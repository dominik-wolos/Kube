<?php

declare(strict_types=1);

namespace App\Core\Controller;

use App\Entity\BudgetEntry;
use Doctrine\ORM\EntityManagerInterface;
use App\Domain\Budget\BudgetEntryRepositoryInterface;
use App\Application\Budget\MonthWindowResolver;
use App\Application\Budget\CategoriesProvider;
use App\Application\Budget\JsonPayloadDecoder;
use App\Application\Budget\BudgetEntryValidator;
use App\Application\Budget\BudgetEntryHydrator;
use App\Entity\Category;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class BudgetController extends AbstractController
{
    // Categories are now stored in DB (Category entity). Fallback provider kept for defaults.

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BudgetEntryRepositoryInterface $budgetEntries,
        private readonly MonthWindowResolver $monthWindowResolver,
        private readonly CategoriesProvider $categoriesProvider,
        private readonly JsonPayloadDecoder $decoder,
        private readonly BudgetEntryValidator $validator,
        private readonly BudgetEntryHydrator $hydrator
    )
    {
    }

    #[Route('/healthz', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json([
            'status' => 'ok',
            'service' => 'budget-backend',
        ]);
    }

    #[Route('/readyz', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        try {
            $this->entityManager->getConnection()->executeQuery('SELECT 1');
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not ready',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json([
            'status' => 'ok',
            'database' => 'ready',
        ]);
    }

    #[Route('/categories', methods: ['GET'])]
    public function categories(): JsonResponse
    {
        try {
            $items = array_map(
                fn (Category $c): array => [
                    'code' => $c->getCode(),
                    'name' => $c->getName(),
                    'monthlyLimit' => $c->getMonthlyLimit(),
                ],
                $this->entityManager->getRepository(Category::class)
                    ->createQueryBuilder('c')
                    ->orderBy('c.name', 'ASC')
                    ->getQuery()
                    ->getResult()
            );
        } catch (\Throwable) {
            // Fallback to static provider if DB is down
            $items = $this->categoriesProvider->all();
        }

        return $this->json(['items' => $items]);
    }

    #[Route('/transactions', methods: ['GET'])]
    public function transactions(Request $request): JsonResponse
    {
        [$startDate, $endDate, $month] = $this->monthWindowResolver->resolve($request->query->get('month'));

        try {
            $entries = $this->budgetEntries->findByOccurredBetween($startDate, $endDate);
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json([
            'month' => $month,
            'items' => array_map(fn (BudgetEntry $entry): array => $this->normalizeEntry($entry), $entries),
            'summary' => $this->summarize($entries, $month),
        ]);
    }

    #[Route('/transactions', methods: ['POST'])]
    public function createTransaction(Request $request): JsonResponse
    {
        $payload = $this->decoder->decode($request);
        $validation = $this->validator->validate($payload);

        if ($validation !== []) {
            return $this->json(['errors' => $validation], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $entry = new BudgetEntry();
        $this->hydrator->hydrate($entry, $payload);

        try {
            $this->entityManager->persist($entry);
            $this->entityManager->flush();
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json([
            'item' => $this->normalizeEntry($entry),
        ], Response::HTTP_CREATED);
    }

    #[Route('/transactions/{id}', methods: ['PUT'])]
    public function updateTransaction(int $id, Request $request): JsonResponse
    {
        try {
            $entry = $this->findEntry($id);
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if (!$entry instanceof BudgetEntry) {
            return $this->json(['message' => 'Transaction not found'], Response::HTTP_NOT_FOUND);
        }

        $payload = $this->decoder->decode($request);
        $validation = $this->validator->validate($payload);

        if ($validation !== []) {
            return $this->json(['errors' => $validation], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->hydrator->hydrate($entry, $payload);
        try {
            $this->entityManager->flush();
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json([
            'item' => $this->normalizeEntry($entry),
        ]);
    }

    #[Route('/transactions/{id}', methods: ['DELETE'])]
    public function deleteTransaction(int $id): JsonResponse
    {
        try {
            $entry = $this->findEntry($id);
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        if (!$entry instanceof BudgetEntry) {
            return $this->json(['message' => 'Transaction not found'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->entityManager->remove($entry);
            $this->entityManager->flush();
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/summary', methods: ['GET'])]
    public function summary(Request $request): JsonResponse
    {
        [$startDate, $endDate, $month] = $this->monthWindowResolver->resolve($request->query->get('month'));

        try {
            $entries = $this->budgetEntries->findByOccurredBetween($startDate, $endDate);
        } catch (\Throwable) {
            return $this->json([
                'status' => 'error',
                'message' => 'Database is not available',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->json($this->summarize($entries, $month));
    }

    /**
     * @return array{\DateTimeImmutable, \DateTimeImmutable, string}
     */
    private function resolveMonthWindow(?string $requestedMonth): array { return $this->monthWindowResolver->resolve($requestedMonth); }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(Request $request): array { return $this->decoder->decode($request); }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, string>
     */
    private function validatePayload(array $payload): array { return $this->validator->validate($payload); }

    /**
     * @param array<string, mixed> $payload
     */
    private function hydrateEntry(BudgetEntry $entry, array $payload): void { $this->hydrator->hydrate($entry, $payload); }

    private function findEntry(int $id): ?BudgetEntry
    {
        $entry = $this->entityManager->getRepository(BudgetEntry::class)->find($id);

        return $entry instanceof BudgetEntry ? $entry : null;
    }

    /**
     * @param BudgetEntry[] $entries
     *
     * @return array<string, mixed>
     */
    private function summarize(array $entries, string $month): array
    {
        $income = 0.0;
        $expense = 0.0;
        $categoryTotals = [];
        $largestExpense = null;

        foreach ($entries as $entry) {
            $amount = (float) $entry->getAmount();
            $categoryCode = $entry->getCategory()->getCode();

            $categoryTotals[$categoryCode] ??= [
                'category' => $categoryCode,
                'income' => 0.0,
                'expense' => 0.0,
                'balance' => 0.0,
                'monthlyLimit' => $entry->getCategory()->getMonthlyLimit(),
            ];

            if ($entry->getType() === BudgetEntry::TYPE_INCOME) {
                $income += $amount;
                $categoryTotals[$categoryCode]['income'] += $amount;
                $categoryTotals[$categoryCode]['balance'] += $amount;

                continue;
            }

            $expense += $amount;
            $categoryTotals[$categoryCode]['expense'] += $amount;
            $categoryTotals[$categoryCode]['balance'] -= $amount;

            if ($largestExpense === null || $amount > (float) $largestExpense['amount']) {
                $largestExpense = $this->normalizeEntry($entry);
            }
        }

        usort(
            $categoryTotals,
            fn (array $left, array $right): int => $right['expense'] <=> $left['expense'],
        );

        return [
            'month' => $month,
            'income' => round($income, 2),
            'expense' => round($expense, 2),
            'balance' => round($income - $expense, 2),
            'savingsRate' => $income > 0 ? round((($income - $expense) / $income) * 100, 1) : 0.0,
            'transactionCount' => count($entries),
            'largestExpense' => $largestExpense,
            'categoryTotals' => array_values(array_map(
                fn (array $total): array => [
                    ...$total,
                    'income' => round($total['income'], 2),
                    'expense' => round($total['expense'], 2),
                    'balance' => round($total['balance'], 2),
                ],
                $categoryTotals,
            )),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeEntry(BudgetEntry $entry): array
    {
        return [
            'id' => $entry->getId(),
            'title' => $entry->getTitle(),
            'amount' => (float) $entry->getAmount(),
            'type' => $entry->getType(),
            'category' => $entry->getCategory()->getCode(),
            'occurredAt' => $entry->getOccurredAt()->format('Y-m-d'),
            'note' => $entry->getNote(),
            'createdAt' => $entry->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'updatedAt' => $entry->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        ];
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

    private function isSupportedType(string $type): bool { return in_array($type, [BudgetEntry::TYPE_INCOME, BudgetEntry::TYPE_EXPENSE], true); }

    private function isPositiveAmount(mixed $value): bool { return is_numeric($value) && (float) $value > 0; }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $v = trim($value);
        if ($v === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) !== 1) {
            return null;
        }

        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return $d instanceof \DateTimeImmutable && $d->format('Y-m-d') === $v ? $d : null;
    }

    private function limitForCategory(string $category): ?int { return $this->categoriesProvider->monthlyLimitFor($category); }
}
