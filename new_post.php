<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = currentUser();
$postService = new PostService();
$error = '';

if (!$user) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $imagePath = UploadService::saveImageFile($_FILES['image_file'] ?? [], 'posts');
        $postService->createPost($user, $_POST['message'] ?? '', $imagePath);
        header('Location: index.php');
        exit();
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'partials/head.php'; ?>
</head>
<body class="bg-light">
<div class="container py-4 d-flex">
    <?php include 'partials/sidebar.php'; ?>

    <div class="content">
        <h3 class="fw-normal">➕ 新增貼文</h3>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <div class="card p-3 shadow-sm" style="max-width: 620px;">
            <form method="post" enctype="multipart/form-data">
                <textarea name="message" class="form-control mb-3" rows="5" placeholder="輸入貼文內容，或只上傳圖片..."></textarea>
                <label class="form-label small text-muted">上傳圖片（可選，JPG / PNG / GIF / WEBP，5MB 以下）</label>
                <input type="file" name="image_file" accept="image/*" class="form-control mb-3">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success">發佈</button>
                    <a href="index.php" class="btn btn-secondary">取消</a>
                </div>
            </form>
        </div>
        <p class="text-muted small mt-3">新增貼文。</p>
    </div>
</div>
</body>
</html>
