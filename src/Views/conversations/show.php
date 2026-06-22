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
         <br>               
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
                <div class="empty-inline" data-empty-placeholder>
                    <p>Sem mensagens ainda. Use este espaco para combinar detalhes da troca ou doacao.</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <?php $mine = current_user() !== null && (int) $message['sender_id'] === (int) current_user()['id']; ?>
                    <article
                        class="message-bubble <?= $mine ? 'mine' : '' ?>"
                        data-message-id="<?= e((string) $message['id']) ?>"
                    >
                        <strong><?= e($message['sender_name']) ?></strong>
                        <p><?= nl2br(e($message['body'])) ?></p>
                        <small><?= e(date('d/m/Y H:i', strtotime((string) $message['created_at']))) ?></small>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($canSendMessage): ?>
            <form
                action="<?= e(base_url('/conversations/' . (int) $conversationData['id'])) ?>"
                method="POST"
                class="message-form"
                data-message-form
            >
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="body">Nova mensagem</label>
                    <textarea id="body" name="body" rows="4" placeholder="Combine entrega, retirada ou detalhes da troca."></textarea>
                </div>
                <button type="submit" class="button-link" data-send-btn>Enviar mensagem</button>
            </form>
        <?php else: ?>
            <div class="hint-card">
                <strong>Mensagens bloqueadas</strong>
                <p><?= e($messageBlockReason ?? 'Esta conversa nao pode mais receber mensagens.') ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
