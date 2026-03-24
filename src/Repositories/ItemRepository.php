<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ItemRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listPublic(array $filters = []): array
    {
        $sql = <<<SQL
            SELECT
                i.*,
                u.name AS owner_name
            FROM items i
            INNER JOIN users u ON u.id = i.owner_id
            WHERE i.status IN ('disponivel', 'reservado')
        SQL;

        $params = [];

        if (!empty($filters['category'])) {
            $sql .= ' AND i.category = :category';
            $params['category'] = $filters['category'];
        }

        if (!empty($filters['status'])) {
            $sql .= ' AND i.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (LOWER(i.title) LIKE :search OR LOWER(i.description) LIKE :search OR LOWER(i.city) LIKE :search)';
            $params['search'] = '%' . mb_strtolower($filters['search']) . '%';
        }

        $sql .= " ORDER BY CASE WHEN i.status = 'disponivel' THEN 0 ELSE 1 END, i.created_at DESC";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            SELECT
                i.*,
                u.name AS owner_name,
                u.email AS owner_email,
                COALESCE((
                    SELECT COUNT(*)
                    FROM conversations c
                    WHERE c.item_id = i.id
                ), 0) AS interest_count,
                (
                    SELECT r.interested_user_id
                    FROM reservations r
                    WHERE r.item_id = i.id AND r.status = 'approved'
                    ORDER BY r.updated_at DESC, r.id DESC
                    LIMIT 1
                ) AS approved_interested_user_id,
                (
                    SELECT r.conversation_id
                    FROM reservations r
                    WHERE r.item_id = i.id AND r.status = 'approved'
                    ORDER BY r.updated_at DESC, r.id DESC
                    LIMIT 1
                ) AS approved_conversation_id
            FROM items i
            INNER JOIN users u ON u.id = i.owner_id
            WHERE i.id = :id
            LIMIT 1
            SQL
        );

        $statement->execute(['id' => $id]);
        $item = $statement->fetch();

        return $item ?: null;
    }

    public function listByOwner(int $ownerId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM items WHERE owner_id = :owner_id ORDER BY created_at DESC');
        $statement->execute(['owner_id' => $ownerId]);

        return $statement->fetchAll();
    }

    public function countByOwner(int $ownerId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM items WHERE owner_id = :owner_id');
        $statement->execute(['owner_id' => $ownerId]);

        return (int) $statement->fetchColumn();
    }

    public function countByStatusForOwner(int $ownerId, string $status): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM items WHERE owner_id = :owner_id AND status = :status');
        $statement->execute([
            'owner_id' => $ownerId,
            'status' => $status,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            INSERT INTO items (
                owner_id,
                title,
                category,
                description,
                item_condition,
                status,
                city,
                public_contact,
                image_url,
                created_at,
                updated_at
            ) VALUES (
                :owner_id,
                :title,
                :category,
                :description,
                :item_condition,
                :status,
                :city,
                :public_contact,
                :image_url,
                CURRENT_TIMESTAMP,
                CURRENT_TIMESTAMP
            )
            SQL
        );

        $statement->execute([
            'owner_id' => $data['owner_id'],
            'title' => $data['title'],
            'category' => $data['category'],
            'description' => $data['description'],
            'item_condition' => $data['item_condition'],
            'status' => $data['status'],
            'city' => $data['city'],
            'public_contact' => $data['public_contact'],
            'image_url' => $data['image_url'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = $this->pdo->prepare(
            <<<SQL
            UPDATE items
            SET
                title = :title,
                category = :category,
                description = :description,
                item_condition = :item_condition,
                status = :status,
                city = :city,
                public_contact = :public_contact,
                image_url = :image_url,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            SQL
        );

        $statement->execute([
            'id' => $id,
            'title' => $data['title'],
            'category' => $data['category'],
            'description' => $data['description'],
            'item_condition' => $data['item_condition'],
            'status' => $data['status'],
            'city' => $data['city'],
            'public_contact' => $data['public_contact'],
            'image_url' => $data['image_url'],
        ]);
    }

    public function setStatus(int $itemId, string $status): void
    {
        $statement = $this->pdo->prepare('UPDATE items SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $statement->execute([
            'id' => $itemId,
            'status' => $status,
        ]);
    }
}
