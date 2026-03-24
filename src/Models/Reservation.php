<?php

declare(strict_types=1);

namespace App\Models;

final class Reservation
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public const STATUS_LABELS = [
        self::STATUS_REQUESTED => 'Interesse enviado',
        self::STATUS_APPROVED => 'Reserva aprovada',
        self::STATUS_CANCELLED => 'Reserva cancelada',
        self::STATUS_COMPLETED => 'Troca concluida',
    ];

    public static function label(?string $status): string
    {
        return self::STATUS_LABELS[$status ?? ''] ?? 'Sem status';
    }
}
