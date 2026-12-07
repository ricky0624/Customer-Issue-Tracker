<?php

// 從查詢指令取得案件編號；無效指令回傳 null
function parseIssueId($text)
{
    $text = trim($text);

    if (preg_match('/^查詢\s*([0-9]+)$/u', $text, $matches) !== 1) {
        return null;
    }

    // 將 003 整理成 3
    $number = ltrim($matches[1], '0');

    $id = filter_var(
        $number,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 2147483647,
            ],
        ]
    );

    if ($id === false) {
        return null;
    }

    return $id;
}

// 查詢案件並產生 LINE 回覆文字
function getLineReplyText($text)
{
    $id = parseIssueId($text);

    if ($id === null) {
        return '請輸入「查詢 案件編號」，例如：查詢 003。';
    }

    $displayId = str_pad((string) $id, 3, '0', STR_PAD_LEFT);

    try {
        $pdo = require __DIR__ . '/database.php';

        // 僅讀取公開回覆需要的編號與狀態，不讀取內部處理紀錄
        $statement = $pdo->prepare(
            'SELECT id, status FROM issues WHERE id = :id'
        );

        $statement->execute(['id' => $id]);
        $issue = $statement->fetch();

        if ($issue === false) {
            return '查無案件編號：' . $displayId . '，請確認編號後再試。';
        }

        $status = $issue['status'];

        if ($status === 'pending') {
            $statusText = '待處理';
            $description = '已收到您的問題，將安排處理。';
        } elseif ($status === 'processing') {
            $statusText = '處理中';
            $description = '工程師正在處理您的問題。';
        } elseif ($status === 'resolved') {
            $statusText = '已結案';
            $description = '此案件已完成處理並結案。';
        } else {
            $statusText = '未知狀態';
            $description = '請聯絡服務人員確認案件進度。';
        }

        return '案件進度查詢結果' . "\n\n"
            . '案件編號：' . $displayId . "\n"
            . '目前狀態：' . $statusText . "\n\n"
            . $description;
    } catch (PDOException $e) {
        error_log('LINE database error. Code: ' . $e->getCode(), 4);

        return '目前無法查詢案件，請稍後再試。';
    }
}