<?php

declare(strict_types=1);

use App\Models\Item;
use App\Models\Reservation;

$conversationData = $conversation;
?>
<section class="section-heading">
    <div>
        <span class="eyebrow">Negociacao do item</span>
        <h1><?= e($conversationData['item_title']) ?></h1>
    </div>
    <a href="<?= e(base_url('/items/' . (int) $conversationData['item_id'])) ?>" class="secondary-link">Ver item</a>
</section>

<section class="conversation-layout">
    <aside class="panel side-panel">
        <div class="panel-heading">
            <h2>Resumo</h2>
            <span class="status-badge status-<?= e($conversationData['item_status']) ?>"><?= e(Item::statusLabel($conversationData['item_status'])) ?></span>
        </div>

        <div class="stack-list compact">
            <div class="detail-card">
                <strong>Dono</strong>
                <span><?= e($ownerUser['name'] ?? $conversationData['owner_name']) ?></span>
            </div>
            <div class="detail-card">
                <strong>Interessado</strong>
                <span><?= e($interestedUser['name'] ?? $conversationData['interested_name']) ?></span>
            </div>
            <div class="detail-card">
                <strong>Status da reserva</strong>
                <span><?= e(Reservation::label($reservation['status'] ?? null)) ?></span>
            </div>
            <div class="detail-card">
                <strong>Cidade</strong>
                <span><?= e($conversationData['item_city']) ?></span>
            </div>
        </div>

        <?php if ($reservation !== null): ?>
            <div class="hint-card">
                <strong><?= e(Reservation::label($reservation['status'])) ?></strong>
                <p>
                    <?php if (($reservation['status'] ?? null) === Reservation::STATUS_REQUESTED): ?>
                        O interessado abriu o pedido e agora aguarda a avaliacao do dono do item.
                    <?php elseif (($reservation['status'] ?? null) === Reservation::STATUS_APPROVED): ?>
                        A reserva foi aprovada. Depois da entrega, o dono pode concluir a negociacao.
                    <?php elseif (($reservation['status'] ?? null) === Reservation::STATUS_CANCELLED): ?>
                        O pedido foi cancelado. O historico da conversa continua disponivel.
                    <?php else: ?>
                        A troca ou doacao foi concluida e o item foi finalizado.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($isOwner): ?>
            <div class="stack-actions">
                <?php if ($canApprove): ?>
                    <form method="POST" action="<?= e(base_url('/reservations/' . (int) $conversationData['item_id'] . '/approve')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="conversation_id" value="<?= e((string) $conversationData['id']) ?>">
                        <button type="submit" class="button-link full-width">Aprovar reserva</button>
                    </form>
                <?php endif; ?>

                <?php if ($canCancel): ?>
                    <form method="POST" action="<?= e(base_url('/reservations/' . (int) $conversationData['item_id'] . '/cancel')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="conversation_id" value="<?= e((string) $conversationData['id']) ?>">
                        <button type="submit" class="ghost-button full-width" data-confirm="Cancelar a reserva desta conversa?">Cancelar reserva</button>
                    </form>
                <?php endif; ?>

                <?php if ($canComplete): ?>
                    <form method="POST" action="<?= e(base_url('/reservations/' . (int) $conversationData['item_id'] . '/complete')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="conversation_id" value="<?= e((string) $conversationData['id']) ?>">
                        <button type="submit" class="button-link full-width" data-confirm="Concluir a entrega e finalizar este item?">Concluir negociacao</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </aside>

    <div class="panel messages-panel">
        <div class="messages-list" data-messages-list>
            <?php if ($messages === []): ?>
                <div class="empty-inline">
                    <p>Sem mensagens ainda. Use este espaco para combinar detalhes da troca ou doacao.</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <?php $mine = current_user() !== null && (int) $message['sender_id'] === (int) current_user()['id']; ?>
                    <article class="message-bubble <?= $mine ? 'mine' : '' ?>">
                        <strong><?= e($message['sender_name']) ?></strong>
                        <p><?= nl2br(e($message['body'])) ?></p>
                        <small><?= e(date('d/m/Y H:i', strtotime((string) $message['created_at']))) ?></small>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($canSendMessage): ?>
            <form action="<?= e(base_url('/conversations/' . (int) $conversationData['id'])) ?>" method="POST" class="message-form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="body">Nova mensagem</label>
                    <textarea id="body" name="body" rows="4" placeholder="Combine entrega, retirada ou detalhes da troca."></textarea>
                </div>
                <button type="submit" class="button-link">Enviar mensagem</button>
            </form>
        <?php else: ?>
            <div class="hint-card">
                <strong>Mensagens bloqueadas</strong>
                <p><?= e($messageBlockReason ?? 'Esta conversa nao pode mais receber mensagens.') ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>
