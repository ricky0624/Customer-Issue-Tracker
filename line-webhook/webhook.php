<?php
// 只接受 POST 請求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method Not Allowed');
}

// 載入本機的 LINE 設定
$lineConfig = require __DIR__ . '/../backend/config/line.php';

// 讀取原始 Request Body
$requestBody = file_get_contents('php://input');

if ($requestBody === false) {
    http_response_code(500);
    exit('Unable to read request body');
}

// 取得 LINE 放在 Header 中的簽章
$lineSignature = $_SERVER['HTTP_X_LINE_SIGNATURE'] ?? '';

// 使用原始 Body 與 Channel Secret 計算簽章
$hash = hash_hmac(
    'sha256',
    $requestBody,
    $lineConfig['channel_secret'],
    true
);

$expectedSignature = base64_encode($hash);

// 比對簽章；缺少簽章或內容不符，都拒絕處理
if (!hash_equals($expectedSignature, $lineSignature)) {
    http_response_code(403);
    exit('Invalid signature');
}

// 簽章驗證成功後，將 JSON 轉成 PHP 陣列
$webhookData = json_decode($requestBody, true);

// 確認資料與事件清單的格式
if (!is_array($webhookData) ||
    !is_array($webhookData['events'] ?? null)) {
    http_response_code(400);
    exit('Invalid webhook data');
}

// 載入案件查詢與回覆函式
require __DIR__ . '/../backend/line-query.php';

// 逐一處理事件
foreach ($webhookData['events'] as $event) {
    $eventType = $event['type'] ?? '';
    $messageType = $event['message']['type'] ?? '';

    // 收到文字訊息時，查詢案件並回覆
    if ($eventType === 'message' && $messageType === 'text') {
        $replyToken = $event['replyToken'] ?? '';

        // 沒有 Reply Token 的事件就跳過
        if ($replyToken === '') {
            continue;
        }

        // 讀取使用者文字，產生案件查詢回覆
        $messageText = $event['message']['text'] ?? '';
        $replyText = getLineReplyText($messageText);

        // 準備回覆資料
        $replyData = [
            'replyToken' => $replyToken,
            'messages' => [
                [
                    'type' => 'text',
                    'text' => $replyText,
                ],
            ],
        ];

        // 建立對 LINE Reply API 的 cURL 操作
        $curl = curl_init('https://api.line.me/v2/bot/message/reply');

        // 設定請求方式、Header、Body 與等待時間
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $lineConfig['channel_access_token'],
            ],
            CURLOPT_POSTFIELDS => json_encode($replyData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
        ]);

        // 發送請求並取得結果
        $response = curl_exec($curl);
        $httpStatus = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);

        // 分別檢查連線是否成功、LINE 是否接受請求
        if ($response === false || $httpStatus !== 200) {
            error_log(
                'LINE reply failed. HTTP: ' . $httpStatus .
                '; cURL error: ' . $curlError,
                4
            );

            http_response_code(500);
            exit('Unable to reply');
        }

        error_log('LINE reply succeeded.', 4);
    }
}

http_response_code(200);
echo 'Webhook received.';