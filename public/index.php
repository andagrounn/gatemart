<?php

declare(strict_types=1);

/**
 * GateMart front controller - every request enters the application here.
 */

use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\LotController as AdminLotController;
use App\Controllers\Admin\OrderController as AdminOrderController;
use App\Controllers\Admin\RunController as AdminRunController;
use App\Controllers\Admin\ProductController as AdminProductController;
use App\Controllers\OrderController;
use App\Controllers\ReceiptController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\DeliveryBoardController;
use App\Controllers\CatalogController;
use App\Controllers\HomeController;
use App\Core\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

app_config(); // load .env + set timezone before any clock-dependent logic

\App\Core\ErrorHandler::register();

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

// Cart (residents)
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);

// Checkout (residents)
$router->get('/checkout', [CheckoutController::class, 'show']);
$router->post('/checkout', [CheckoutController::class, 'place']);
$router->get('/orders/{id}/placed', [CheckoutController::class, 'placed']);

// Delivery board (logged-in residents; counts only, no private data)
$router->get('/delivery-board', [DeliveryBoardController::class, 'index']);
$router->get('/api/delivery-board', [DeliveryBoardController::class, 'api']);

// Orders (residents - ownership enforced in controller)
$router->get('/orders', [OrderController::class, 'index']);
$router->get('/orders/{id}', [OrderController::class, 'show']);
$router->post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
$router->get('/orders/{id}/receipt', [ReceiptController::class, 'download']);

// Admin: dashboard
$router->get('/admin', [DashboardController::class, 'index']);

// Admin: lot registry
$router->get('/admin/lots', [AdminLotController::class, 'index']);
$router->post('/admin/lots', [AdminLotController::class, 'store']);

// Admin: run manifests
$router->get('/admin/runs', [AdminRunController::class, 'index']);

// Admin: order management
$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->get('/admin/orders/{id}', [AdminOrderController::class, 'show']);
$router->post('/admin/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);

// Admin: product management
$router->get('/admin/products', [AdminProductController::class, 'index']);
$router->get('/admin/products/create', [AdminProductController::class, 'create']);
$router->post('/admin/products', [AdminProductController::class, 'store']);
$router->get('/admin/products/{id}/edit', [AdminProductController::class, 'edit']);
$router->post('/admin/products/{id}', [AdminProductController::class, 'update']);
$router->post('/admin/products/{id}/delete', [AdminProductController::class, 'destroy']);
$router->post('/admin/products/{id}/restore', [AdminProductController::class, 'restore']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
