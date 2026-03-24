<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Item;
use App\Repositories\ReservationRepository;
use App\Services\ConversationService;
use App\Services\ItemService;
use App\Support\Session;

final class ItemController extends Controller
{
    public function create(): void
    {
        $user = $this->requireAuth();

        /** @var ItemService $items */
        $items = $this->container->get(ItemService::class);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->render('items.create', [
                'pageTitle' => 'Cadastrar item',
                'categories' => Item::CATEGORY_OPTIONS,
                'conditions' => Item::CONDITION_OPTIONS,
            ]);

            return;
        }

        $this->validateCsrf();
        $validation = $items->validate($_POST);

        if ($validation['errors'] !== []) {
            $this->backWithErrors('/items/create', $validation['errors'], $_POST);
        }

        $items->create($_POST, (int) $user['id']);
        Session::clearFormState();

        $this->redirect('/dashboard', 'Item cadastrado com sucesso.');
    }

    public function show(array $params): void
    {
        /** @var ItemService $items */
        $items = $this->container->get(ItemService::class);
        /** @var ConversationService $conversations */
        $conversations = $this->container->get(ConversationService::class);
        /** @var ReservationRepository $reservations */
        $reservations = $this->container->get(ReservationRepository::class);

        $item = $items->findById((int) $params['id']);

        if ($item === null) {
            http_response_code(404);
            $this->render('error', [
                'pageTitle' => 'Item nao encontrado',
                'heading' => 'Item nao encontrado',
                'message' => 'O item solicitado nao existe ou foi removido.',
            ]);

            return;
        }

        $viewer = current_user();
        $userConversation = null;

        if ($viewer !== null && (int) $viewer['id'] !== (int) $item['owner_id']) {
            $userConversation = $conversations->findForItemAndUser((int) $item['id'], (int) $viewer['id']);
        }

        $this->render('items.show', [
            'pageTitle' => $item['title'],
            'item' => $item,
            'approvedReservation' => $reservations->findApprovedByItem((int) $item['id']),
            'userConversation' => $userConversation,
        ]);
    }

    public function edit(array $params): void
    {
        $user = $this->requireAuth();

        /** @var ItemService $items */
        $items = $this->container->get(ItemService::class);
        $item = $items->findById((int) $params['id']);

        if ($item === null) {
            http_response_code(404);
            $this->render('error', [
                'pageTitle' => 'Item nao encontrado',
                'heading' => 'Item nao encontrado',
                'message' => 'Nao foi possivel localizar o item informado.',
            ]);

            return;
        }

        if ((int) $item['owner_id'] !== (int) $user['id']) {
            $this->redirect('/dashboard', 'Somente o dono do item pode editar este cadastro.', 'error');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->render('items.edit', [
                'pageTitle' => 'Editar item',
                'item' => $item,
                'categories' => Item::CATEGORY_OPTIONS,
                'conditions' => Item::CONDITION_OPTIONS,
                'statuses' => [
                    Item::STATUS_AVAILABLE => Item::statusLabel(Item::STATUS_AVAILABLE),
                    Item::STATUS_FINALIZED => Item::statusLabel(Item::STATUS_FINALIZED),
                ],
            ]);

            return;
        }

        $this->validateCsrf();
        $validation = $items->validate($_POST, (string) $item['status']);

        if ($validation['errors'] !== []) {
            $this->backWithErrors('/items/' . (int) $item['id'] . '/edit', $validation['errors'], $_POST);
        }

        $items->update((int) $item['id'], $_POST, (string) $item['status']);
        Session::clearFormState();

        $this->redirect('/items/' . (int) $item['id'], 'Item atualizado com sucesso.');
    }

    public function interest(array $params): void
    {
        $user = $this->requireAuth();
        $this->validateCsrf();

        /** @var ConversationService $conversations */
        $conversations = $this->container->get(ConversationService::class);
        $result = $conversations->requestInterest((int) $params['id'], (int) $user['id']);

        if ($result['success'] === false) {
            $this->redirect('/items/' . (int) $params['id'], $result['message'], 'error');
        }

        $this->redirect('/conversations/' . (int) $result['conversation_id'], $result['message']);
    }
}
