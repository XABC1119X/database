# 私訊、群組與刪除功能部署

1. 已有資料庫請先備份。使用有建表和修改結構權限的部署帳號選取網站資料庫，確認 chat_messages 尚無 group_id，並確認 posts.parent_id、post_likes.post_id、post_comments.post_id 外鍵均為 ON DELETE CASCADE，執行 sql/social-upgrade.sql 一次。全新安裝使用更新後的 sql/schema.sql 即可。本機 local 模式會自動更新，遠端 iam 或 password 模式需要手動更新。更新前請先在測試環境驗證。
2. 網站資料庫帳號需要對 chat_groups、chat_members 有 SELECT 和 INSERT 權限，對 chat_messages 有 SELECT、INSERT 和 UPDATE（text、image），對 posts、post_comments 有 DELETE。保留既有權限。
3. 在私有 S3 bucket 的 uploads/chat/* 允許網站角色 s3:GetObject 和 s3:PutObject。沿用 AWS_REGION 和 S3_BUCKET。PHP 需啟用 mbstring、pdo_mysql，upload_max_filesize 至少 5M，post_max_size 建議 8M 以上，反向代理也須允許。聊天圖片使用有效 30 分鐘的簽名網址，請勿轉傳網址。
4. 更新所有網站節點並重新整理舊分頁。使用測試帳號驗證一對一、群組的純圖片和圖文訊息，確認非成員不能開啟群組。連點送出應只出現一次，重新輸入相同文字應可再送一次。
5. 驗證作者可刪除貼文和回覆，其他人看不到刪除按鈕。刪除主貼文或留言時，底下所有回覆和按讚也會一起刪除。舊版 post_comments 直接刪除。既有通知、私訊分享摘要、S3 原檔和歷史重複訊息不回溯清理。

## 收回私訊

一對一與群組皆可收回自己的訊息，沒有時間限制。收回會清空文字及圖片路徑，保留訊息編號、寄件者、時間與防重送識別碼。已套用 social-upgrade.sql 的網站不用再修改資料表。舊分頁請重新整理一次。確認兩端在下一次輪詢顯示「已收回訊息」，重新整理後也不再顯示原文。已下載的副本、S3 原檔和仍有效的簽名網址不會被撤銷。

## 檢舉與反省專區

遠端資料庫先執行 sql/reports.sql，再更新程式，否則登入及使用者查詢會找不到新資料表。網站帳號需要 report_state 的 SELECT、INSERT、UPDATE 和 user_reports 的 SELECT、INSERT、DELETE 權限。新安裝的 schema.sql 已包含這兩張表。本機 local 會自動建表。

登入後可從其他人的個人檔案檢舉。每次確認會計入一次，同一帳號可反覆檢舉，重送同一份表單只算一次。第一次累積 6 次顯示「此用戶不老實」，之後每輪 5 次。此標籤僅由計數觸發，未經人工查核。標註期間暫停受理。本人在個人檔案反省專區完整輸入「我錯了」送出後，移除標籤並清除本輪紀錄。已開啟的其他頁面重新整理後會更新。
