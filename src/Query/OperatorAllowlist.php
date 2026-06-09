<?php
namespace App\Query;

/** Allowlist operator filter. Operator di luar daftar -> ditolak. */
final class OperatorAllowlist
{
    public const OPERATORS = ['=', '!=', '<', '>', '<=', '>=', 'LIKE', 'IN', 'IS NULL', 'BETWEEN'];

    /** @return string[] Single source of truth daftar operator. */
    public static function all(): array
    {
        return self::OPERATORS;
    }

    public static function isAllowed(string $op): bool
    {
        return in_array($op, self::OPERATORS, true);
    }
}
