<?php

if (!is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0755, true);
}

$dbConnection = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION');

if ($dbConnection === false || $dbConnection === '' || $dbConnection === 'sqlite') {
    $sourceDb = __DIR__ . '/../database/database.sqlite';
    $targetDb = '/tmp/database.sqlite';

    if (!file_exists($targetDb) && file_exists($sourceDb)) {
        copy($sourceDb, $targetDb);
    }

    if (file_exists($targetDb)) {
        $_ENV['DB_CONNECTION'] = $_SERVER['DB_CONNECTION'] = 'sqlite';
        putenv('DB_CONNECTION=sqlite');

        $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = $targetDb;
        putenv('DB_DATABASE=' . $targetDb);
    }
}

require __DIR__ . '/../public/index.php';
