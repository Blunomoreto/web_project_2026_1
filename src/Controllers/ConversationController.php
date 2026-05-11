<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ConversationService;

final class ConversationController extends Controller
{
    public function index(): void
    {
        $user = $this->requireAuth();

        /** @var ConversationService $conversations */
        $conversations = $this->container->get(ConversationService::class);

        $this->render('conversations.index', [
            'pageTitle' => 'Minhas negociacoes',
            'conversations' => $conversations->listForUser((int) $user['id']),
        ]);
    }

    


    public function show(array $params): void
    {
        $user = $this->requireAuth();

        /** @var ConversationService $conversations */
        $conversations = $this->container->get(ConversationService::class);
        $conversationId = (int) $params['id'];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->validateCsrf();
            $result = $conversations->sendMessage($conversationId, (int) $user['id'], (string) ($_POST['body'] ?? ''));

            if ($result['success'] === false) {
                $this->redirect('/conversations/' . $conversationId, $result['message'], 'error');
            }

            $this->redirect('/conversations/' . $conversationId, $result['message']);
        }

        $context = $conversations->conversationContext($conversationId, (int) $user['id']);

        if ($context === null) {
            http_response_code(404);
            $this->render('error', [
                'pageTitle' => 'Conversa nao encontrada',
                'heading' => 'Conversa nao encontrada',
                'message' => 'Voce nao tem acesso a esta conversa ou ela nao existe.',
            ]);

            return;
        }

        $this->render('conversations.show', [
            'pageTitle' => 'Negociacao',
        ] + $context);
    }
}
