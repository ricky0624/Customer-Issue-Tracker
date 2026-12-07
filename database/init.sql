-- 建立專案資料庫
CREATE DATABASE IF NOT EXISTS customer_issue_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- 選擇專案資料庫
USE customer_issue_tracker;

-- 建立案件資料表
CREATE TABLE IF NOT EXISTS issues (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(150) NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  solution TEXT NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- 新增三筆虛構測試案件
INSERT INTO customer_issue_tracker.issues
  (customer_name, title, description, status, solution)
VALUES
  (
    '宏達科技',
    '3D 模型匯出失敗',
    '匯出模型時出現錯誤，無法產生檔案。',
    'resolved',
    '調整匯出設定後，已確認可以正常匯出。'
  ),
  (
    '聯合精密',
    'API 資料同步異常',
    '同步完成後，部分資料沒有更新。',
    'processing',
    '正在檢查同步紀錄及 API 回傳內容。'
  ),
  (
    '大成機械',
    '設計軟體啟動失敗',
    '開啟軟體時停留在載入畫面。',
    'pending',
    ''
  );