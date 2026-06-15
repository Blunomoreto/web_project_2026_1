<?php

declare(strict_types=1);
?>
<section class="auth-shell">
    <div class="auth-copy">
        <span class="eyebrow">Acesse sua conta</span>
        <h1>Entre para gerenciar seus itens e negociacoes.</h1>
        <p>Use email e senha para acompanhar conversas, aprovar reservas e finalizar entregas.</p>
    </div>

    <form action="<?= e(base_url('/login')) ?>" method="POST" class="panel form-panel">
        <?= csrf_field() ?>

        <h2>Entrar</h2>
        <br>
        <?php if (error('credentials') !== null): ?>
            <div class="field-error general-error"><?= e(error('credentials')) ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" placeholder="voce@exemplo.com">
            <?php if (error('email') !== null): ?><small class="field-error"><?= e(error('email')) ?></small><?php endif; ?>
        </div>
        <br>
        <div class="form-group">
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" placeholder="Sua senha">
            <?php if (error('password') !== null): ?><small class="field-error"><?= e(error('password')) ?></small><?php endif; ?>
        </div>
        <br>
        <button type="submit" class="button-link full-width">Entrar</button>

        <p class="muted centered-text">
            Ainda nao tem conta?
            <a href="<?= e(base_url('/register')) ?>">Criar cadastro</a>
        </p>
    </form>
</section>
