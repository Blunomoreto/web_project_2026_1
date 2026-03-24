<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ConversationController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\ItemController;
use App\Controllers\ReservationController;
use App\Core\Container;
use App\Core\Database;
use App\Core\Router;
use App\Repositories\ConversationRepository;
use App\Repositories\ItemRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\ConversationService;
use App\Services\DashboardService;
use App\Services\ItemService;
use App\Services\ReservationService;
use App\Support\Session;

require_once __DIR__ . '/Support/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativePath = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relativePath) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});

$configPath = dirname(__DIR__) . '/config/app.php';
$config = require $configPath;
$GLOBALS['app_config'] = $config;

session_name($config['session_name'] ?? 'trocaedoa_session');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Session::boot();
csrf_token();

$container = new Container();
$GLOBALS['app_container'] = $container;

// O projeto nao usa framework nem Composer, entao o bootstrap registra
// manualmente as dependencias principais em um container minimo.
$container->singleton('config', static fn (): array => $config);
$container->singleton(Database::class, static fn (): Database => new Database($config['database'] ?? []));

$container->singleton(UserRepository::class, static fn (Container $container): UserRepository => new UserRepository(
    $container->get(Database::class)->connection()
));
$container->singleton(ItemRepository::class, static fn (Container $container): ItemRepository => new ItemRepository(
    $container->get(Database::class)->connection()
));
$container->singleton(ConversationRepository::class, static fn (Container $container): ConversationRepository => new ConversationRepository(
    $container->get(Database::class)->connection()
));
$container->singleton(ReservationRepository::class, static fn (Container $container): ReservationRepository => new ReservationRepository(
    $container->get(Database::class)->connection()
));

$container->singleton(AuthService::class, static fn (Container $container): AuthService => new AuthService(
    $container->get(UserRepository::class)
));
$container->singleton(ItemService::class, static fn (Container $container): ItemService => new ItemService(
    $container->get(ItemRepository::class)
));
$container->singleton(ConversationService::class, static fn (Container $container): ConversationService => new ConversationService(
    $container->get(ConversationRepository::class),
    $container->get(ItemRepository::class),
    $container->get(ReservationRepository::class),
    $container->get(UserRepository::class)
));
$container->singleton(ReservationService::class, static fn (Container $container): ReservationService => new ReservationService(
    $container->get(ReservationRepository::class),
    $container->get(ItemRepository::class),
    $container->get(ConversationRepository::class)
));
$container->singleton(DashboardService::class, static fn (Container $container): DashboardService => new DashboardService(
    $container->get(ItemRepository::class),
    $container->get(ConversationRepository::class),
    $container->get(ReservationRepository::class)
));

$container->singleton(HomeController::class, static fn (Container $container): HomeController => new HomeController($container));
$container->singleton(AuthController::class, static fn (Container $container): AuthController => new AuthController($container));
$container->singleton(DashboardController::class, static fn (Container $container): DashboardController => new DashboardController($container));
$container->singleton(ItemController::class, static fn (Container $container): ItemController => new ItemController($container));
$container->singleton(ConversationController::class, static fn (Container $container): ConversationController => new ConversationController($container));
$container->singleton(ReservationController::class, static fn (Container $container): ReservationController => new ReservationController($container));

$router = new Router();
require dirname(__DIR__) . '/routes/web.php';

return [$container, $router];
