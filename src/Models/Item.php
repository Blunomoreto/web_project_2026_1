<?php

declare(strict_types=1);

namespace App\Models;

final class Item
{
    public const STATUS_AVAILABLE = 'disponivel';
    public const STATUS_RESERVED = 'reservado';
    public const STATUS_FINALIZED = 'finalizado';

    public const CATEGORY_OPTIONS = [
        'roupa' => 'Roupas',
        'livro_eletronico' => 'Livro eletronico',
        'acessorio' => 'Acessorios',
        'utilidade' => 'Utilidades',
        'outro' => 'Outro',
    ];

    public const CONDITION_OPTIONS = [
        'novo' => 'Novo',
        'otimo' => 'Otimo estado',
        'bom' => 'Bom estado',
        'regular' => 'Uso moderado',
    ];

    public const STATUS_OPTIONS = [
        self::STATUS_AVAILABLE => 'Disponivel',
        self::STATUS_RESERVED => 'Reservado',
        self::STATUS_FINALIZED => 'Finalizado',
    ];

    public static function categoryLabel(string $value): string
    {
        return self::CATEGORY_OPTIONS[$value] ?? 'Outro';
    }

    public static function conditionLabel(string $value): string
    {
        return self::CONDITION_OPTIONS[$value] ?? 'Nao informado';
    }

    public static function statusLabel(string $value): string
    {
        return self::STATUS_OPTIONS[$value] ?? 'Nao informado';
    }
}
