<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AuthService;
use App\Support\Session;

final class AuthController extends Controller
{
    public function login(): void
    {
        $this->requireGuest();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->render('auth.login', ['pageTitle' => 'Entrar']);

            return;
        }

        $this->validateCsrf();

        /** @var AuthService $auth */
        $auth = $this->container->get(AuthService::class);
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Informe um email valido.';
        }

        if ($password === '') {
            $errors['password'] = 'Informe a senha.';
        }

        if ($errors !== []) {
            $this->backWithErrors('/login', $errors, ['email' => $email]);
        }

        if (!$auth->attemptLogin($email, $password)) {
            $this->backWithErrors('/login', ['credentials' => 'Email ou senha invalidos.'], ['email' => $email]);
        }

        Session::clearFormState();
        $this->redirect('/dashboard', 'Login realizado com sucesso.');
    }

    public function register(): void
    {
        $this->requireGuest();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->render('auth.register', ['pageTitle' => 'Criar conta']);

            return;
        }

        $this->validateCsrf();

        /** @var AuthService $auth */
        $auth = $this->container->get(AuthService::class);
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if ($name === '' || mb_strlen($name) < 3) {
            $errors['name'] = 'Informe seu nome com pelo menos 3 caracteres.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Informe um email valido.';
        } elseif ($auth->emailExists($email)) {
            $errors['email'] = 'Ja existe uma conta cadastrada com este email.';
        }

        if (mb_strlen($password) < 6) {
            $errors['password'] = 'A senha deve ter pelo menos 6 caracteres.';
        }

        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = 'A confirmacao de senha nao confere.';
        }

        if ($errors !== []) {
            $this->backWithErrors('/register', $errors, [
                'name' => $name,
                'email' => $email,
            ]);
        }

        $userId = $auth->registerUser($name, $email, $password);
        $auth->loginById($userId);

        Session::clearFormState();
        $this->redirect('/dashboard', 'Conta criada com sucesso. Bem-vindo ao projeto.');
    }

    public function logout(): void
    {
        $this->validateCsrf();

        /** @var AuthService $auth */
        $auth = $this->container->get(AuthService::class);
        $auth->logout();

        $this->redirect('/', 'Sessao encerrada com sucesso.', 'info');
    }
}
