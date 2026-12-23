<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<?php
$page = basename($_SERVER['SCRIPT_NAME']);
$pageTitles = [
    'profile.php' => '個人檔案', 'profile_edit.php' => '編輯個人資料',
    'message.php' => '私訊', 'chat.php' => '聊天室', 'search.php' => '搜尋',
    'new_post.php' => '新增貼文', 'notify.php' => '通知中心', 'thread.php' => '對話串',
    'login.php' => '登入或註冊', 'register.php' => '註冊帳號',
];
?>
<title><?= $pageTitles[$page] ?? '首頁' ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css?v=responsive_2">
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
