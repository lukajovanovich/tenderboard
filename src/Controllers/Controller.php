<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\View;

/**
 * Base class with small helpers shared by all controllers.
 */
abstract class Controller
{
    /** Renders a template inside the layout and returns the HTML. */
    protected function render(string $template, array $data = [], int $status = 200): string
    {
        http_response_code($status);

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

    /**
     * Returns the logged-in company's id, or stops the request with 401.
     * public/index.php turns 401 into a redirect to the login page.
     */
    protected function requireAuth(): int
    {
        return Auth::id() ?? throw new HttpException(401, 'Morate biti prijavljeni da biste pristupili ovoj stranici.');
    }
}
