<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Input validation and pagination helpers.
 */
final class Validator
{
    public static function requireNonEmptyString(
        array $data,
        string $field,
        int $maxLength,
        array &$errors,
        ?string $label = null
    ): string {
        $name = $label ?? $field;
        $value = $data[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            $errors[$field] = "{$name} is required";
            return '';
        }

        $trimmed = trim($value);
        if (mb_strlen($trimmed) > $maxLength) {
            $errors[$field] = "{$name} must not exceed {$maxLength} characters";
        }

        return $trimmed;
    }

    public static function optionalString(
        array $data,
        string $field,
        int $maxLength,
        array &$errors
    ): ?string {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }

        if (!is_string($data[$field])) {
            $errors[$field] = "{$field} must be a string";
            return null;
        }

        $trimmed = trim($data[$field]);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > $maxLength) {
            $errors[$field] = "{$field} must not exceed {$maxLength} characters";
        }

        return $trimmed;
    }

    public static function parsePositiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $int = (int) $value;
            return $int > 0 ? $int : null;
        }

        return null;
    }

    public static function pagination(Request $request, int $defaultLimit = 12, int $maxLimit = 100): array
    {
        $page = self::parsePositiveInt($request->query('page')) ?? 1;
        $limit = self::parsePositiveInt($request->query('limit')) ?? $defaultLimit;
        $limit = min($limit, $maxLimit);
        $offset = ($page - 1) * $limit;

        return [$page, $limit, $offset];
    }
}
