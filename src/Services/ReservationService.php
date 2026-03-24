<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Models\Reservation;
use App\Repositories\ConversationRepository;
use App\Repositories\ItemRepository;
use App\Repositories\ReservationRepository;

final class ReservationService
{
    public function __construct(
        private readonly ReservationRepository $reservations,
        private readonly ItemRepository $items,
        private readonly ConversationRepository $conversations
    ) {
    }

    public function approve(int $itemId, int $conversationId, int $ownerId): array
    {
        $base = $this->validateOwnership($itemId, $conversationId, $ownerId);

        if ($base['success'] === false) {
            return $base;
        }

        $item = $base['item'];
        $reservation = $this->reservations->findLatestByConversation($conversationId);
        $approvedReservation = $this->reservations->findApprovedByItem($itemId);

        if ($item['status'] === Item::STATUS_FINALIZED) {
            return ['success' => false, 'message' => 'O item ja foi finalizado e nao pode mais ser reservado.'];
        }

        if ($reservation === null || $reservation['status'] !== Reservation::STATUS_REQUESTED) {
            return ['success' => false, 'message' => 'Nao existe pedido pendente para aprovar.'];
        }

        if ($approvedReservation !== null && (int) $approvedReservation['conversation_id'] !== $conversationId) {
            return ['success' => false, 'message' => 'Ja existe outra reserva aprovada para este item.'];
        }

        // Aprovou: a reserva muda de status e o item passa a ficar reservado.
        $this->reservations->updateStatus((int) $reservation['id'], Reservation::STATUS_APPROVED);
        $this->items->setStatus($itemId, Item::STATUS_RESERVED);

        return ['success' => true, 'message' => 'Reserva aprovada. O item agora aparece como reservado.'];
    }

    public function cancel(int $itemId, int $conversationId, int $ownerId): array
    {
        $base = $this->validateOwnership($itemId, $conversationId, $ownerId);

        if ($base['success'] === false) {
            return $base;
        }

        $reservation = $this->reservations->findLatestByConversation($conversationId);

        if ($reservation === null || !in_array($reservation['status'], [Reservation::STATUS_REQUESTED, Reservation::STATUS_APPROVED], true)) {
            return ['success' => false, 'message' => 'Nao existe reserva ativa para cancelar.'];
        }

        $this->reservations->updateStatus((int) $reservation['id'], Reservation::STATUS_CANCELLED);

        if ($reservation['status'] === Reservation::STATUS_APPROVED) {
            // Quando uma reserva aprovada e cancelada, o item volta ao catalogo.
            $this->items->setStatus($itemId, Item::STATUS_AVAILABLE);
        }

        return ['success' => true, 'message' => 'Reserva cancelada com sucesso.'];
    }

    public function complete(int $itemId, int $conversationId, int $ownerId): array
    {
        $base = $this->validateOwnership($itemId, $conversationId, $ownerId);

        if ($base['success'] === false) {
            return $base;
        }

        $reservation = $this->reservations->findLatestByConversation($conversationId);

        if ($reservation === null || $reservation['status'] !== Reservation::STATUS_APPROVED) {
            return ['success' => false, 'message' => 'Apenas reservas aprovadas podem ser concluidas.'];
        }

        $this->reservations->updateStatus((int) $reservation['id'], Reservation::STATUS_COMPLETED);
        // Conclusao encerra o fluxo e tira o item do catalogo publico.
        $this->items->setStatus($itemId, Item::STATUS_FINALIZED);

        return ['success' => true, 'message' => 'Negociacao concluida. O item foi marcado como finalizado.'];
    }

    private function validateOwnership(int $itemId, int $conversationId, int $ownerId): array
    {
        $item = $this->items->findById($itemId);
        $conversation = $this->conversations->findById($conversationId);

        if ($item === null || $conversation === null || (int) $conversation['item_id'] !== $itemId) {
            return ['success' => false, 'message' => 'Nao foi possivel localizar a reserva informada.'];
        }

        if ((int) $item['owner_id'] !== $ownerId || (int) $conversation['owner_id'] !== $ownerId) {
            return ['success' => false, 'message' => 'Somente o dono do item pode executar esta acao.'];
        }

        return [
            'success' => true,
            'item' => $item,
            'conversation' => $conversation,
        ];
    }
}
