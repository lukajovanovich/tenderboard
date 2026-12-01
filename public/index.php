<?php

declare(strict_types=1);

/**
 * Front controller: the single entry point for every HTTP request.
 *
 * Apache (.htaccess) or the PHP dev server sends every URL here.
 * This file boots the app and decides what to run based on the path.
 * In step 2 the if/else below is replaced by a real Router class.
 */

use App\Core\Database;

// When running under `php -S`, let the dev server serve real files (css, images) itself.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$root = dirname(__DIR__);

// Composer's autoloader: maps App\Core\Database to src/Core/Database.php (PSR-4).
require $root . '/vendor/autoload.php';

$config = require $root . '/config/config.php';

// Show errors only while developing; never leak them to real users.
ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
error_reporting(E_ALL);

Database::configure($config['db']);

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// Temporary routing until the Router class exists (step 2).
if ($method === 'GET' && $path === '/') {
    $categoryCount = (int) Database::connection()
        ->query('SELECT COUNT(*) FROM categories')
        ->fetchColumn();

    header('Content-Type: text/plain; charset=utf-8');
    echo "TenderBoard radi. Konekcija na bazu je uspešna, broj kategorija: {$categoryCount}\n";
    return;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "404 - Stranica nije pronađena\n";
