<?php

declare(strict_types=1);

$flashMessage = flash();
$currentUser = current_user();
$appName = app_config('app_name', 'Troca e Doa');
$pageTitle = $pageTitle ?? $appName;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="<?= e(asset('assets\favicon.png')) ?>" type="image/png">
    <title><?= e($pageTitle) ?> | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body>
<div class="site-shell">
    <header class="topbar">
        <a class="brand" href="<?= e(base_url('/')) ?>">
            <span class="brand-mark">T</span>
            <span>
                <strong><?= e($appName) ?></strong>
                <small>Troque, doe e reaproveite.</small>
            </span>
        </a>

        <nav class="topnav">
            <a href="<?= e(base_url('/')) ?>" class="<?= current_path() === '/' ? 'active' : '' ?>">Inicio</a>
            <?php if ($currentUser !== null): ?>
                <a href="<?= e(base_url('/dashboard')) ?>" class="<?= current_path() === '/dashboard' ? 'active' : '' ?>">Painel</a>
                <a href="<?= e(base_url('/items/create')) ?>" class="<?= current_path() === '/items/create' ? 'active' : '' ?>">Novo item</a>
                <a href="<?= e(base_url('/conversations')) ?>" class="<?= current_path() === '/conversations' ? 'active' : '' ?>">Negociacoes</a>
                <form action="<?= e(base_url('/logout')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="ghost-button">Sair</button>
                </form>
            <?php else: ?>
                <a href="<?= e(base_url('/login')) ?>" class="<?= current_path() === '/login' ? 'active' : '' ?>">Entrar</a>
                <a href="<?= e(base_url('/register')) ?>" class="button-link">Criar conta</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="page">
        <?php if ($flashMessage !== null): ?>
            <div class="flash flash-<?= e($flashMessage['type']) ?>" data-flash>
                <strong><?= e(match ($flashMessage['type']) {
                    'error' => 'Atencao',
                    'info' => 'Aviso',
                    default => 'Sucesso',
                }) ?></strong>
                <span><?= e($flashMessage['message']) ?></span>
                <button type="button" class="flash-close" data-dismiss-flash>&times;</button>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="footer">
        <div>
            <strong><?= e($appName) ?></strong>
            <p>Projeto academico em PHP, JavaScript e SQLite para troca e doacao de itens.</p>
        </div>
        <p>Demo local em <?= e(app_config('base_url', 'http://localhost:8000')) ?></p>
    </footer>
</div>

<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
