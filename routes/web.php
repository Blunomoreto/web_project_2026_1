<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ConversationController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\ItemController;
use App\Controllers\ReservationController;

$router->get('/', static fn (): mixed => $container->get(HomeController::class)->index());
$router->match(['GET', 'POST'], '/login', static fn (): mixed => $container->get(AuthController::class)->login());
$router->match(['GET', 'POST'], '/register', static fn (): mixed => $container->get(AuthController::class)->register());
$router->post('/logout', static fn (): mixed => $container->get(AuthController::class)->logout());

$router->get('/dashboard', static fn (): mixed => $container->get(DashboardController::class)->index());

$router->match(['GET', 'POST'], '/items/create', static fn (): mixed => $container->get(ItemController::class)->create());
$router->get('/items/{id}', static fn (array $params): mixed => $container->get(ItemController::class)->show($params));
$router->match(['GET', 'POST'], '/items/{id}/edit', static fn (array $params): mixed => $container->get(ItemController::class)->edit($params));
$router->post('/items/{id}/interest', static fn (array $params): mixed => $container->get(ItemController::class)->interest($params));

$router->get('/conversations', static fn (): mixed => $container->get(ConversationController::class)->index());
$router->match(['GET', 'POST'], '/conversations/{id}', static fn (array $params): mixed => $container->get(ConversationController::class)->show($params));

$router->post('/reservations/{itemId}/approve', static fn (array $params): mixed => $container->get(ReservationController::class)->approve($params));
$router->post('/reservations/{itemId}/cancel', static fn (array $params): mixed => $container->get(ReservationController::class)->cancel($params));
$router->post('/reservations/{itemId}/complete', static fn (array $params): mixed => $container->get(ReservationController::class)->complete($params));
