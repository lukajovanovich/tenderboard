<?php

declare(strict_types=1);

namespace App\Core;

/**
 * CSRF protection with a secret token per session.
 *
 * The attack: while you are logged in, an evil site makes your browser POST
 * to /tenders/5/delete. The browser sends your session cookie automatically.
 * The defense: every form also carries a random token that only our pages know.
 * The evil site cannot read our pages, so it cannot send the right token.
 */
final class Csrf
{
    public const FIELD = '_csrf';
    private const SESSION_KEY = '_csrf_token';

    /** Returns this session's token, creating it on first use. */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);

        if (!is_string($token)) {
            // 32 bytes from a cryptographically secure source -> 64 hex characters.
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /** Hidden input to put inside every <form method="post">. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . e(self::token()) . '">';
    }

    public static function isValid(mixed $submitted): bool
    {
        $expected = Session::get(self::SESSION_KEY);

        // hash_equals compares in constant time, so the response time
        // does not leak how many leading characters were correct.
        return is_string($expected) && is_string($submitted) && hash_equals($expected, $submitted);
    }
}
