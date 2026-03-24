<?php

declare(strict_types=1);

$heading = $heading ?? 'Algo saiu do esperado';
$message = $message ?? 'Nao foi possivel concluir a operacao solicitada.';
?>
<section class="empty-panel narrow-panel">
    <span class="eyebrow">Erro</span>
    <h1><?= e($heading) ?></h1>
    <p><?= e($message) ?></p>
    <div class="button-row">
        <a class="button-link" href="<?= e(base_url('/')) ?>">Voltar ao inicio</a>
        <a class="secondary-link" href="<?= e(base_url('/dashboard')) ?>">Ir para o painel</a>
    </div>
</section>
