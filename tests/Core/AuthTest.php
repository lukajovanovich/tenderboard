<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Auth;
use App\Core\Session;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testGuestByDefault(): void
    {
        self::assertFalse(Auth::check());
        self::assertNull(Auth::id());
        self::assertNull(Auth::name());
    }

    public function testLoginStoresCompany(): void
    {
        Auth::login(7, 'Gradnja doo');

        self::assertTrue(Auth::check());
        self::assertSame(7, Auth::id());
        self::assertSame('Gradnja doo', Auth::name());
    }

    public function testLogoutClearsEverythingIncludingCsrfToken(): void
    {
        Auth::login(7, 'Gradnja doo');
        Session::set('_csrf_token', 'abc');

        Auth::logout();

        self::assertFalse(Auth::check());
        self::assertSame([], $_SESSION);
    }

    public function testNonIntegerIdInSessionIsNotTrusted(): void
    {
        $_SESSION['company_id'] = '7';

        self::assertFalse(Auth::check());
    }
}