/* ── Animação de entrada do balão ── */
@keyframes bubbleIn {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.message-bubble {
    animation: bubbleIn 0.22s ease-out both;
}

/* ── Indicador "digitando..." ── */
.typing-indicator {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    font-size: 0.8rem;
    color: var(--color-muted, #888);
    opacity: 0;
    height: 0;
    overflow: hidden;
    transition: opacity 0.2s, height 0.2s;
}

.typing-indicator.visible {
    opacity: 1;
    height: 28px;
}

.typing-dots span {
    display: inline-block;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: currentColor;
    animation: dot-bounce 1.2s infinite;
}
.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }

@keyframes dot-bounce {
    0%, 80%, 100% { transform: translateY(0); }
    40%            { transform: translateY(-5px); }
}

/* ── Badge de novas mensagens ── */
.new-msg-badge {
    display: none;
    position: sticky;
    bottom: 12px;
    left: 50%;
    transform: translateX(-50%);
    background: var(--color-primary, #2563eb);
    color: #fff;
    border: none;
    border-radius: 999px;
    padding: 6px 16px;
    font-size: 0.8rem;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,0,0,.2);
    z-index: 10;
    animation: bubbleIn 0.2s ease-out;
    white-space: nowrap;
}

.messages-panel {
    position: relative;
}
</style>

<script>
(function () {
    /* ── Configuração ── */
    const POLL_INTERVAL_MS  = 4000;   // intervalo de polling (ms)
    const CURRENT_USER_ID   = <?= (int) (current_user()['id'] ?? 0) ?>;
    const CONVERSATION_ID   = <?= (int) $conversationData['id'] ?>;
    const POLL_URL          = <?= json_encode(base_url('/conversations/' . (int) $conversationData['id'] . '/messages')) ?>;

    /* ── Refs ── */
    const list       = document.querySelector('[data-messages-list]');
    const form       = document.querySelector('[data-message-form]');
    const sendBtn    = document.querySelector('[data-send-btn]');
    const textarea   = form?.querySelector('textarea[name="body"]');

    if (!list) return;

    /* ── Estado ── */
    let lastMessageId = getLastMessageId();
    let pollTimer     = null;
    let isTabVisible  = !document.hidden;

    /* ── Helpers ── */
    function getLastMessageId() {
        const bubbles = list.querySelectorAll('[data-message-id]');
        if (!bubbles.length) return 0;
        return parseInt(bubbles[bubbles.length - 1].dataset.messageId, 10) || 0;
    }

    function isScrolledToBottom() {
        return list.scrollHeight - list.scrollTop - list.clientHeight < 60;
    }

    function scrollToBottom(smooth = true) {
        list.scrollTo({ top: list.scrollHeight, behavior: smooth ? 'smooth' : 'instant' });
    }

    function formatDate(iso) {
        const d = new Date(iso);
        const pad = n => String(n).padStart(2, '0');
        return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    function removeEmptyPlaceholder() {
        const placeholder = list.querySelector('[data-empty-placeholder]');
        if (placeholder) placeholder.remove();
    }

    /* ── Renderiza um balão recebido do polling ── */
    function renderBubble(msg) {
        const mine = msg.sender_id === CURRENT_USER_ID;

        const article = document.createElement('article');
        article.className = `message-bubble${mine ? ' mine' : ''}`;
        article.dataset.messageId = msg.id;

        const strong = document.createElement('strong');
        strong.textContent = msg.sender_name;

        const p = document.createElement('p');
        // nl2br equivalente no cliente
        p.innerHTML = msg.body
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/\n/g, '<br>');

        const small = document.createElement('small');
        small.textContent = formatDate(msg.created_at);

        article.append(strong, p, small);
        return article;
    }

    /* ── Badge "↓ Nova mensagem" ── */
    let badge = null;

    function ensureBadge() {
        if (badge) return badge;
        badge = document.createElement('button');
        badge.className = 'new-msg-badge';
        badge.textContent = '↓ Nova mensagem';
        badge.addEventListener('click', () => {
            scrollToBottom();
            hideBadge();
        });
        list.parentElement.appendChild(badge);
        return badge;
    }

    function showBadge() {
        ensureBadge().style.display = 'block';
    }

    function hideBadge() {
        if (badge) badge.style.display = 'none';
    }

    /* ── Polling ── */
    async function fetchNewMessages() {
        const url = `${POLL_URL}?after=${lastMessageId}`;
        let data;

        try {
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            data = await res.json();
        } catch {
            return; // falha silenciosa (offline, etc.)
        }

        const messages = Array.isArray(data) ? data : (data.messages ?? []);
        if (!messages.length) return;

        const wasAtBottom = isScrolledToBottom();

        removeEmptyPlaceholder();

        messages.forEach(msg => {
            const exists = list.querySelector(`[data-message-id="${msg.id}"]`);
            if (exists) return;

            const bubble = renderBubble(msg);
            list.appendChild(bubble);
            lastMessageId = Math.max(lastMessageId, msg.id);
        });

        if (wasAtBottom) {
            scrollToBottom();
            hideBadge();
        } else {
            showBadge();
        }
    }

    function startPolling() {
        stopPolling();
        pollTimer = setInterval(fetchNewMessages, POLL_INTERVAL_MS);
    }

    function stopPolling() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    }

    /* ── Pausar polling quando aba está oculta ── */
    document.addEventListener('visibilitychange', () => {
        isTabVisible = !document.hidden;
        if (isTabVisible) {
            fetchNewMessages(); // busca imediata ao voltar
            startPolling();
        } else {
            stopPolling();
        }
    });

    /* ── Envio AJAX do formulário (sem reload de página) ── */
    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const body = textarea?.value?.trim();
            if (!body) return;

            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.textContent = 'Enviando…';
            }

            const formData = new FormData(form);

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData,
                });

                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    alert(err.message ?? 'Erro ao enviar mensagem. Tente novamente.');
                    return;
                }

                const data = await res.json();

                // O servidor pode retornar a mensagem criada diretamente
                const msg = data.message ?? data;

                if (msg && msg.id) {
                    removeEmptyPlaceholder();
                    const exists = list.querySelector(`[data-message-id="${msg.id}"]`);
                    if (!exists) {
                        list.appendChild(renderBubble(msg));
                        lastMessageId = Math.max(lastMessageId, msg.id);
                    }
                }

                if (textarea) textarea.value = '';
                scrollToBottom();
                hideBadge();

            } catch {
                alert('Erro de conexão. Verifique sua internet.');
            } finally {
                if (sendBtn) {
                    sendBtn.disabled = false;
                    sendBtn.textContent = 'Enviar mensagem';
                }
            }
        });
    }

    /* ── Inicialização ── */
    scrollToBottom(false); // posição inicial sem animação
    startPolling();

})();
</script>