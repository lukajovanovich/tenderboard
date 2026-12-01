<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Renders PHP template files from the views/ folder into an HTML string.
 *
 * A template is a plain .php file with HTML and small bits of PHP.
 * Every value printed in a template must go through e() to prevent XSS.
 */
final class View
{
    private static string $path = '';

    public static function setPath(string $path): void
    {
        self::$path = rtrim($path, '/\\');
    }

    /**
     * Renders a template and wraps it in a layout.
     *
     * @param string      $template e.g. "tenders/index" -> views/tenders/index.php
     * @param array       $data     becomes variables in the template: ['title' => 'x'] -> $title
     * @param string|null $layout   null renders the template without a layout
     */
    public static function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = self::renderFile($template, $data);

        if ($layout === null) {
            return $content;
        }

        // The layout prints $content where the page body goes.
        return self::renderFile($layout, [...$data, 'content' => $content]);
    }

    private static function renderFile(string $template, array $data): string
    {
        // Only simple names like "tenders/index", so "../../.env" can never be included.
        if (preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $template) !== 1) {
            throw new InvalidArgumentException("Invalid template name: {$template}");
        }

        $file = self::$path . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Template not found: {$template}");
        }

        // Capture everything the template echoes into a string (output buffering).
        ob_start();
        try {
            // A static closure gives the template its own clean scope:
            // it only sees the variables from $data, not our local ones or $this.
            (static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, $data);

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
