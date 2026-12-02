<?php

declare(strict_types=1);

/**
 * Front controller: the single entry point for every HTTP request.
 *
 * Apache (.htaccess) or the PHP dev server sends every URL here.
 * This file boots the app, hands the request to the Router,
 * and turns errors into proper error pages.
 */

use App\Core\Csrf;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

// When running under `php -S`, let the dev server serve real files (css, images) itself.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$root = dirname(__DIR__);

// Composer's autoloader: maps App\Core\Router to src/Core/Router.php (PSR-4).
require $root . '/vendor/autoload.php';

$config = require $root . '/config/config.php';

// Show errors only while developing; never leak them to real users.
ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
error_reporting(E_ALL);

Database::configure($config['db']);
View::setPath($root . '/views');
Session::start(secureCookie: str_starts_with($config['app']['url'], 'https://'));

$router = new Router();
(require $root . '/config/routes.php')($router);

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

try {
    // CSRF check for every POST in one place, so no form can forget it.
    if ($method === 'POST' && !Csrf::isValid($_POST[Csrf::FIELD] ?? null)) {
        throw new HttpException(403, 'Sesija je istekla ili zahtev nije ispravan. Osvežite stranicu i pokušajte ponovo.');
    }

    echo $router->dispatch($method, $path);
} catch (HttpException $e) {
    // 401 = not logged in: send the user to the login page instead of showing an error.
    if ($e->status === 401) {
        Session::flash('error', $e->getMessage());
        header('Location: /login', true, 302);
        exit;
    }


    http_response_code($e->status);
    if ($e->allowedMethods !== []) {
        header('Allow: ' . implode(', ', $e->allowedMethods));
    }
    echo View::render('errors/error', [
        'title'   => (string) $e->status,
        'status'  => $e->status,
        'message' => $e->getMessage(),
    ]);
} catch (Throwable $e) {
    // Any unexpected error: log the details, show the user a generic page.
    error_log((string) $e);
    http_response_code(500);
    echo View::render('errors/error', [
        'title'   => '500',
        'status'  => 500,
        'message' => $config['app']['debug'] ? $e->getMessage() : 'Došlo je do greške na serveru.',
    ]);
}
