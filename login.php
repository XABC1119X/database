<?php
define('CAMPUS_AUTH_WRITE', true);
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthService();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $error = $auth->login($username, $password);
    if ($error === null) {
        header('Location: index.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head><?php include 'partials/head.php'; ?></head>
<body class="auth-page">
    <div class="card-style text-center">
        <h5 class="fw-bold mb-3">登入或註冊</h5>
        <p class="text-muted">查看人們談論的主題，並加入對話。</p>
        <form method="post">
            <input name="username" class="form-control mb-2" placeholder="帳號名稱" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="密碼" required>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-dark">登入</button>
                <a href="register.php" class="btn btn-outline-dark">註冊</a>
            </div>
        </form>
        <?php if ($error): ?>
            <div class="alert alert-danger mt-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </div>
</body>
</html>
