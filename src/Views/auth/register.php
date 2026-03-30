<?php

declare(strict_types=1);
?>
<section class="auth-shell">
    <div class="auth-copy">
        <span class="eyebrow">Novo cadastro</span>
        <h1>Crie sua conta e comece a compartilhar itens com a comunidade.</h1>
        <p>O fluxo foi mantido simples para o MVP: nome, email e senha. Nada de configuracoes extras.</p>
    </div>

    <form action="<?= e(base_url('/register')) ?>" method="POST" class="panel form-panel">
        <?= csrf_field() ?>

        <h2>Criar conta</h2>
        <div class="margintop10">
            <div class="form-group">
                <label for="name">Nome</label>
                <input id="name" name="name" type="text" value="<?= e(old('name')) ?>" placeholder="Seu nome">
                <?php if (error('name') !== null): ?><small
                        class="field-error"><?= e(error('name')) ?></small><?php endif; ?>
            </div>
        </div>
        <div class="margintop10">
            <div id=class="form-group">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e(old('email')) ?>"
                    placeholder="voce@exemplo.com">
                <?php if (error('email') !== null): ?><small
                        class="field-error"><?= e(error('email')) ?></small><?php endif; ?>
            </div>
        </div>
        <div class="margintop10">
            <div class="form-group">
                <label for="password">Senha</label>
                <input id="password" name="password" type="password" placeholder="Minimo de 6 caracteres">
                <?php if (error('password') !== null): ?><small
                        class="field-error"><?= e(error('password')) ?></small><?php endif; ?>
            </div>
        </div>
        <div class="margintop10">
            <div class="form-group">
                <label for="password_confirmation">Confirmar senha</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                    placeholder="Repita a senha">
                <?php if (error('password_confirmation') !== null): ?><small
                        class="field-error"><?= e(error('password_confirmation')) ?></small><?php endif; ?>
            </div>
        </div>

          <div class="form-footer">
            <button type="submit" class="button-link">Criar conta</button>
        </div>

        <p class="muted centered-text">
            Ja possui cadastro?
            <a href="<?= e(base_url('/login')) ?>" class="secondary-link">Entrar agora</a>
        </p>
    </form>
</section>