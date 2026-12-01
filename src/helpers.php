<?php

declare(strict_types=1);

/**
 * Global helper functions, loaded by Composer ("files" in composer.json),
 * so they are available everywhere, including templates.
 */

if (!function_exists('e')) {
    /**
     * Escapes a value for safe output in HTML (XSS protection).
     *
     * <script> becomes &lt;script&gt;, quotes are escaped too, so the value
     * is also safe inside attributes: <input value="<?= e($x) ?>">
     */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
