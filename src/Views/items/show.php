<?php

declare(strict_types=1);

use App\Models\Item;

$viewer = current_user();
$isOwner = $viewer !== null && (int) $viewer['id'] === (int) $item['owner_id'];
$isReservedForViewer = $approvedReservation !== null && $viewer !== null && (int) $approvedReservation['interested_user_id'] === (int) $viewer['id'];
$heroImage = $item['image_url'] ?: 'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=1200&q=80';
?>
<section class="item-hero">
    <div class="item-show-image">
        <img src="<?= e($heroImage) ?>" alt="<?= e($item['title']) ?>">
        <span class="status-badge status-<?= e($item['status']) ?> large"><?= e(Item::statusLabel($item['status'])) ?></span>
    </div>
    
    <div class="item-show-copy">
        <span class="eyebrow"><?= e(Item::categoryLabel($item['category'])) ?></span>
        <h1><?= e($item['title']) ?></h1>
        <p class="lead-text"><?= e($item['description']) ?></p>

        <div class="detail-grid">
            <div class="detail-card">
                <strong>Conservacao</strong>
                <span><?= e(Item::conditionLabel($item['item_condition'])) ?></span>
            </div>
            <div class="detail-card">
                <strong>Cidade</strong>
                <span><?= e($item['city']) ?></span>
            </div>
            <div class="detail-card">
                <strong>Dono do item</strong>
                <span><?= e($item['owner_name']) ?></span>
            </div>
            <div class="detail-card">
                <strong>Interesses recebidos</strong>
                <span><?= e((string) $item['interest_count']) ?></span>
            </div>
        </div>

        <?php if (!empty($item['public_contact'])): ?>
            <div class="hint-card">
                <strong>Contato publico</strong>
                <p><?= e($item['public_contact']) ?></p>
            </div>
        <?php endif; ?>

        <div class="button-row">
            <?php if ($viewer === null): ?>
                <a href="<?= e(base_url('/login')) ?>" class="button-link">Entrar para negociar</a>
            <?php elseif ($isOwner): ?>
                <a href="<?= e(base_url('/items/' . (int) $item['id'] . '/edit')) ?>" class="button-link">Editar item</a>
                <a href="<?= e(base_url('/dashboard')) ?>" class="ghost-button">Voltar ao painel</a>
            <?php elseif ($item['status'] === Item::STATUS_FINALIZED): ?>
                <span class="inline-note">Este item ja foi finalizado.</span>
            <?php elseif ($userConversation !== null): ?>

                <a href="<?= e(base_url('/conversations/' . (int) $userConversation['id'])) ?>" class="button-link">
                    <?= $isReservedForViewer ? 'Abrir minha reserva' : 'Abrir minha conversa' ?>
                </a>
                <?php if ($approvedReservation !== null && !$isReservedForViewer): ?>
                    <span class="inline-note">O item esta reservado em outra negociacao.</span>
                <?php endif; ?>

            <?php elseif ($approvedReservation !== null && !$isReservedForViewer): ?>
                
                <span class="inline-note">O item esta reservado em outra negociacao.</span>
            <?php else: ?>
                <form action="<?= e(base_url('/items/' . (int) $item['id'] . '/interest')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                     
                    <button type="submit" class="button-link">Tenho interesse</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
