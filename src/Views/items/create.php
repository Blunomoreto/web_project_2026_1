<?php

declare(strict_types=1);
?>
<section class="section-heading">
    <div>
        <span class="eyebrow">Novo cadastro</span>
        <h1>Cadastrar item</h1>
    </div>
    <p class="muted">Inclua os dados principais do item e publique para a comunidade.</p>
</section>

<form action="<?= e(base_url('/items/create')) ?>" method="POST" class="panel form-panel wide-panel">
    <?= csrf_field() ?>
    <?php require __DIR__ . '/form-fields.php'; ?>

    <div id="save" class="button-row">
        <button type="submit" class="button-link">Salvar item</button>
        <a href="<?= e(base_url('/dashboard')) ?>" class="ghost-button">Cancelar</a>
    </div>
</form>
