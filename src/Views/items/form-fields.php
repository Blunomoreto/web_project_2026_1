<?php

declare(strict_types=1);

use App\Models\Item;

$item = $item ?? [];
$isEditing = $item !== [];
$resolvedValue = static function (string $key, mixed $fallback = '') use ($item): mixed {
    return old($key, $item[$key] ?? $fallback);
};
$currentStatus = $item['status'] ?? Item::STATUS_AVAILABLE;
?>

<div class="form-panel">
    <div class="form-section">
        <div class="section-label">Identificação</div>
        <div class="form-row">
            <div class="form-group full-span">
                <label for="title">Título do item</label>
                <input id="title" name="title" type="text"
                    value="<?= e((string) $resolvedValue('title')) ?>"
                    placeholder="Ex.: Jaqueta jeans, Kindle usado, mochila escolar">
                <?php if (error('title') !== null): ?>
                    <small class="field-error"><?= e(error('title')) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="category">Categoria</label>
                <select id="category" name="category">
                    <option value="">Selecione</option>
                    <?php foreach ($categories as $value => $label): ?>
                        <option value="<?= e($value) ?>"
                            <?= $resolvedValue('category') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (error('category') !== null): ?>
                    <small class="field-error"><?= e(error('category')) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="item_condition">Conservação</label>
                <select id="item_condition" name="item_condition">
                    <option value="">Selecione</option>
                    <?php foreach ($conditions as $value => $label): ?>
                        <option value="<?= e($value) ?>"
                            <?= $resolvedValue('item_condition') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (error('item_condition') !== null): ?>
                    <small class="field-error"><?= e(error('item_condition')) ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

   
    <div class="form-section">
        <div class="section-label">Localização e status</div>
        <div class="form-row">
            <div class="form-group">
                <label for="city">Cidade</label>
                <input id="city" name="city" type="text"
                    value="<?= e((string) $resolvedValue('city')) ?>"
                    placeholder="Ex.: São Paulo - SP">
                <?php if (error('city') !== null): ?>
                    <small class="field-error"><?= e(error('city')) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <?php if ($isEditing && $currentStatus !== Item::STATUS_RESERVED): ?>
                    <label for="status">Status manual</label>
                    <select id="status" name="status">
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?= e($value) ?>"
                                <?= $resolvedValue('status', $item['status']) === $value ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (error('status') !== null): ?>
                        <small class="field-error"><?= e(error('status')) ?></small>
                    <?php endif; ?>
                <?php elseif ($isEditing): ?>
                    <div class="hint-card">
                        <strong>Status atual: <?= e(Item::statusLabel($currentStatus)) ?></strong>
                        <p>Enquanto o item estiver reservado, o status é controlado pelo fluxo de negociação.</p>
                    </div>
                <?php else: ?>
                    <div class="hint-card">
                        <strong>Status inicial: Disponível</strong>
                        <p>Novos itens entram disponíveis e podem ser reservados depois nas conversas.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    <div class="form-section">
        <div class="section-label">Detalhes</div>
        <div class="form-row">
            <div class="form-group full-span">
                <label for="description">Descrição</label>
                <textarea id="description" name="description" rows="5"
                    placeholder="Explique o estado do item, observações e a forma de entrega."><?= e((string) $resolvedValue('description')) ?></textarea>
                <?php if (error('description') !== null): ?>
                    <small class="field-error"><?= e(error('description')) ?></small>
                <?php endif; ?>
            </div>
        </div>
    </div>

   
    <div class="form-section">
        <div class="section-label">Contato e imagem</div>
        <div class="form-row form-row--image">
            <div class="form-col">
                <div class="form-group">
                    <label for="public_contact">Contato público (opcional)</label>
                    <input id="public_contact" name="public_contact" type="text"
                        value="<?= e((string) $resolvedValue('public_contact')) ?>"
                        placeholder="WhatsApp, Instagram ou orientação de contato">
                    <?php if (error('public_contact') !== null): ?>
                        <small class="field-error"><?= e(error('public_contact')) ?></small>
                    <?php endif; ?>
                </div>
                 <br>       
                <div class="form-group">
                    <label for="image_url">URL da imagem (opcional)</label>
                    <input id="image_url" name="image_url" type="url"
                        value="<?= e((string) $resolvedValue('image_url')) ?>"
                        placeholder="https://exemplo.com/minha-imagem.jpg"
                        data-image-input>
                    <?php if (error('image_url') !== null): ?>
                        <small class="field-error"><?= e(error('image_url')) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Preview da imagem</label>
                <div class="image-preview" data-image-preview>
                    <?php if ((string) $resolvedValue('image_url') !== ''): ?>
                        <img src="<?= e((string) $resolvedValue('image_url')) ?>" alt="Preview da imagem">
                    <?php else: ?>
                        <div class="image-preview-placeholder">Preview da imagem</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>