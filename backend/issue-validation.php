<?php

// 整理並驗證案件欄位，回傳資料與錯誤訊息
function validateIssueData($data)
{
    $issueData = [
        'customer_name' => $data['customer_name'] ?? '',
        'title' => $data['title'] ?? '',
        'description' => $data['description'] ?? '',
        'status' => $data['status'] ?? 'pending',
        'solution' => $data['solution'] ?? '',
    ];

    $validationError = '';

    foreach ($issueData as $field => $value) {
        if (!is_string($value)) {
            $validationError = '案件欄位必須使用文字。';
            break;
        }

        $issueData[$field] = trim($value);
    }

    if ($validationError === '') {
        if (
            $issueData['customer_name'] === '' ||
            $issueData['title'] === '' ||
            $issueData['description'] === ''
        ) {
            $validationError = '客戶名稱、問題標題及問題描述為必填。';
        } elseif (
            mb_strlen($issueData['customer_name'], 'UTF-8') > 150 ||
            mb_strlen($issueData['title'], 'UTF-8') > 150
        ) {
            $validationError = '客戶名稱與問題標題最多各 150 個字元。';
        } elseif (
            strlen($issueData['description']) > 65535 ||
            strlen($issueData['solution']) > 65535
        ) {
            $validationError = '問題描述或處理紀錄超過可儲存的長度。';
        } elseif (
            !in_array(
                $issueData['status'],
                ['pending', 'processing', 'resolved'],
                true
            )
        ) {
            $validationError = '案件狀態不正確。';
        }
    }

    return [
        'data' => $issueData,
        'error' => $validationError,
    ];
}