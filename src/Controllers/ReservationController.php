<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ReservationService;

final class ReservationController extends Controller
{
    public function approve(array $params): void
    {
        $this->handleReservationAction('approve', (int) $params['itemId']);
    }

    public function cancel(array $params): void
    {
        $this->handleReservationAction('cancel', (int) $params['itemId']);
    }

    public function complete(array $params): void
    {
        $this->handleReservationAction('complete', (int) $params['itemId']);
    }

    private function handleReservationAction(string $action, int $itemId): void
    {
        $user = $this->requireAuth();
        $this->validateCsrf();

        /** @var ReservationService $reservations */
        $reservations = $this->container->get(ReservationService::class);
        $conversationId = (int) ($_POST['conversation_id'] ?? 0);

        if ($conversationId <= 0) {
            $this->redirect('/conversations', 'Conversa invalida para a acao solicitada.', 'error');
        }

        $result = match ($action) {
            'approve' => $reservations->approve($itemId, $conversationId, (int) $user['id']),
            'cancel' => $reservations->cancel($itemId, $conversationId, (int) $user['id']),
            'complete' => $reservations->complete($itemId, $conversationId, (int) $user['id']),
        };

        $this->redirect(
            '/conversations/' . $conversationId,
            $result['message'],
            $result['success'] ? 'success' : 'error'
        );
    }
}
