<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thin wrapper around PHP's built-in session ($_SESSION).
 *
 * PHP sessions work like HttpSession in Java or ISession in ASP.NET:
 * the browser keeps only a random session id in a cookie, the data
 * stays on the server.
 */
final class Session
{
    private const FLASH_KEY = '_flash';

    /** Starts the session with secure cookie settings. Call once per request. */
    public static function start(bool $secureCookie = false): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Reject session ids the server never created (protects against session fixation).
        ini_set('session.use_strict_mode', '1');

        session_name('tenderboard_session');
        session_set_cookie_params([
            'lifetime' => 0,               // until the browser is closed
            'path'     => '/',
            'httponly' => true,            // JavaScript cannot read the cookie (limits XSS damage)
            'samesite' => 'Lax',           // not sent on cross-site POSTs (extra CSRF layer)
            'secure'   => $secureCookie,   // HTTPS only, enabled in production
        ]);

        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Removes all session data but keeps the session itself running. */
    public static function clear(): void
    {
        $_SESSION = [];
    }

    /**
     * Stores a message that survives exactly one redirect, e.g.
     * "Tender je sačuvan." shown on the page after POST -> redirect -> GET.
     */
    public static function flash(string $key, string $message): void
    {
        $_SESSION[self::FLASH_KEY][$key] = $message;
    }

    /** Returns the flash message and deletes it, so it is shown only once. */
    public static function getFlash(string $key): ?string
    {
        $message = $_SESSION[self::FLASH_KEY][$key] ?? null;
        unset($_SESSION[self::FLASH_KEY][$key]);

        return $message;
    }

    /**
     * Issues a new session id and deletes the old one.
     * Must be called right after login so a stolen pre-login id becomes useless.
     */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Logs out completely: clears data, deletes the cookie, destroys the session. */
    public static function destroy(): void
    {
        $_SESSION = [];

        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
            'secure'   => $params['secure'],
        ]);

        session_destroy();
    }
}
