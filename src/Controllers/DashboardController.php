<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();

        /** @var DashboardService $dashboard */
        $dashboard = $this->container->get(DashboardService::class);

        $this->render('dashboard.index', [
            'pageTitle' => 'Meu Perfil',
            'dashboard' => $dashboard->build((int) $user['id']),
        ]);
    }
}
