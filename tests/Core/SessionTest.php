<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Session;
use PHPUnit\Framework\TestCase;

/**
 * Tests only the data methods. We never call Session::start() here,
 * because a real session needs HTTP headers; the methods work on $_SESSION directly.
 */
final class SessionTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testSetGetHasRemove(): void
    {
        self::assertFalse(Session::has('company_id'));
        self::assertSame('default', Session::get('company_id', 'default'));

        Session::set('company_id', 5);
        self::assertTrue(Session::has('company_id'));
        self::assertSame(5, Session::get('company_id'));

        Session::remove('company_id');
        self::assertFalse(Session::has('company_id'));
    }

    public function testFlashMessageIsReturnedOnlyOnce(): void
    {
        Session::flash('success', 'Tender je sačuvan.');

        self::assertSame('Tender je sačuvan.', Session::getFlash('success'));
        self::assertNull(Session::getFlash('success'));
    }

    public function testFlashMessagesAreIndependentByKey(): void
    {
        Session::flash('success', 'OK');
        Session::flash('error', 'Greška');

        self::assertSame('Greška', Session::getFlash('error'));
        self::assertSame('OK', Session::getFlash('success'));
    }

    public function testMissingFlashReturnsNull(): void
    {
        self::assertNull(Session::getFlash('nothing'));
    }

    public function testDestroyClearsData(): void
    {
        Session::set('company_id', 5);

        Session::destroy();

        self::assertSame([], $_SESSION);
    }
}
