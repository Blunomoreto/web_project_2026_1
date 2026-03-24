<?php

declare(strict_types=1);
?>
<section class="section-heading">
    <div>
        <span class="eyebrow">Edicao</span>
        <h1>Editar item</h1>
    </div>
    <p class="muted">Atualize descricao, cidade, imagem e status manual quando aplicavel.</p>
</section>

<form action="<?= e(base_url('/items/' . (int) $item['id'] . '/edit')) ?>" method="POST" class="panel form-panel wide-panel">
    <?= csrf_field() ?>
    <?php require __DIR__ . '/form-fields.php'; ?>

    <div class="button-row">
        <button type="submit" class="button-link">Salvar alteracoes</button>
        <a href="<?= e(base_url('/items/' . (int) $item['id'])) ?>" class="ghost-button">Voltar</a>
    </div>
</form>
