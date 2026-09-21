<div id="newPostModal" class="pop-out">
    <div class="pop-out-panel">
        <h1>⚔︎</h1>
        <h5>新增貼文</h5>
        <?php if (isset($user) && $user): ?>
            <form method="post" action="index.php" enctype="multipart/form-data" id="newPostForm">
                <input type="hidden" name="action" value="post">
                <textarea name="message" class="form-control mb-3" rows="5" placeholder="有什麼新鮮事？也可以只上傳圖片..."></textarea>
                <label class="form-label small text-muted">上傳圖片（可選，JPG / PNG / GIF / WEBP，5MB 以下）</label>
                <input type="file" name="image_file" accept="image/*" class="form-control mb-3">
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="close-button thread-button">取消</button>
                    <button type="submit" class="thread-button dark">發佈</button>
                </div>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">登入後可貼文</div>
            <div class="button-group">
                <a href="login.php" class="thread-button dark">👤 登入 / 註冊</a>
                <button type="button" class="close-button thread-button">取消</button>
            </div>
        <?php endif; ?>
    </div>
</div>
