<?php

declare(strict_types=1);

namespace App\Application\Budget;

final class CategoriesProvider
{
    /**
     * @var array<int, array{code:string,name:string,monthlyLimit:int|null}>
     */
    private const CATEGORIES = [
        ['code' => 'housing', 'name' => 'Mieszkanie', 'monthlyLimit' => 2200],
        ['code' => 'food', 'name' => 'Jedzenie', 'monthlyLimit' => 1600],
        ['code' => 'transport', 'name' => 'Transport', 'monthlyLimit' => 650],
        ['code' => 'health', 'name' => 'Zdrowie', 'monthlyLimit' => 450],
        ['code' => 'education', 'name' => 'Edukacja', 'monthlyLimit' => 500],
        ['code' => 'entertainment', 'name' => 'Rozrywka', 'monthlyLimit' => 400],
        ['code' => 'salary', 'name' => 'Wynagrodzenie', 'monthlyLimit' => null],
        ['code' => 'other', 'name' => 'Inne', 'monthlyLimit' => 500],
    ];

    /**
     * @return array<int, array{code:string,name:string,monthlyLimit:int|null}>
     */
    public function all(): array
    {
        return self::CATEGORIES;
    }

    public function monthlyLimitFor(string $category): ?int
    {
        foreach (self::CATEGORIES as $definition) {
            if ($definition['code'] === $category) {
                return is_int($definition['monthlyLimit']) ? $definition['monthlyLimit'] : null;
            }
        }

        return null;
    }
}
