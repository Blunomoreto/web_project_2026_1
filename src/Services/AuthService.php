<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

final class AuthService
{
    private ?array $currentUser = null;

    public function __construct(private readonly UserRepository $users)
    {
    }

    public function attemptLogin(string $email, string $password): bool
    {
        $user = $this->users->findAuthByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        $_SESSION['user_id'] = (int) $user['id'];
        $this->currentUser = $this->users->findById((int) $user['id']);

        return true;
    }

    public function registerUser(string $name, string $email, string $password): int
    {
        return $this->users->create([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public function emailExists(string $email): bool
    {
        return $this->users->emailExists($email);
    }

    public function loginById(int $userId): void
    {
        $_SESSION['user_id'] = $userId;
        $this->currentUser = $this->users->findById($userId);
    }

    public function currentUser(): ?array
    {
        $userId = $_SESSION['user_id'] ?? null;

        if ($userId === null) {
            $this->currentUser = null;

            return null;
        }

        if ($this->currentUser !== null && (int) $this->currentUser['id'] === (int) $userId) {
            return $this->currentUser;
        }

        $this->currentUser = $this->users->findById((int) $userId);

        return $this->currentUser;
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
        $this->currentUser = null;
    }
}
