<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Repositories\ItemRepository;

final class ItemService
{
    public function __construct(private readonly ItemRepository $items)
    {
    }

    public function listPublic(array $filters): array
    {
        return $this->items->listPublic($this->normalizeFilters($filters));
    }

    public function findById(int $id): ?array
    {
        return $this->items->findById($id);
    }

    public function listByOwner(int $ownerId): array
    {
        return $this->items->listByOwner($ownerId);
    }

    public function create(array $input, int $ownerId): int
    {
        $result = $this->validate($input);
        $payload = $result['data'];
        $payload['owner_id'] = $ownerId;
        $payload['status'] = Item::STATUS_AVAILABLE;

        return $this->items->create($payload);
    }

    public function update(int $id, array $input, string $currentStatus): void
    {
        $result = $this->validate($input, $currentStatus);
        $this->items->update($id, $result['data']);
    }

    public function validate(array $input, ?string $currentStatus = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $category = trim((string) ($input['category'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $condition = trim((string) ($input['item_condition'] ?? ''));
        $city = trim((string) ($input['city'] ?? ''));
        $publicContact = trim((string) ($input['public_contact'] ?? ''));
        $imageUrl = trim((string) ($input['image_url'] ?? ''));
        $status = $currentStatus === Item::STATUS_RESERVED
            ? Item::STATUS_RESERVED
            : trim((string) ($input['status'] ?? Item::STATUS_AVAILABLE));

        $errors = [];

        if ($title === '' || mb_strlen($title) < 4) {
            $errors['title'] = 'Informe um titulo com pelo menos 4 caracteres.';
        }

        if (!array_key_exists($category, Item::CATEGORY_OPTIONS)) {
            $errors['category'] = 'Escolha uma categoria valida.';
        }

        if ($description === '' || mb_strlen($description) < 20) {
            $errors['description'] = 'Descreva o item com pelo menos 20 caracteres.';
        }

        if (!array_key_exists($condition, Item::CONDITION_OPTIONS)) {
            $errors['item_condition'] = 'Selecione o estado de conservacao.';
        }

        if ($city === '' || mb_strlen($city) < 2) {
            $errors['city'] = 'Informe a cidade de retirada ou entrega.';
        }

        if ($publicContact !== '' && mb_strlen($publicContact) > 120) {
            $errors['public_contact'] = 'O campo de contato publico deve ter no maximo 120 caracteres.';
        }

        if ($imageUrl !== '' && filter_var($imageUrl, FILTER_VALIDATE_URL) === false) {
            $errors['image_url'] = 'Informe uma URL de imagem valida.';
        }

        if ($currentStatus !== Item::STATUS_RESERVED && !in_array($status, [Item::STATUS_AVAILABLE, Item::STATUS_FINALIZED], true)) {
            $errors['status'] = 'O status informado nao pode ser usado manualmente.';
        }

        return [
            'errors' => $errors,
            'data' => [
                'title' => $title,
                'category' => $category,
                'description' => $description,
                'item_condition' => $condition,
                'status' => $status,
                'city' => $city,
                'public_contact' => $publicContact !== '' ? $publicContact : null,
                'image_url' => $imageUrl !== '' ? $imageUrl : null,
            ],
        ];
    }

    private function normalizeFilters(array $filters): array
    {
        $category = trim((string) ($filters['category'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));

        return [
            'category' => array_key_exists($category, Item::CATEGORY_OPTIONS) ? $category : '',
            'status' => in_array($status, [Item::STATUS_AVAILABLE, Item::STATUS_RESERVED], true) ? $status : '',
            'search' => trim((string) ($filters['search'] ?? '')),
        ];
    }
}
