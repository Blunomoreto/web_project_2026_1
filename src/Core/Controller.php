<?php

declare(strict_types=1);

namespace App\Core;

use App\Support\Session;

abstract class Controller
{
    public function __construct(protected readonly Container $container)
    {
    }

    protected function render(string $view, array $data = []): void
    {
        echo View::render($view, $data);
    }

    protected function redirect(string $path, ?string $message = null, string $type = 'success'): never
    {
        if ($message !== null) {
            Session::setFlash($type, $message);
        }

        redirect_to($path);
    }

    protected function requireAuth(): array
    {
        $user = current_user();

        if ($user === null) {
            Session::flashError('Voce precisa entrar para acessar esta area.');
            redirect_to('/login');
        }

        return $user;
    }

    protected function requireGuest(): void
    {
        if (current_user() !== null) {
            Session::flashInfo('Voce ja esta autenticado.');
            redirect_to('/dashboard');
        }
    }

    protected function validateCsrf(): void
    {
        $token = $_POST['_token'] ?? '';

        if (!hash_equals(csrf_token(), $token)) {
            http_response_code(419);
            echo View::render('error', [
                'pageTitle' => 'Sessao expirada',
                'heading' => 'Sessao expirada',
                'message' => 'O token de seguranca expirou. Atualize a pagina e tente novamente.',
            ]);
            exit;
        }
    }

    protected function backWithErrors(string $path, array $errors, array $input = []): never
    {
        Session::setErrors($errors);
        Session::setOldInput($input);
        redirect_to($path);
    }
}
