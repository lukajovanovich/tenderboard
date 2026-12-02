<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testTokenIs64HexCharactersAndStableWithinSession(): void
    {
        $token = Csrf::token();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        self::assertSame($token, Csrf::token());
    }

    public function testDifferentSessionsGetDifferentTokens(): void
    {
        $first = Csrf::token();
        $_SESSION = [];

        self::assertNotSame($first, Csrf::token());
    }

    public function testAcceptsCorrectToken(): void
    {
        self::assertTrue(Csrf::isValid(Csrf::token()));
    }

    public function testRejectsWrongMissingOrNonStringToken(): void
    {
        Csrf::token();

        self::assertFalse(Csrf::isValid('pogresan-token'));
        self::assertFalse(Csrf::isValid(null));
        self::assertFalse(Csrf::isValid(['niz']));
    }

    public function testRejectsAnyTokenWhenSessionHasNone(): void
    {
        self::assertFalse(Csrf::isValid(''));
        self::assertFalse(Csrf::isValid('abc'));
    }

    public function testFieldContainsHiddenInputWithToken(): void
    {
        $html = Csrf::field();

        self::assertSame('<input type="hidden" name="_csrf" value="' . Csrf::token() . '">', $html);
    }
}
