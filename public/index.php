<?php

declare(strict_types=1);

use App\Core\View;

[$container, $router] = require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $throwable) {
    http_response_code(500);

    echo View::render('error', [
        'pageTitle' => 'Erro interno',
        'heading' => 'Algo saiu do esperado',
        'message' => $throwable->getMessage(),
    ]);
}
