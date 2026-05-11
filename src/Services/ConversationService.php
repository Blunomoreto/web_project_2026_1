<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Models\Reservation;
use App\Repositories\ConversationRepository;
use App\Repositories\ItemRepository;
use App\Repositories\ReservationRepository;
use App\Repositories\UserRepository;

final class ConversationService
{
    public function __construct(
        private readonly ConversationRepository $conversations,
        private readonly ItemRepository $items,
        private readonly ReservationRepository $reservations,
        private readonly UserRepository $users
    ) {
    }

    public function listForUser(int $userId): array
    {
        return $this->conversations->listForUser($userId);
    }

    public function findForItemAndUser(int $itemId, int $userId): ?array
    {
        return $this->conversations->findByItemAndInterestedUser($itemId, $userId);
    }

    

    public function requestInterest(int $itemId, int $userId): array
    {
        $item = $this->items->findById($itemId);

        if ($item === null) {
            return ['success' => false, 'message' => 'Item nao encontrado.'];
        }

        if ((int) $item['owner_id'] === $userId) {
            return ['success' => false, 'message' => 'Voce nao pode negociar o proprio item.'];
        }

        if ($item['status'] === Item::STATUS_FINALIZED) {
            return ['success' => false, 'message' => 'Este item ja foi finalizado.'];
        }

        $approvedReservation = $this->reservations->findApprovedByItem($itemId);

        if ($approvedReservation !== null && (int) $approvedReservation['interested_user_id'] !== $userId) {
            return ['success' => false, 'message' => 'Este item ja esta reservado em outra negociacao.'];
        }

        $conversation = $this->conversations->findByItemAndInterestedUser($itemId, $userId);

        if ($conversation === null) {
            // Cada interessado abre no maximo uma conversa por item.
            $conversationId = $this->conversations->create($itemId, (int) $item['owner_id'], $userId);
            $conversation = $this->conversations->findById($conversationId);
        }

        if ($conversation === null) {
            return ['success' => false, 'message' => 'Nao foi possivel abrir a conversa.'];
        }

        $latestReservation = $this->reservations->findLatestByConversation((int) $conversation['id']);

        if ($latestReservation === null || in_array($latestReservation['status'], [Reservation::STATUS_CANCELLED, Reservation::STATUS_COMPLETED], true)) {
            // O clique em "Tenho interesse" funciona como pedido inicial de reserva.
            $this->reservations->createRequest($itemId, (int) $item['owner_id'], $userId, (int) $conversation['id']);
        }

        return [
            'success' => true,
            'message' => 'Interesse registrado. A conversa foi aberta com o dono do item.',
            'conversation_id' => (int) $conversation['id'],
        ];
    }

    public function sendMessage(int $conversationId, int $userId, string $body): array
    {
        $conversation = $this->conversations->findDetailedByIdForUser($conversationId, $userId);

        if ($conversation === null) {
            return ['success' => false, 'message' => 'Conversa nao encontrada.'];
        }

        $body = trim($body);

        if ($body === '' || mb_strlen($body) < 2) {
            return ['success' => false, 'message' => 'Escreva uma mensagem com pelo menos 2 caracteres.'];
        }

        if (mb_strlen($body) > 1000) {
            return ['success' => false, 'message' => 'A mensagem deve ter no maximo 1000 caracteres.'];
        }

        if ($conversation['item_status'] === Item::STATUS_FINALIZED) {
            return ['success' => false, 'message' => 'Esta negociacao ja foi encerrada.'];
        }

        $approvedReservation = $this->reservations->findApprovedByItem((int) $conversation['item_id']);

        if ($approvedReservation !== null && (int) $approvedReservation['conversation_id'] !== $conversationId) {
            return ['success' => false, 'message' => 'O item foi reservado em outra conversa.'];
        }

        $this->conversations->addMessage($conversationId, $userId, $body);

        return ['success' => true, 'message' => 'Mensagem enviada com sucesso.'];
    }

    public function conversationContext(int $conversationId, int $userId): ?array
    {
        $conversation = $this->conversations->findDetailedByIdForUser($conversationId, $userId);

        if ($conversation === null) {
            return null;
        }

        $messages = $this->conversations->getMessages($conversationId);
        $latestReservation = $this->reservations->findLatestByConversation($conversationId);
        $approvedReservation = $this->reservations->findApprovedByItem((int) $conversation['item_id']);
        $isOwner = (int) $conversation['owner_id'] === $userId;

        // O contexto pronto evita espalhar regras de permissao dentro da view.
        $canSendMessage = true;
        $messageBlockReason = null;

        if ($conversation['item_status'] === Item::STATUS_FINALIZED) {
            $canSendMessage = false;
            $messageBlockReason = 'O item ja foi finalizado. A conversa fica visivel apenas para historico.';
        } elseif ($approvedReservation !== null && (int) $approvedReservation['conversation_id'] !== $conversationId) {
            $canSendMessage = false;
            $messageBlockReason = 'Este item foi reservado em outra negociacao.';
        }

        $canApprove = $isOwner
            && $latestReservation !== null
            && $latestReservation['status'] === Reservation::STATUS_REQUESTED
            && $conversation['item_status'] !== Item::STATUS_FINALIZED
            && ($approvedReservation === null || (int) $approvedReservation['conversation_id'] === $conversationId);

        $canCancel = $isOwner
            && $latestReservation !== null
            && in_array($latestReservation['status'], [Reservation::STATUS_REQUESTED, Reservation::STATUS_APPROVED], true)
            && $conversation['item_status'] !== Item::STATUS_FINALIZED;

        $canComplete = $isOwner
            && $latestReservation !== null
            && $latestReservation['status'] === Reservation::STATUS_APPROVED
            && $approvedReservation !== null
            && (int) $approvedReservation['conversation_id'] === $conversationId;

        return [
            'conversation' => $conversation,
            'messages' => $messages,
            'reservation' => $latestReservation,
            'approvedReservation' => $approvedReservation,
            'canSendMessage' => $canSendMessage,
            'messageBlockReason' => $messageBlockReason,
            'canApprove' => $canApprove,
            'canCancel' => $canCancel,
            'canComplete' => $canComplete,
            'isOwner' => $isOwner,
            'interestedUser' => $this->users->findById((int) $conversation['interested_user_id']),
            'ownerUser' => $this->users->findById((int) $conversation['owner_id']),
        ];
    }
}
