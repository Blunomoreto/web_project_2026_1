<?php

declare(strict_types=1);

namespace App\Support;

final class Session
{
    public static function boot(): void
    {
        $GLOBALS['flash_message'] = $_SESSION['_flash'] ?? null;
        $GLOBALS['form_errors'] = $_SESSION['_errors'] ?? [];
        $GLOBALS['old_input'] = $_SESSION['_old'] ?? [];

        unset($_SESSION['_flash'], $_SESSION['_errors'], $_SESSION['_old']);
    }

    public static function flashSuccess(string $message): void
    {
        self::setFlash('success', $message);
    }

    public static function flashError(string $message): void
    {
        self::setFlash('error', $message);
    }

    public static function flashInfo(string $message): void
    {
        self::setFlash('info', $message);
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function flash(): ?array
    {
        return $GLOBALS['flash_message'] ?? null;
    }

    public static function setErrors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }

    public static function errors(): array
    {
        return $GLOBALS['form_errors'] ?? [];
    }

    public static function error(string $key): ?string
    {
        $errors = self::errors();

        return $errors[$key] ?? null;
    }

    public static function setOldInput(array $input): void
    {
        $_SESSION['_old'] = $input;
    }

    public static function old(string $key, mixed $default = ''): mixed
    {
        return $GLOBALS['old_input'][$key] ?? $default;
    }

    public static function clearFormState(): void
    {
        unset($_SESSION['_errors'], $_SESSION['_old']);
        $GLOBALS['form_errors'] = [];
        $GLOBALS['old_input'] = [];
    }
}
