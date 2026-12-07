<?php

require __DIR__ . '/line-query.php';

$messages = [
    '查詢 003',
    '查詢 001',
    '查詢 002',
    '查詢 999',
    '你好',
    '查詢 0',
];

foreach ($messages as $message) {
    echo '輸入：' . $message . PHP_EOL;
    echo getLineReplyText($message) . PHP_EOL . PHP_EOL;
}