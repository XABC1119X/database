<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = requireLogin();
$userService = new UserService();
$error = '';

$info = $userService->getUser($user);
$avatar = $info['avatar'] ?? 'img/avatar.png';
$bio = $info['bio'] ?? '';
$gender = $info['gender'] ?? '男性';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $uploadedAvatar = UploadService::saveImageFile($_FILES['avatar_file'] ?? [], 'avatars');
        $avatarToSave = $uploadedAvatar ?: $avatar;
        $userService->updateProfile(
            $user,
            $avatarToSave,
            $_POST['bio'] ?? '',
            $_POST['gender'] ?? '男性'
        );
        header('Location: profile.php');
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

    <div class="content page-content page-profile_edit">
        <header class="feed-header"><div class="feed-title"><span aria-hidden="true">✏️</span><h5><?= $pageTitles[$page] ?></h5></div><a class="thread-button" href="profile.php">返回</a></header>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="card p-4 shadow-sm">
            <div class="mb-3">
                <label class="form-label">目前大頭照</label><br>
                <img src="<?= htmlspecialchars(S3Images::url($avatar)) ?>" style="width:80px; height:80px; border-radius:50%; object-fit:cover;">
                <?= reportBadge($info) ?>
            </div>
            <div class="mb-3">
                <label class="form-label">上傳新大頭照</label>
                <input type="file" name="avatar_file" accept="image/*" class="form-control">
                <div class="form-text">支援 JPG / PNG / GIF / WEBP，5MB 以下。不選檔案就保留原本大頭照。</div>
            </div>
            <div class="mb-3">
                <label class="form-label">個人簡介</label>
                <textarea name="bio" class="form-control" rows="4"><?= htmlspecialchars($bio) ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">性別</label>
                <select name="gender" class="form-select">
                    <option <?= $gender === '男性' ? 'selected' : '' ?>>男性</option>
                    <option <?= $gender === '女性' ? 'selected' : '' ?>>女性</option>
                    <option <?= $gender === '其他' ? 'selected' : '' ?>>其他</option>
                </select>
            </div>
            <button class="btn btn-dark">儲存</button>
        </form>
    </div>
</div>
</body>
</html>
