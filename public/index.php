<?php

declare(strict_types=1);

/**
 * GateMart front controller - every request enters the application here.
 */

use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\HomeController;
use App\Core\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

session_start();

$router = new Router();

// Public pages
$router->get('/', [HomeController::class, 'index']);

// Authentication
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Catalog
$router->get('/products', [CatalogController::class, 'index']);
$router->get('/products/{id}', [CatalogController::class, 'show']);
$router->get('/api/products', [CatalogController::class, 'searchApi']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
