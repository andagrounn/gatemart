<?php

declare(strict_types=1);

/**
 * GateMart front controller - every request enters the application here.
 */

use App\Controllers\HomeController;
use App\Core\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

session_start();

$router = new Router();

// Public pages
$router->get('/', [HomeController::class, 'index']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
