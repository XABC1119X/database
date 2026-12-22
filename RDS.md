# EC2 連線到 RDS MySQL 或 Aurora MySQL

本機不用設定 DB_AUTH，或指定 local。正式環境請明確指定 iam，確認 PHP-FPM 或 Apache 實際收到設定。未設定會使用本機模式。IAM 模式失敗時不會重試密碼登入。

## 部署前

1. 確認版本支援並在 RDS 執行個體或 Aurora 叢集啟用 IAM DB authentication。安全群組只對應用程式來源開放所需 MySQL 連接埠。
2. 使用獨立部署帳號備妥 phptest_social。新資料庫先匯入 sql/schema.sql。需更新結構時，從專案目錄用獨立部署環境的 IAM 帳號執行下列命令，該帳號需有建表和修改結構的權限。IAM 模式跳過自動更新，停用網頁安裝，不會建立範例帳號。

```sh
php -r 'require "core/Database.php"; $cfg = require "config/database.php"; if ($cfg["auth"] !== "iam") exit(1); DatabaseInitializer::migrate(Database::connect());'
```

3. 由管理員建立專用網站帳號。以下以 social_app 為例。

```sql
CREATE USER 'social_app' IDENTIFIED WITH AWSAuthenticationPlugin AS 'RDS';
ALTER USER 'social_app' REQUIRE SSL;
GRANT SELECT, INSERT, UPDATE, DELETE ON phptest_social.* TO 'social_app';
```

4. 將 IAM 角色掛到 EC2，啟用並要求 IMDSv2。以下為角色新增的權限範例。替換區域、帳號和資源 ID。RDS 使用 DbiResourceId，Aurora 使用 DbClusterResourceId。勿用顯示名稱。網站角色無需部署帳號權限。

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

5. 執行 composer install --no-dev，啟用 pdo_mysql、OpenSSL 和 SimpleXML。從 [AWS 憑證下載頁](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/UsingWithRDS.SSL.html) 取得適用區域的 CA bundle，存放於網站目錄之外。使用 RDS 原始端點，Aurora 使用寫入端點。範例值須換成實際設定。

```ini
DB_AUTH=iam
DB_HOST=example.abc123.ap-northeast-1.rds.amazonaws.com
DB_PORT=3306
DB_USER=social_app
DB_SSL_CA=/etc/ssl/certs/global-bundle.pem
AWS_REGION=ap-northeast-1
```

若 S3 位於其他區域，保留 AWS_REGION 給 S3，另外設定 DB_REGION 指向資料庫區域。正式環境關閉 display_errors、啟用 zend.exception_ignore_args，不記錄 token。資料庫直接使用 EC2 instance profile。S3 使用 SDK 預設憑證鏈，確認角色有必要 S3 權限，避免另設長期 AWS 金鑰。

## 驗證

在 EC2 專案目錄使用與網站相同的設定和網站帳號執行。應顯示 social_app 和非空白的 TLS cipher。再測試網站登入、發文及圖片存取。確認所有服務都不再使用舊憑證後才撤銷舊金鑰。

```sh
php -r 'require "core/Database.php"; $cfg = require "config/database.php"; if ($cfg["auth"] !== "iam") exit(1); $db = Database::connect(); echo $db->query("SELECT CURRENT_USER()")->fetchColumn(), PHP_EOL; print_r($db->query("SHOW SESSION STATUS WHERE Variable_name = 0x53736c5f636970686572")->fetch());'
```

[AWS 帳號設定](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/UsingWithRDS.IAMDBAuth.DBAccounts.html) · [角色政策](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/UsingWithRDS.IAMDBAuth.IAMPolicy.html)

## 替代方案：密碼 + TLS 模式（適用於 AWS Academy Learner Lab）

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

注意：`DB_PASS` 請勿寫入程式碼或提交至 Git；設定於 `/etc/php-fpm.d/www.conf` 時，請確認檔案權限僅允許管理員與必要服務讀取（例如 `640`）。此模式同樣會跳過自動建表與停用網頁安裝，需先手動匯入 `sql/schema.sql`。
