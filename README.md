# 客戶問題追蹤系統
方便服務人員將客戶回報的問題集中管理，客戶也能透過 LINE 官方帳號查詢目前案件狀態。

## 功能介紹
專案主要分成兩個部分：

1. 網頁管理案件
2. LINE 查詢案件

網頁可以新增、修改、刪除和查詢案件，也能記錄問題內容、
處理狀態（待處理、處理中、已結案）與處理紀錄。

使用者可以在 LINE 官方帳號輸入指令，例如「查詢003」，
就能得知目前案件處理狀態。

## 使用技術

- 前端：Vue 3、Bootstrap 5
- 後端：PHP
- 資料庫：MariaDB
- LINE：Messaging API、Webhook、Reply API

## 運作方式

網頁透過 fetch 呼叫 PHP CRUD API，由 PHP 使用 PDO 存取 MariaDB，
再將結果轉成 JSON 回傳給 Vue。

LINE 收到查詢指令後，會透過 Webhook 通知 PHP。
PHP 一樣使用 PDO 存取 MariaDB，再呼叫 Reply API 回覆案件狀態。

網頁和 LINE 使用同一個資料庫，所以網頁修改狀態後，
LINE 再次查詢就能取得更新後的結果。