<?php
define('CAMPUS_AUTH_WRITE', true);
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthService();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $message = $auth->register($username, $password);
    if ($message === null) {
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
        <h5 class="text-center fw-bold mb-3">註冊帳號</h5>
        <form method="post">
            <input name="username" class="form-control mb-2" placeholder="帳號名稱" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="密碼" required>
            <button type="submit" class="btn btn-dark w-100">註冊</button>
        </form>
        <?php if ($message): ?>
            <div class="alert alert-warning mt-3"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <a href="login.php" class="d-block mt-3 text-center text-decoration-none">已有帳號？前往登入</a>
    </div>
</body>
</html>
