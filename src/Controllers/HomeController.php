<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Item;
use App\Services\ItemService;

final class HomeController extends Controller
{
    public function index(): void
    {
        /** @var ItemService $items */
        $items = $this->container->get(ItemService::class);
        $filters = [
            'category' => $_GET['category'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? '',
        ];

        $this->render('home', [
            'pageTitle' => 'Troca e doacao de itens',
            'items' => $items->listPublic($filters),
            'filters' => $filters,
            'categories' => Item::CATEGORY_OPTIONS,
            'statuses' => [
                Item::STATUS_AVAILABLE => Item::statusLabel(Item::STATUS_AVAILABLE),
                Item::STATUS_RESERVED => Item::statusLabel(Item::STATUS_RESERVED),
            ],
        ]);
    }
}
