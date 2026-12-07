<?php

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? '';

if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => '目前只支援 GET、POST、PUT 與 DELETE。',
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// 接收並驗證 POST 傳來的案件資料
if ($method === 'POST') {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => '請提供有效的 JSON 案件資料。',
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    require __DIR__ . '/../../issue-validation.php';

    $validationResult = validateIssueData($data);

    $issueData = $validationResult['data'];
    $validationError = $validationResult['error'];

    if ($validationError !== '') {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $validationError,
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        $pdo = require __DIR__ . '/../../database.php';

        $statement = $pdo->prepare(
            'INSERT INTO issues
                (customer_name, title, description, status, solution)
             VALUES
                (:customer_name, :title, :description, :status, :solution)'
        );

        $statement->execute($issueData);

        // 取得資料庫剛產生的案件編號
        $newId = (int) $pdo->lastInsertId();

        http_response_code(201);
        header('Location: /api/issues.php?id=' . $newId);

        echo json_encode([
            'success' => true,
            'message' => '案件新增成功。',
            'data' => [
                'id' => $newId,
            ],
        ], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        error_log('Database error. SQLSTATE: ' . $e->getCode(), 4);

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => '資料庫處理失敗。',
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

// 讀取網址中的案件編號
$rawId = $_GET['id'] ?? null;
$id = null;

if ($rawId !== null) {
    $id = filter_var(
        $rawId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => '案件編號必須是大於 0 的整數。',
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }
}

// 刪除指定案件
if ($method === 'DELETE') {
    if ($id === null) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => '刪除案件時必須提供案件編號。',
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        $pdo = require __DIR__ . '/../../database.php';

        $statement = $pdo->prepare(
            'DELETE FROM issues WHERE id = :id'
        );

        $statement->execute(['id' => $id]);

        if ($statement->rowCount() === 0) {
            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => '查無此案件。',
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => '案件刪除成功。',
            'data' => [
                'id' => $id,
            ],
        ], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        error_log('Database error. SQLSTATE: ' . $e->getCode(), 4);

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => '資料庫處理失敗。',
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

// 修改指定案件
if ($method === 'PUT') {
    if ($id === null) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => '修改案件時必須提供案件編號。',
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $body = file_get_contents('php://input');
    $data = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => '請提供有效的 JSON 案件資料。',
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    require __DIR__ . '/../../issue-validation.php';

    $validationResult = validateIssueData($data);

    $issueData = $validationResult['data'];
    $validationError = $validationResult['error'];

    if ($validationError !== '') {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $validationError,
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    try {
        $pdo = require __DIR__ . '/../../database.php';

        // 先確認案件存在
        $statement = $pdo->prepare(
            'SELECT id FROM issues WHERE id = :id'
        );

        $statement->execute(['id' => $id]);

        if ($statement->fetch() === false) {
            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => '查無此案件。',
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        // 將網址中的編號加入 SQL 參數
        $issueData['id'] = $id;

        $statement = $pdo->prepare(
            'UPDATE issues
             SET customer_name = :customer_name,
                 title = :title,
                 description = :description,
                 status = :status,
                 solution = :solution
             WHERE id = :id'
        );

        $statement->execute($issueData);

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => '案件修改成功。',
            'data' => [
                'id' => $id,
            ],
        ], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $e) {
        error_log('Database error. SQLSTATE: ' . $e->getCode(), 4);

        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => '資料庫處理失敗。',
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

try {
    $pdo = require __DIR__ . '/../../database.php';

    if ($id !== null) {
        $statement = $pdo->prepare(
            'SELECT id, customer_name, title, description, status, solution,
                    created_at, updated_at
             FROM issues
             WHERE id = :id'
        );

        $statement->execute(['id' => $id]);
        $issue = $statement->fetch();

        if ($issue === false) {
            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => '查無此案件。',
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        http_response_code(200);

        echo json_encode([
            'success' => true,
            'message' => '查詢成功。',
            'data' => $issue,
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $statement = $pdo->prepare(
        'SELECT id, customer_name, title, description, status, solution,
                created_at, updated_at
         FROM issues
         ORDER BY id DESC'
    );

    $statement->execute();
    $issues = $statement->fetchAll();

    http_response_code(200);

    echo json_encode([
        'success' => true,
        'message' => '查詢成功。',
        'data' => $issues,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('Database error. SQLSTATE: ' . $e->getCode(), 4);

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => '資料庫處理失敗。',
    ], JSON_UNESCAPED_UNICODE);
}