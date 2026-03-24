<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Repositories\ConversationRepository;
use App\Repositories\ItemRepository;
use App\Repositories\ReservationRepository;

final class DashboardService
{
    public function __construct(
        private readonly ItemRepository $items,
        private readonly ConversationRepository $conversations,
        private readonly ReservationRepository $reservations
    ) {
    }

    public function build(int $userId): array
    {
        $allConversations = $this->conversations->listForUser($userId);

        return [
            'stats' => [
                'total_items' => $this->items->countByOwner($userId),
                'available_items' => $this->items->countByStatusForOwner($userId, Item::STATUS_AVAILABLE),
                'reserved_items' => $this->items->countByStatusForOwner($userId, Item::STATUS_RESERVED),
                'pending_requests' => $this->reservations->countPendingForOwner($userId),
                'total_conversations' => count($allConversations),
            ],
            'items' => $this->items->listByOwner($userId),
            'recentConversations' => array_slice($allConversations, 0, 5),
        ];
    }
}
