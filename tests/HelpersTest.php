<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testFormatDate(): void
    {
        self::assertSame('31.12.2026.', format_date('2026-12-31'));
        self::assertSame('01.12.2026.', format_date('2026-12-01 18:30:00'));
        self::assertSame('', format_date(null));
    }

    public function testFormatMoney(): void
    {
        self::assertSame('1.500.000,00 RSD', format_money('1500000.00'));
        self::assertSame('0,00 RSD', format_money('0'));
        self::assertSame('—', format_money(null));
    }

    public function testTenderBadge(): void
    {
        self::assertStringContainsString('Zatvoren', tender_badge(['status' => 'closed', 'deadline' => '2099-01-01']));
        self::assertStringContainsString('Otvoren', tender_badge(['status' => 'open', 'deadline' => '2099-01-01']));
        self::assertStringContainsString('Istekao', tender_badge(['status' => 'open', 'deadline' => '2000-01-01']));
    }

    public function testFieldHelpers(): void
    {
        $errors = ['title' => 'Ovo polje je <obavezno>.'];

        self::assertSame('form-control is-invalid', field_class($errors, 'title'));
        self::assertSame('form-select', field_class($errors, 'city', 'form-select'));
        self::assertSame('<div class="invalid-feedback">Ovo polje je &lt;obavezno&gt;.</div>', field_error($errors, 'title'));
        self::assertSame('', field_error($errors, 'city'));
    }
}
