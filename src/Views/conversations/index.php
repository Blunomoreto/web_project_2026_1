<?php

declare(strict_types=1);

use App\Models\Item;
use App\Models\Reservation;

$viewer = current_user();
?>
<section class="section-heading">
    <div>
        <span class="eyebrow">Mensagens</span>
        <h1>Minhas negociacoes</h1>
    </div>
    <p class="muted">Cada conversa representa um interessado por item, com historico simples e reserva opcional.</p>
</section>

<?php if ($conversations === []): ?>
    <section class="empty-panel">
        <h2>Sem conversas por enquanto</h2>
        <p>Quando alguem demonstrar interesse em um item, ou quando voce abrir uma negociacao, ela aparece aqui.</p>
    </section>
<?php else: ?>
    <section class="stack-list">
        <?php foreach ($conversations as $conversation): ?>
            <?php $otherPerson = (int) $viewer['id'] === (int) $conversation['owner_id'] ? $conversation['interested_name'] : $conversation['owner_name']; ?>
            <article class="panel conversation-card">
                <div class="conversation-main">
                    <div class="conversation-header">
                        <div>
                            <h2><?= e($conversation['item_title']) ?></h2>
                            <p>Conversa com <?= e($otherPerson) ?></p>
                        </div>
                        <div class="list-actions">
                            <span
                                class="status-badge status-<?= e($conversation['item_status']) ?>"><?= e(Item::statusLabel($conversation['item_status'])) ?></span>
                            <span class="chip"><?= e(Reservation::label($conversation['reservation_status'])) ?></span>
                        </div>
                    </div>
                    <div class="conversation-header">
                        <p class="muted"><?= e($conversation['last_message_body']) ?></p>
                        <a href="<?= e(base_url('/conversations/' . (int) $conversation['id'])) ?>" class="button-link">Abrir
                            conversa</a>
                    </div>
                </div>

            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>