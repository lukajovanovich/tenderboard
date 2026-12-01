<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

/**
 * Base class with small helpers shared by all controllers.
 */
abstract class Controller
{
    /** Renders a template inside the layout and returns the HTML. */
    protected function render(string $template, array $data = []): string
    {
        return View::render($template, $data);
    }

    /**
     * Sends the browser to another page. Used after every successful POST
     * (Post/Redirect/Get), so refreshing the page does not resubmit the form.
     */
    protected function redirect(string $path): string
    {
        header('Location: ' . $path, true, 302);

        return '';
    }
}
