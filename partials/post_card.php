<?php

function renderPostCard(array $post, array $users, ?string $currentUser): string
{
    ob_start();
    $postUser = $post['user'] ?? $post['username'] ?? '';
    $avatar = $users[$postUser]['avatar'] ?? 'img/avatar.png';
    $timestamp = $post['time'] ?? $post['created_at'] ?? '';
    $postId = (int) ($post['id'] ?? 0);
    $message = trim((string) ($post['message'] ?? ''));
    ?>
    <article class="post-card" data-post-id="<?= $postId ?>">
        <div class="post-layout">
            <a href="profile.php?u=<?= urlencode($postUser) ?>" aria-label="查看 @<?= htmlspecialchars($postUser) ?>">
                <img src="<?= htmlspecialchars(S3Images::url($avatar)) ?>" class="post-avatar" alt="@<?= htmlspecialchars($postUser) ?>">
            </a>
            <div class="post-main">
                <div class="post-meta">
                    <a href="profile.php?u=<?= urlencode($postUser) ?>" class="post-user">@<?= htmlspecialchars($postUser) ?></a>
                    <?= reportBadge($users[$postUser] ?? null) ?>
                    <?= deleteButton($post, $currentUser) ?>
                    <span class="post-time"><?= htmlspecialchars($timestamp) ?></span>
                </div>

                <?php if ($message !== ''): ?>
                    <p class="post-text"><?= nl2br(htmlspecialchars($message)) ?></p>
                <?php endif; ?>

                <?php if (!empty($post['image'] ?? '')): ?>
                    <a href="thread.php?id=<?= $postId ?>">
                        <img src="<?= htmlspecialchars(S3Images::url($post['image'])) ?>" class="post-image" alt="貼文圖片">
                    </a>
                <?php endif; ?>

                <div class="post-actions">
                    <?php if ($currentUser): ?>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="post_id" value="<?= $postId ?>">
                            <input type="hidden" name="action" value="like">
                            <button type="submit" class="action-pill">♡ <?= (int) ($post['likes'] ?? 0) ?></button>
                        </form>
                        <a href="thread.php?id=<?= $postId ?>" class="action-pill">💬 <?= (int) ($post['reply_count'] ?? 0) ?></a>
                        <button type="button" class="action-pill share-post-button" data-post-id="<?= $postId ?>" data-post-author="<?= htmlspecialchars($postUser) ?>" data-post-text="<?= htmlspecialchars(mb_substr($message, 0, 60, 'UTF-8')) ?>">↗ 分享</button>
                    <?php else: ?>
                        <span class="action-pill">♡ <?= (int) ($post['likes'] ?? 0) ?></span>
                        <a href="thread.php?id=<?= $postId ?>" class="action-pill">💬 <?= (int) ($post['reply_count'] ?? 0) ?></a>
                    <?php endif; ?>
                </div>

                <?php if ($currentUser): ?>
                    <form method="post" enctype="multipart/form-data" class="reply-box">
                        <input type="hidden" name="post_id" value="<?= $postId ?>">
                        <input type="hidden" name="action" value="comment">
                        <input name="comment" class="form-control form-control-sm mb-2" placeholder="回覆 @<?= htmlspecialchars($postUser) ?>...">
                        <div class="d-flex gap-2 align-items-center">
                            <input type="file" name="image_file" accept="image/*" class="form-control form-control-sm">
                            <button type="submit" class="thread-button dark">送出</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if (!empty($post['replies'] ?? []) || !empty($post['comments'] ?? [])): ?>
                    <div class="reply-preview">
                        <?php foreach ($post['replies'] ?? [] as $reply): ?>
                            <div class="reply-preview-item small">
                                <a href="profile.php?u=<?= urlencode($reply['user']) ?>" class="fw-bold">@<?= htmlspecialchars($reply['user']) ?></a>
                                <?= htmlspecialchars($reply['message'] ?? '') ?>
                            <?= deleteButton($reply, $currentUser) ?>
                            </div>
                        <?php endforeach; ?>
                        <?php foreach ($post['comments'] ?? [] as $c): ?>
                            <div class="reply-preview-item small text-muted">💬 <?= htmlspecialchars('@' . $c['username'] . ': ' . $c['content']) ?> <?= deleteButton($c, $currentUser) ?></div>
                        <?php endforeach; ?>
                        <?php if ((int) ($post['reply_count'] ?? 0) > 3): ?>
                            <a href="thread.php?id=<?= $postId ?>" class="small text-muted text-decoration-none">查看全部回覆</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
    return trim(ob_get_clean());
}
