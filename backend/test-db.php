<?php

try {
    $pdo = require __DIR__ . '/database.php';

    // 先準備 SQL，以 :id 保留參數位置
    $statement = $pdo->prepare(
        'SELECT id, title, status FROM issues WHERE id = :id'
    );

    // 提供參數並執行
    $statement->execute([
        'id' => 3,
    ]);

    // 取出一筆查詢結果
    $issue = $statement->fetch();

    if ($issue === false) {
        echo 'Issue not found.' . PHP_EOL;
        exit;
    }

    echo json_encode($issue, JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (PDOException $e) {
    echo 'Database operation failed. SQLSTATE: '
        . $e->getCode()
        . PHP_EOL;

    exit(1);
}