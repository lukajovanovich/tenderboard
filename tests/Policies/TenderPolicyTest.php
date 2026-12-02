<?php

declare(strict_types=1);

namespace Tests\Policies;

use App\Policies\TenderPolicy;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class TenderPolicyTest extends TestCase
{
    private const TENDER = ['company_id' => 5, 'status' => 'open', 'deadline' => '2026-12-10'];

    public function testOwnerCanManage(): void
    {
        self::assertTrue(TenderPolicy::canManage(self::TENDER, 5));
    }

    public function testOtherCompanyCannotManage(): void
    {
        self::assertFalse(TenderPolicy::canManage(self::TENDER, 6));
    }

    public function testGuestCannotManage(): void
    {
        self::assertFalse(TenderPolicy::canManage(self::TENDER, null));
    }

    public function testCompanyIdFromDatabaseAsStringStillMatches(): void
    {
        self::assertTrue(TenderPolicy::canManage(['company_id' => '5'] + self::TENDER, 5));
    }

    public function testOpenTenderBeforeDeadlineIsActive(): void
    {
        self::assertTrue(TenderPolicy::isActive(self::TENDER, new DateTimeImmutable('2026-12-01')));
    }

    public function testTenderIsStillActiveOnDeadlineDay(): void
    {
        self::assertTrue(TenderPolicy::isActive(self::TENDER, new DateTimeImmutable('2026-12-10')));
    }

    public function testTenderAfterDeadlineIsNotActive(): void
    {
        self::assertFalse(TenderPolicy::isActive(self::TENDER, new DateTimeImmutable('2026-12-11')));
    }

    public function testClosedTenderIsNotActive(): void
    {
        self::assertFalse(TenderPolicy::isActive(['status' => 'closed'] + self::TENDER, new DateTimeImmutable('2026-12-01')));
    }
}
