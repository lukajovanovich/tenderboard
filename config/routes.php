<?php

declare(strict_types=1);

/**
 * All application routes in one place.
 * Order matters: the first matching route wins.
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\TenderController;
use App\Core\Router;

return static function (Router $router): void {
    $router->get('/', [TenderController::class, 'index']);

    // Authentication
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout']);

    // Logged-in company
    $router->get('/dashboard', [DashboardController::class, 'index']);
};
