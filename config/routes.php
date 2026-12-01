<?php

declare(strict_types=1);

/**
 * All application routes in one place.
 * Order matters: the first matching route wins.
 */

use App\Controllers\TenderController;
use App\Core\Router;

return static function (Router $router): void {
    $router->get('/', [TenderController::class, 'index']);
};
