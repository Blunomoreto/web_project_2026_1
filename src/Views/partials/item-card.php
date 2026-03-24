<?php

declare(strict_types=1);

use App\Models\Item;

$itemUrl = base_url('/items/' . (int) $item['id']);
$cardImage = $item['image_url'] ?: 'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?auto=format&fit=crop&w=900&q=80';
?>
<article class="item-card">
    <a class="item-card-image" href="<?= e($itemUrl) ?>">
        <img src="<?= e($cardImage) ?>" alt="<?= e($item['title']) ?>">
        <span class="status-badge status-<?= e($item['status']) ?>"><?= e(Item::statusLabel($item['status'])) ?></span>
    </a>

    <div class="item-card-body">
        <div class="item-meta-row">
            <span class="chip"><?= e(Item::categoryLabel($item['category'])) ?></span>
            <span class="muted"><?= e($item['city']) ?></span>
        </div>

        <h3><a href="<?= e($itemUrl) ?>"><?= e($item['title']) ?></a></h3>
        <p><?= e(mb_strlen($item['description']) > 110 ? mb_substr($item['description'], 0, 110) . '...' : $item['description']) ?></p>

        <div class="item-footer-row">
            <span class="muted">Por <?= e($item['owner_name'] ?? 'Comunidade') ?></span>
            <a class="secondary-link" href="<?= e($itemUrl) ?>">Ver detalhes</a>
        </div>
    </div>
</article>
