<?php

declare(strict_types=1);

use App\Services\AuthService;
use App\Support\Session;

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        return strlen($string);
    }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        return strtolower($string);
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        return $length === null ? substr($string, $start) : substr($string, $start, $length);
    }
}

if (!function_exists('app')) {
    function app(string $id): mixed
    {
        return $GLOBALS['app_container']->get($id);
    }
}

if (!function_exists('app_config')) {
    function app_config(?string $key = null, mixed $default = null): mixed
    {
        $config = $GLOBALS['app_config'] ?? [];

        if ($key === null) {
            return $config;
        }

        $value = $config;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $baseUrl = rtrim((string) app_config('base_url', ''), '/');
        $normalizedPath = '/' . ltrim($path, '/');

        return $path === '' ? $baseUrl : $baseUrl . $normalizedPath;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return base_url($path);
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    }
}

if (!function_exists('e')) {
    function e(string|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $path): never
    {
        header('Location: ' . base_url($path));
        exit;
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        /** @var AuthService $auth */
        $auth = app(AuthService::class);

        return $auth->currentUser();
    }
}

if (!function_exists('is_auth')) {
    function is_auth(): bool
    {
        return current_user() !== null;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return Session::old($key, $default);
    }
}

if (!function_exists('errors')) {
    function errors(): array
    {
        return Session::errors();
    }
}

if (!function_exists('error')) {
    function error(string $key): ?string
    {
        return Session::error($key);
    }
}

if (!function_exists('flash')) {
    function flash(): ?array
    {
        return Session::flash();
    }
}
