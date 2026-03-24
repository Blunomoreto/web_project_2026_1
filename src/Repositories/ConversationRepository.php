<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ConversationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM conversations WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $conversation = $statement->fetch();

        return $conversation ?: null;
    }

    public function findByItemAndInterestedUser(int $itemId, int $interestedUserId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM conversations WHERE item_id = :item_id AND interested_user_id = :interested_user_id LIMIT 1'
        );
        $statement->execute([
            'item_id' => $itemId,
            'interested_user_id' => $interestedUserId,
        ]);
        $conversation = $statement->fetch();

        return $conversation ?: null;
    }

    public function create(int $itemId, int $ownerId, int $interestedUserId): int
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            INSERT INTO conversations (item_id, owner_id, interested_user_id, created_at, updated_at)
            VALUES (:item_id, :owner_id, :interested_user_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
            SQL
        );

        $statement->execute([
            'item_id' => $itemId,
            'owner_id' => $ownerId,
            'interested_user_id' => $interestedUserId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function listForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            SELECT
                c.id,
                c.item_id,
                c.owner_id,
                c.interested_user_id,
                i.title AS item_title,
                i.status AS item_status,
                owner.name AS owner_name,
                interested.name AS interested_name,
                COALESCE((
                    SELECT m.body
                    FROM messages m
                    WHERE m.conversation_id = c.id
                    ORDER BY m.created_at DESC, m.id DESC
                    LIMIT 1
                ), 'Conversa iniciada sem mensagens ainda.') AS last_message_body,
                COALESCE((
                    SELECT m.created_at
                    FROM messages m
                    WHERE m.conversation_id = c.id
                    ORDER BY m.created_at DESC, m.id DESC
                    LIMIT 1
                ), c.updated_at, c.created_at) AS last_activity_at,
                (
                    SELECT r.status
                    FROM reservations r
                    WHERE r.conversation_id = c.id
                    ORDER BY r.updated_at DESC, r.id DESC
                    LIMIT 1
                ) AS reservation_status
            FROM conversations c
            INNER JOIN items i ON i.id = c.item_id
            INNER JOIN users owner ON owner.id = c.owner_id
            INNER JOIN users interested ON interested.id = c.interested_user_id
            WHERE c.owner_id = :user_id OR c.interested_user_id = :user_id
            ORDER BY last_activity_at DESC
            SQL
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function countForUser(int $userId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM conversations WHERE owner_id = :user_id OR interested_user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
    }

    public function findDetailedByIdForUser(int $conversationId, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            SELECT
                c.*,
                i.title AS item_title,
                i.status AS item_status,
                i.category AS item_category,
                i.city AS item_city,
                i.image_url AS item_image_url,
                owner.name AS owner_name,
                owner.email AS owner_email,
                interested.name AS interested_name,
                interested.email AS interested_email
            FROM conversations c
            INNER JOIN items i ON i.id = c.item_id
            INNER JOIN users owner ON owner.id = c.owner_id
            INNER JOIN users interested ON interested.id = c.interested_user_id
            WHERE c.id = :conversation_id
              AND (c.owner_id = :user_id OR c.interested_user_id = :user_id)
            LIMIT 1
            SQL
        );

        $statement->execute([
            'conversation_id' => $conversationId,
            'user_id' => $userId,
        ]);

        $conversation = $statement->fetch();

        return $conversation ?: null;
    }

    public function getMessages(int $conversationId): array
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            SELECT
                m.*,
                u.name AS sender_name
            FROM messages m
            INNER JOIN users u ON u.id = m.sender_id
            WHERE m.conversation_id = :conversation_id
            ORDER BY m.created_at ASC, m.id ASC
            SQL
        );

        $statement->execute(['conversation_id' => $conversationId]);

        return $statement->fetchAll();
    }

    public function addMessage(int $conversationId, int $senderId, string $body): void
    {
        $messageStatement = $this->pdo->prepare(
            'INSERT INTO messages (conversation_id, sender_id, body, created_at) VALUES (:conversation_id, :sender_id, :body, CURRENT_TIMESTAMP)'
        );
        $messageStatement->execute([
            'conversation_id' => $conversationId,
            'sender_id' => $senderId,
            'body' => $body,
        ]);

        $touchStatement = $this->pdo->prepare('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = :conversation_id');
        $touchStatement->execute(['conversation_id' => $conversationId]);
    }
}
