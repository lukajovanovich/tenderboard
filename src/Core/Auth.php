<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Who is logged in. Only the company id and name live in the session;
 * everything else is read from the database when needed.
 */
final class Auth
{
    private const ID_KEY = 'company_id';
    private const NAME_KEY = 'company_name';

    public static function login(int $companyId, string $companyName): void
    {
        // New session id on login: an id an attacker planted before login is now worthless.
        Session::regenerate();
        Session::set(self::ID_KEY, $companyId);
        Session::set(self::NAME_KEY, $companyName);
    }

    public static function logout(): void
    {
        // Drop all data (including the CSRF token) and switch to a fresh session id.
        // The session itself stays active, so a "you are logged out" flash message still works.
        Session::clear();
        Session::regenerate();
    }

    public static function id(): ?int
    {
        $id = Session::get(self::ID_KEY);

        return is_int($id) ? $id : null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function name(): ?string
    {
        $name = Session::get(self::NAME_KEY);

        return is_string($name) ? $name : null;
    }
}
