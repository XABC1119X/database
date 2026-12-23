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
<body>
<div class="app-shell app-page">
    <?php include 'partials/sidebar.php'; ?>

    <div class="content page-content page-new_post">
        <header class="feed-header"><div class="feed-title"><span aria-hidden="true">＋</span><h5><?= $pageTitles[$page] ?></h5></div></header>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <div class="card p-3 shadow-sm">
            <form method="post" enctype="multipart/form-data">
                <textarea name="message" class="form-control mb-3" rows="5" placeholder="輸入貼文內容，或只上傳圖片..."></textarea>
                <label class="form-label small text-muted">上傳圖片（可選，JPG / PNG / GIF / WEBP，5MB 以下）</label>
                <input type="file" name="image_file" accept="image/*" class="form-control mb-3">
                <div class="d-flex gap-2">
                    <button type="submit" class="thread-button dark">發佈</button>
                    <a href="index.php" class="thread-button">取消</a>
                </div>
            </form>
        </div>

    </div>
</div>
</body>
</html>
