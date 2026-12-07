<?php

$databaseConfig = require __DIR__ . '/config/database.php';

// 組合資料庫連線字串
$dsn = 'mysql:host=' . $databaseConfig['host']
    . ';port=' . $databaseConfig['port']
    . ';dbname=' . $databaseConfig['dbname']
    . ';charset=' . $databaseConfig['charset'];

// 建立並回傳 PDO 連線物件
return new PDO(
    $dsn,
    $databaseConfig['username'],
    $databaseConfig['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);