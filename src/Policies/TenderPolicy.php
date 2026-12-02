<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Who may do what with a tender. Kept as a tiny pure class so the rule
 * lives in one place and can be unit tested without a database or HTTP.
 */
final class TenderPolicy
{
    /** Only the company that published a tender may edit, close or delete it. */
    public static function canManage(array $tender, ?int $companyId): bool
    {
        return $companyId !== null && (int) $tender['company_id'] === $companyId;
    }

    /** A tender accepts offers only while it is open and its deadline has not passed. */
    public static function isActive(array $tender, ?\DateTimeImmutable $today = null): bool
    {
        $today ??= new \DateTimeImmutable('today');

        return $tender['status'] === 'open' && $tender['deadline'] >= $today->format('Y-m-d');
    }
}
