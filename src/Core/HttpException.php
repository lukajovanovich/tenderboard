<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * An error that maps directly to an HTTP status code (404, 403, 405...).
 *
 * Thrown anywhere in the app, caught once in public/index.php,
 * which renders the matching error page.
 */
final class HttpException extends RuntimeException
{
    /**
     * @param list<string> $allowedMethods only used for 405, sent in the Allow header
     */
    public function __construct(
        public readonly int $status,
        string $message = '',
        public readonly array $allowedMethods = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function notFound(string $message = 'Stranica nije pronađena.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'Nemate dozvolu za ovu akciju.'): self
    {
        return new self(403, $message);
    }
}
