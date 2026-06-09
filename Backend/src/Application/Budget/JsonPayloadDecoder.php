<?php

declare(strict_types=1);

namespace App\Application\Budget;

use Symfony\Component\HttpFoundation\Request;

final class JsonPayloadDecoder
{
    /**
     * @return array<string, mixed>
     */
    public function decode(Request $request): array
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($payload) ? $payload : [];
    }
}
