<?php

declare(strict_types=1);

use App\Models\Item;
use App\Models\Reservation;

$stats = $dashboard['stats'];
?>
<section class="section-heading">
    <div>
        <span class="eyebrow">Painel do usuario</span>
        <h1>Meu painel</h1>
    </div>
    <div class="button-row">
        <a href="<?= e(base_url('/items/create')) ?>" class="button-link">Cadastrar item</a>
        <a href="<?= e(base_url('/conversations')) ?>" class="ghost-button">Ver negociacoes</a>
    </div>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <strong><?= e((string) $stats['total_items']) ?></strong>
        <span>Itens cadastrados</span>
    </article>
    <article class="stat-card">
        <strong><?= e((string) $stats['available_items']) ?></strong>
        <span>Disponiveis</span>
    </article>
    <article class="stat-card">
        <strong><?= e((string) $stats['reserved_items']) ?></strong>
        <span>Reservados</span>
    </article>
    <article class="stat-card">
        <strong><?= e((string) $stats['pending_requests']) ?></strong>
        <span>Pedidos pendentes</span>
    </article>
</section>

<section class="two-column">
   <div <?= $dashboard['items'] === [] ? 'id="dash-panel"' : '' ?> class="panel">
        <div class="panel-heading">
            <h2>Meus itens</h2>
            <span class="muted">Cadastros criados por voce</span>
        </div>
        <br>        
        <br>        
             
        <?php if ($dashboard['items'] === []): ?>
            <div class="empty-inline">
                <p>Voce ainda nao publicou nenhum item.</p>
                
                <a href="<?= e(base_url('/items/create')) ?>" class="secondary-link">Cadastrar o primeiro item</a>
                
            </div>
        <?php else: ?>
            <div class="stack-list">
                <?php foreach ($dashboard['items'] as $item): ?>
                    <article class="list-card">
                        <div>
                            <strong><?= e($item['title']) ?></strong>
                            <p><?= e(Item::categoryLabel($item['category'])) ?> • <?= e($item['city']) ?></p>
                        </div>
                        <div class="list-actions">
                            <span class="status-badge status-<?= e($item['status']) ?>"><?= e(Item::statusLabel($item['status'])) ?></span>
                            <a href="<?= e(base_url('/items/' . (int) $item['id'])) ?>" class="secondary-link">Abrir</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div  class="panel">
        <div class="panel-heading">
            <h2>Negociacoes recentes</h2>
            <span class="muted">Ultimas conversas com interessados ou donos</span>
        </div>
        <br>    
        <?php if ($dashboard['recentConversations'] === []): ?>
            <div class="empty-inline">
                <p>Nenhuma conversa iniciada ainda.</p>
                <a href="<?= e(base_url('/')) ?>" class="secondary-link">Explorar itens</a>
            </div>
        <?php else: ?>
            <div class="stack-list">
                <?php foreach ($dashboard['recentConversations'] as $conversation): ?>
                    <article class="list-card">
                        <div>
                            <strong><?= e($conversation['item_title']) ?></strong>
                            <p><?= e(Reservation::label($conversation['reservation_status'])) ?></p>
                        </div>
                        <a href="<?= e(base_url('/conversations/' . (int) $conversation['id'])) ?>" class="secondary-link">Abrir conversa</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
