<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ReservationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findLatestByConversation(int $conversationId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM reservations WHERE conversation_id = :conversation_id ORDER BY updated_at DESC, id DESC LIMIT 1'
        );
        $statement->execute(['conversation_id' => $conversationId]);
        $reservation = $statement->fetch();

        return $reservation ?: null;
    }

    public function findApprovedByItem(int $itemId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM reservations WHERE item_id = :item_id AND status = 'approved' ORDER BY updated_at DESC, id DESC LIMIT 1"
        );
        $statement->execute(['item_id' => $itemId]);
        $reservation = $statement->fetch();

        return $reservation ?: null;
    }

    public function createRequest(int $itemId, int $ownerId, int $interestedUserId, int $conversationId): int
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            INSERT INTO reservations (item_id, owner_id, interested_user_id, conversation_id, status, created_at, updated_at)
            VALUES (:item_id, :owner_id, :interested_user_id, :conversation_id, 'requested', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            SQL
        );

        $statement->execute([
            'item_id' => $itemId,
            'owner_id' => $ownerId,
            'interested_user_id' => $interestedUserId,
            'conversation_id' => $conversationId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateStatus(int $reservationId, string $status): void
    {
        $statement = $this->pdo->prepare('UPDATE reservations SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute([
            'id' => $reservationId,
            'status' => $status,
        ]);
    }

    public function countPendingForOwner(int $ownerId): int
    {
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM reservations WHERE owner_id = :owner_id AND status = 'requested'"
        );
        $statement->execute(['owner_id' => $ownerId]);

        return (int) $statement->fetchColumn();
    }
}
