<?php

declare(strict_types=1);
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Projeto de faculdade</span>
        <h1>Uma vitrine simples para doar, trocar e reaproveitar o que ainda pode ser util.</h1>
        <p>
            Cadastre roupas, livros eletronicos e outros itens que voce nao usa mais.
            Pessoas interessadas podem abrir uma conversa, negociar e reservar o item.
        </p>

        <div class="button-row">
            <?php if (is_auth()): ?>
                <a class="button-link" href="<?= e(base_url('/items/create')) ?>">Cadastrar um item</a>
                <a class="secondary-link" href="<?= e(base_url('/dashboard')) ?>">Abrir meu painel</a>
            <?php else: ?>
                <a class="button-link" href="<?= e(base_url('/register')) ?>">Criar conta</a>
                <a class="secondary-link" href="<?= e(base_url('/login')) ?>">Ja tenho login</a>
            <?php endif; ?>
        </div>
    </div>

    <aside class="hero-panel">
        <div class="hero-stat">
            <strong>3 fluxos centrais</strong>
            <span>Cadastro, negociacao e reserva.</span>
        </div>
        <div class="hero-stat">
            <strong>Menos desperdício </strong>
            <span>Objetos úteis não precisam virar descarte,ajude a comunidade a crescer. </span>
        </div>
        <div class="hero-stat">
            <strong>Comunidade local</strong>
            <span>Conectando pessoas interessadas em trocar e doar</span>
        </div>
    </aside>
</section>

<section class="filter-panel ">
    <form method="GET" class="filter-form">
        <div class="form-group grow">
            <label for="search">Buscar item</label>
            <input id="search" name="search" type="text" placeholder="Ex.: jaqueta, kindle, mochila" value="<?= e($filters['search'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="category">Categoria</label>
            <select id="category" name="category">
                <option value="">Todas</option>
                <?php foreach ($categories as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['category'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['status'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="button-link">Filtrar</button>
            <a href="<?= e(base_url('/')) ?>" class="ghost-button">Limpar</a>
        </div>
    </form>
</section>

<section class="section-heading">
    <div>
        <span class="eyebrow">Catalogo</span>
        <h2>Itens disponiveis para a comunidade</h2>
    </div>
    <p class="muted">Itens finalizados nao aparecem aqui, mas continuam no historico do dono.</p>
</section>

<?php if ($items === []): ?>
    <section class="empty-panel">
        <h3>Nenhum item encontrado</h3>
        <p>Ajuste os filtros ou cadastre os primeiros itens para a demonstracao.</p>
    </section>
<?php else: ?>
    <section class="card-grid">
        <?php foreach ($items as $item): ?>
            <?php require __DIR__ . '/partials/item-card.php'; ?>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
