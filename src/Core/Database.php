<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private ?PDO $connection = null;

    public function __construct(private readonly array $config)
    {
    }

    public function connection(): PDO
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $driver = $this->config['driver'] ?? 'sqlite';

        if ($driver !== 'sqlite') {
            throw new RuntimeException('Este projeto esta configurado para SQLite. Ajuste "database.driver" para "sqlite".');
        }

        $dsn = $this->makeDsn();

        try {
            $this->connection = new PDO(
                $dsn,
                null,
                null,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Nao foi possivel abrir o arquivo SQLite. Confira o caminho configurado e a extensao pdo_sqlite.',
                previous: $exception
            );
        }

        $this->connection->exec('PRAGMA foreign_keys = ON');

        return $this->connection;
    }

    private function makeDsn(): string
    {
        if (!extension_loaded('pdo_sqlite')) {
            throw new RuntimeException(
                'A extensao pdo_sqlite nao esta habilitada no PHP. Ative pdo_sqlite para usar o banco local em arquivo.'
            );
        }

        $path = $this->config['path'] ?? null;

        if (!is_string($path) || trim($path) === '') {
            throw new RuntimeException('A configuracao "database.path" e obrigatoria para o driver SQLite.');
        }

        return 'sqlite:' . $path;
    }
}
