<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$config = require $projectRoot . '/config/app.php';
$databaseConfig = $config['database'] ?? [];
$databasePath = $databaseConfig['path'] ?? ($projectRoot . '/database/trocaedoa.sqlite');
$schemaPath = $projectRoot . '/database/schema.sql';
$seedPath = $projectRoot . '/database/seed.sql';
$fresh = in_array('--fresh', $argv, true);

if (($databaseConfig['driver'] ?? '') !== 'sqlite') {
    fwrite(STDERR, "A configuracao atual nao esta usando SQLite.\n");
    exit(1);
}

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "A extensao pdo_sqlite nao esta habilitada no PHP.\n");
    exit(1);
}

if (!is_dir(dirname($databasePath))) {
    mkdir(dirname($databasePath), 0777, true);
}

if ($fresh && is_file($databasePath)) {
    unlink($databasePath);
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');

$schemaSql = file_get_contents($schemaPath);
$seedSql = file_get_contents($seedPath);

if ($schemaSql === false || $seedSql === false) {
    fwrite(STDERR, "Nao foi possivel ler schema.sql ou seed.sql.\n");
    exit(1);
}

$pdo->exec($schemaSql);
$pdo->exec($seedSql);

fwrite(STDOUT, "Banco SQLite preparado em: {$databasePath}\n");
