<?php
function deleteButton(array $item, ?string $viewer, int $thread = 0, ?string $profile = null): string
{
    if (!$viewer || $item['username'] !== $viewer) return '';
    $legacy = array_key_exists('content', $item);
    $label = $legacy || isset($item['parent_id']) ? '留言' : '貼文';
    ob_start();
    ?>
    <form method="post" action="delete.php" class="d-inline"
          onsubmit="return confirm('確定刪除這則<?= $label ?>？<?= $legacy ? '' : '底下所有回覆也會一起刪除。' ?>此操作無法復原。')">
        <input type="hidden" name="csrf" value="<?= formToken() ?>">
        <input type="hidden" name="kind" value="<?= $legacy ? 'comment' : 'post' ?>">
        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
        <input type="hidden" name="thread" value="<?= $thread ?>">
        <?php if ($profile !== null): ?><input type="hidden" name="profile" value="<?= htmlspecialchars($profile) ?>"><?php endif; ?>
        <button class="btn btn-sm btn-link text-danger text-decoration-none" type="submit">刪除<?= $label ?></button>
    </form>
    <?php
    return ob_get_clean();
}
