# XABC1119X 社群網站

網站支援貼文、留言、追蹤、私訊、群組聊天及用戶檢舉。PHP 連線至本機 MySQL、Amazon RDS 或 Aurora MySQL，圖片存放在私有 S3 bucket。多台網站主機可共用 MySQL Session。

**升級既有網站時，先更新資料庫，再部署 PHP 程式。** 缺少檢舉資料表會影響登入和使用者查詢。

- [本機開發](#本機開發)
- [新安裝與舊版升級](#新安裝與舊版升級)
- [社群功能與驗收](#社群功能與驗收)
- [部署後驗證](#部署後驗證)

## 系統需求

- PHP 8.1 以上版本
- PHP 擴充：`pdo_mysql`、`mbstring`、`openssl`、`simplexml`
- 部署環境執行：

```sh
composer install --no-dev
```

## 環境變數總覽

本專案未安裝 `dotenv` 套件，所有環境變數皆直接透過 `getenv()` 讀取，**放置 `.env` 檔案不會生效**。請設定在 PHP-FPM（`/etc/php-fpm.d/www.conf`）或執行 CLI 前匯出。

| 變數名稱 | 適用模式 | 必填 | 範例 / 預設值 | 說明 |
| :--- | :--- | :---: | :--- | :--- |
| `DB_AUTH` | 全部 | 正式環境必填 | `local` / `iam` / `password` | 未設定時預設為 `local`（本機模式） |
| `DB_HOST` | `iam` / `password` | 是 | `example.abc123.ap-northeast-1.rds.amazonaws.com` | RDS 原始端點，或 Aurora 寫入端點 |
| `DB_PORT` | `iam` / `password` | 否 | `3306` | MySQL 連接埠 |
| `DB_NAME` | `password` | 否 | `phptest_social` | 資料庫名稱（`iam` 與 `local` 模式固定為 `phptest_social`） |
| `DB_USER` | `iam` / `password` | 是 | `social_app` | 資料庫帳號 |
| `DB_PASS` | `password` | 是 | `your_db_password` | 資料庫密碼（請勿寫入程式碼或提交至 Git） |
| `DB_REGION` | `iam` | 否 | `ap-northeast-1` | 當 RDS 與 S3 位於不同區域時使用；未設則沿用 `AWS_REGION` |
| `DB_SSL_CA` | `iam` / `password` | 是 | `/etc/ssl/certs/global-bundle.pem` | AWS RDS CA bundle 憑證絕對路徑，須存在且網站執行身分可讀取 |
| `AWS_REGION` | S3 / `iam` | 是 | `ap-northeast-1` | AWS 區域（亦接受 `AWS_DEFAULT_REGION`） |
| `S3_BUCKET` | S3 | 是 | `your-bucket-name` | S3 Bucket 名稱（只填名稱，勿加 `s3://` 或網址） |
| `CAMPUS_SESSION_STORE` | Session | 否 | `local` / `mysql` | 未設定時預設為 `local`；多主機擴展請設 `mysql` |
| `CAMPUS_COOKIE_SECURE` | Session (`mysql`) | 否 | `1`（HTTPS）/ `0`（HTTP） | `mysql` 模式下預設 `1`；若尚未掛載 HTTPS，務必設為 `0` |

## 本機開發

本機不用設定 `DB_AUTH`（或指定 `local`），預設連線為：

- Host：`127.0.0.1`
- Port：`3306`
- Database：`phptest_social`
- Username：`root`
- Password：空

本機模式下，首次啟動會自動執行建表、migration 與建立範例帳號。

## 新安裝與舊版升級

本機 `local` 模式會自動建表和更新結構。遠端 `iam` 與 `password` 模式停用網頁安裝和自動更新，也不建立範例帳號。以下步驟使用具備建表和修改結構權限的部署帳號，請先備份並在測試環境驗證。

| 情境 | 需要執行的 SQL |
| --- | --- |
| 新建遠端資料庫 | 匯入 [schema.sql](sql/schema.sql)，內含群組、私訊與檢舉資料表。腳本會建立並選取 `phptest_social`，使用自訂資料庫名稱時請先調整腳本。 |
| 舊版私訊尚未支援群組 | 選取網站資料庫，確認 `chat_messages` 尚無 `group_id`、`image`、`request_id` 後執行 [social-upgrade.sql](sql/social-upgrade.sql) 一次。已套用者不需為收回功能重跑。 |
| 舊版尚未支援檢舉 | 在網站資料庫執行 [reports.sql](sql/reports.sql)，建立 `report_state` 和 `user_reports`。 |
| 使用 MySQL 共享 Session | 在啟用前另行執行 [008_sessions.sql](sql/008_sessions.sql)，新安裝也需要。 |

升級前請確認 `posts.parent_id`、`post_likes.post_id` 和 `post_comments.post_id` 的外鍵都使用 `ON DELETE CASCADE`，讓刪除貼文時能一併移除回覆與按讚。

### 網站帳號權限

保留既有的網站讀寫權限。若採用逐表授權，請確認下列操作已開放。

| 資料表 | 功能所需權限 |
| --- | --- |
| `chat_groups`、`chat_members` | SELECT、INSERT |
| `chat_messages` | SELECT、INSERT，以及對 `text`、`image` 的 UPDATE |
| `posts`、`post_comments` | DELETE |
| `report_state` | SELECT、INSERT、UPDATE |
| `user_reports` | SELECT、INSERT、DELETE |
| `sessions`（使用共享 Session 時） | SELECT、INSERT、UPDATE、DELETE |

## 資料庫設定（RDS MySQL / Aurora MySQL）

### 事前準備

- 安全群組只對應用程式來源（例如 EC2 Security Group）開放所需 MySQL 連接埠（`3306`）。
- 從 [AWS 憑證下載頁](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/UsingWithRDS.SSL.html) 取得適用區域的 CA bundle，存放於網站目錄之外（例如 `/etc/ssl/certs/global-bundle.pem`）。

---

### 模式 A：IAM 驗證（`DB_AUTH=iam`，正式環境建議）

正式環境請明確指定 `DB_AUTH=iam`，確認 PHP-FPM 或 Apache 實際收到設定。IAM 模式失敗時不會重試密碼登入，資料庫直接使用 EC2 instance profile，請避免另設長期 AWS 金鑰，也不要記錄登入 token。

1. 確認資料庫版本支援，並在 RDS 執行個體或 Aurora 叢集啟用 **IAM DB authentication**。
2. 新資料庫先匯入 `sql/schema.sql`。若選擇用 PHP 更新既有資料庫結構，請從專案目錄以獨立的 IAM 部署帳號執行下列指令。完成後不用重跑群組與檢舉升級 SQL。

```sh
php -r 'require "core/Database.php"; $cfg = require "config/database.php"; if ($cfg["auth"] !== "iam") exit(1); DatabaseInitializer::migrate(Database::connect());'
```

3. 由管理員建立專用網站帳號（以下以 `social_app` 為例）：

```sql
CREATE USER 'social_app' IDENTIFIED WITH AWSAuthenticationPlugin AS 'RDS';
ALTER USER 'social_app' REQUIRE SSL;
GRANT SELECT, INSERT, UPDATE, DELETE ON phptest_social.* TO 'social_app';
```

4. 將 IAM 角色掛到 EC2，啟用並要求 IMDSv2。以下為角色新增的權限範例，請替換區域、帳號 ID 與資源 ID（RDS 使用 `DbiResourceId`，Aurora 使用 `DbClusterResourceId`，勿用顯示名稱；網站角色無需部署帳號權限）：

```json
{
  "Version": "2012-10-17",
  "Statement": [{
    "Effect": "Allow",
    "Action": "rds-db:connect",
    "Resource": "arn:aws:rds-db:REGION:ACCOUNT_ID:dbuser:RESOURCE_ID/social_app"
  }]
}
```

5. 設定環境變數（使用 RDS 原始端點，Aurora 使用寫入端點；若 S3 位於其他區域，保留 `AWS_REGION` 給 S3，另外設定 `DB_REGION` 指向資料庫區域）：

```ini
DB_AUTH=iam
DB_HOST=example.abc123.ap-northeast-1.rds.amazonaws.com
DB_PORT=3306
DB_USER=social_app
DB_SSL_CA=/etc/ssl/certs/global-bundle.pem
AWS_REGION=ap-northeast-1
S3_BUCKET=your-bucket-name
```

參考文件：[AWS 帳號設定](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/UsingWithRDS.IAMDBAuth.DBAccounts.html) · [角色政策](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/UsingWithRDS.IAMDBAuth.IAMPolicy.html)

---

### 模式 B：密碼 + TLS 驗證（`DB_AUTH=password`，適用於 AWS Academy Learner Lab）

若使用 AWS Academy Learner Lab 等無法修改 IAM 角色以加入 `rds-db:connect` 的環境，可改用 `DB_AUTH=password`。此模式仍會驗證 RDS CA 憑證並加密連線，S3 圖片則繼續使用 EC2 IAM Role。

```ini
DB_AUTH=password
DB_HOST=example.abc123.us-east-1.rds.amazonaws.com
DB_PORT=3306
DB_USER=your_db_user
DB_PASS=your_db_password
DB_SSL_CA=/etc/ssl/certs/global-bundle.pem
AWS_REGION=us-east-1
S3_BUCKET=your-bucket-name
```

注意事項：

- `DB_PASS` 請勿寫入程式碼或提交至 Git。
- 設定於 `/etc/php-fpm.d/www.conf` 時，請確認檔案權限僅允許管理員與必要服務讀取（例如 `chmod 640`）。
- 首次安裝或升級請依照[新安裝與舊版升級](#新安裝與舊版升級)準備資料庫。

## 圖片儲存（Amazon S3）

使用 AWS SDK 預設憑證來源（例如 EC2 IAM 角色），允許 `s3:GetObject` 和 `s3:PutObject` 存取該 bucket 的 `uploads/avatars/*`、`uploads/posts/*`、`uploads/chat/*`，並保持 bucket 為私有。

網站與搬移工具皆須設定環境變數 `AWS_REGION` 與 `S3_BUCKET`（只填 bucket 名稱）。

每張圖片上限為 5 MB，支援 JPG、PNG、GIF、WebP。PHP 的 `upload_max_filesize` 至少設為 `5M`，`post_max_size` 建議至少 `8M`，並確認反向代理允許相應大小的請求。聊天圖片的簽名網址有效 30 分鐘，請勿轉傳。

### 搬移既有頭像和貼文圖片至 S3

1. 在原始專案執行預覽：

```sh
php migrate-images.php
```

2. 執行上傳並驗證，確認所有圖片都顯示 `Verified`（重跑時同名物件只比對內容，不覆寫）：

```sh
php migrate-images.php --upload
```

3. 部署網站後，確認頭像、貼文和回覆能顯示及上傳。資料庫保留 `uploads/...` 物件名稱，頁面使用有效 30 分鐘的簽名網址。
4. 驗證完成後另行移除本機 `uploads` 和 Git 已追蹤的副本（忽略規則不會移除 Git 歷史）。部署時排除 `uploads`、`.git`，並限制瀏覽器直接存取 `vendor` 和設定檔。

新圖片只使用 PHP 上傳暫存檔；未設定 S3 時上傳會失敗，頁面顯示預設圖示。

## 跨主機 Session 共享（MySQL Sessions）

多台 EC2 或接在 Load Balancer 後方時，請使用共享 MySQL Session：

1. 在目標資料庫執行一次 `sql/008_sessions.sql`，建立 `sessions` 資料表。
2. 設定以下環境變數：

```ini
CAMPUS_SESSION_STORE=mysql
CAMPUS_COOKIE_SECURE=0
```

- 網站或 ALB 目前若僅使用 **HTTP**（尚未掛載 TLS/SSL 憑證），`CAMPUS_COOKIE_SECURE` 必須設為 `0`，否則瀏覽器不會回傳登入 Cookie。
- 啟用 **HTTPS** 後，請將 `CAMPUS_COOKIE_SECURE` 改回 `1`（或移除該變數以套用預設值 `1`）。

## EC2（httpd + PHP-FPM）部署設定

以下以 Amazon Linux（`httpd` + `php-fpm`）為例：

### 1. 下載 AWS RDS SSL CA 憑證

```sh
sudo curl -fsSL https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem -o /etc/ssl/certs/global-bundle.pem
sudo chmod 644 /etc/ssl/certs/global-bundle.pem
```

### 2. 設定 PHP-FPM 環境變數

`/etc/php-fpm.d/` 底下所有 `*.conf` 都會被載入，但**不可另建一個重複定義 `[www]` 或未宣告 pool 的 `.conf` 檔**。請直接將 `env[...]` 附加在 `/etc/php-fpm.d/www.conf` 最尾端：

```ini
env[DB_AUTH] = iam
env[DB_HOST] = example.abc123.ap-northeast-1.rds.amazonaws.com
env[DB_PORT] = 3306
env[DB_USER] = social_app
env[DB_SSL_CA] = /etc/ssl/certs/global-bundle.pem
env[AWS_REGION] = ap-northeast-1
env[S3_BUCKET] = your-bucket-name
env[CAMPUS_SESSION_STORE] = mysql
env[CAMPUS_COOKIE_SECURE] = 0
```

> 若使用 `password` 模式，將 `env[DB_AUTH]` 改為 `password`，填入對應的 `env[DB_USER]` 與 `env[DB_PASS]`，並執行 `sudo chmod 640 /etc/php-fpm.d/www.conf`。

### 3. 調整 PHP 上傳上限與錯誤輸出設定

建議新增 `/etc/php.d/99-app.ini`（避免預設 `upload_max_filesize = 2M` 擋掉 2–5MB 的圖片，並關閉正式環境錯誤輸出）：

```ini
file_uploads = On
upload_max_filesize = 10M
post_max_size = 12M
display_errors = Off
zend.exception_ignore_args = On
```

### 4. 限制敏感目錄直接存取

在 Apache 設定檔（例如 `/etc/httpd/conf.d/block-sensitive.conf`）中禁止瀏覽器直接存取 `.git`、`vendor`、`config`、`sql`、`data` 等目錄：

```apache
<DirectoryMatch "/\.(git)|/(vendor|config|sql|data)(/|$)">
    Require all denied
</DirectoryMatch>
```

### 5. 檢查設定並啟動 / 重啟服務

```sh
sudo php-fpm -t && sudo systemctl enable --now php-fpm httpd && sudo systemctl restart php-fpm httpd
```

> 若在 Launch Template User Data 中以 `root` 執行 `composer install --no-dev`，請先設定 `export HOME=/root COMPOSER_ALLOW_SUPERUSER=1`。

## 社群功能與驗收

更新所有網站節點並重新整理舊分頁後，用測試帳號驗證以下操作。

| 功能 | 驗收方式 |
| --- | --- |
| 貼文與留言 | 只有作者看到刪除按鈕。刪除主貼文或留言時，底下所有回覆與按讚會一起移除。舊版 `post_comments` 留言直接刪除。 |
| 一對一私訊 | 追蹤對方後可傳送文字、純圖片或圖文。連點送出只出現一則訊息，重新輸入相同文字可以再次送出。 |
| 群組聊天 | 到「私訊」選擇「建立群組」，輸入名稱並勾選至少兩位已追蹤的朋友。確認成員可收發圖片和文字，非成員無法開啟群組。 |
| 收回訊息 | 在私訊或群組收回自己的訊息，沒有時間限制。雙方在下一次更新時應看到「已收回訊息」，重新整理後也不再顯示原文。 |

收回會清空文字及圖片路徑，保留訊息編號、寄件者、時間與防重送識別碼。已下載的副本、S3 原檔和仍有效的簽名網址不會被撤銷。刪除貼文或升級網站也不會回溯清除既有通知、私訊分享摘要或歷史重複訊息。

### 檢舉與反省專區

1. 登入後可在其他人的個人檔案點選「檢舉」。同一帳號可重複檢舉，每次確認計入一次。重送同一份表單只算一次。
2. 首次累積 **6 次**檢舉後，頭像旁顯示「此用戶不老實」。標籤依次數自動顯示，未經人工查核。標註期間暫停受理檢舉。
3. 只有本人能在個人檔案的「反省專區」輸入 `我錯了` 並送出。文字須完全相符，不能加空格或標點。
4. 成功後移除標籤，清除本輪紀錄。之後每輪累積 **5 次**就會再次標註。已開啟的其他頁面重新整理後會更新。

## 部署後驗證

### 資料庫連線與 TLS 驗證

在 EC2 專案目錄中載入與網站相同的環境變數後執行，確認帳號名稱正確且 TLS cipher 為非空白值。

- **IAM 模式（`DB_AUTH=iam`）**：

```sh
php -r 'require "core/Database.php"; $cfg = require "config/database.php"; if ($cfg["auth"] !== "iam") exit(1); $db = Database::connect(); echo $db->query("SELECT CURRENT_USER()")->fetchColumn(), PHP_EOL; print_r($db->query("SHOW SESSION STATUS WHERE Variable_name = 0x53736c5f636970686572")->fetch());'
```

- **密碼模式（`DB_AUTH=password`）**：

```sh
php -r 'require "core/Database.php"; $cfg = require "config/database.php"; if ($cfg["auth"] !== "password") exit(1); $db = Database::connect(); echo $db->query("SELECT CURRENT_USER()")->fetchColumn(), PHP_EOL; print_r($db->query("SHOW SESSION STATUS WHERE Variable_name = 0x53736c5f636970686572")->fetch());'
```

完成後再於瀏覽器測試登入、發文與圖片上傳 / 顯示。確認所有服務都不再使用舊憑證後才撤銷舊金鑰。

### 查看錯誤紀錄

```sh
sudo tail -n 50 /var/log/php-fpm/www-error.log /var/log/httpd/error_log
```
