<?php

declare(strict_types=1);

/**
 * All application routes in one place.
 * Order matters: the first matching route wins.
 * {id:\d+} accepts digits only, so "/tenders/create" never reaches show().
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

    // Tenders
    $router->get('/tenders/create', [TenderController::class, 'create']);
    $router->post('/tenders/create', [TenderController::class, 'store']);
    $router->get('/tenders/{id:\d+}', [TenderController::class, 'show']);
    $router->get('/tenders/{id:\d+}/edit', [TenderController::class, 'edit']);
    $router->post('/tenders/{id:\d+}/edit', [TenderController::class, 'update']);
    $router->post('/tenders/{id:\d+}/close', [TenderController::class, 'close']);
    $router->post('/tenders/{id:\d+}/delete', [TenderController::class, 'delete']);

    // Logged-in company
    $router->get('/dashboard', [DashboardController::class, 'index']);
};
