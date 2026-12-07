# 客戶問題追蹤系統前端

這個資料夾是客戶問題追蹤系統的前端，使用 Vue 3 和 Bootstrap 5。網頁透過 PHP API 查詢與管理案件。

## 本機開發

先啟動位於 `http://127.0.0.1:8000` 的 PHP API，再從專案根目錄執行以下指令。

```sh
cd frontend
npm install
npm run dev
```

## 建置

在 `frontend` 資料夾執行 `npm run build`，建置結果會放在 `dist/`。
