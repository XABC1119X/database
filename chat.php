<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = requireLogin();
$other = $_GET['u'] ?? '';
$userService = new UserService();

if (!$other || $other === $user || !$userService->userExists($other)) {
    header('Location: message.php');
    exit();
}

$chatService = new ChatService();
$canChat = $chatService->canChat($user, $other);
$otherUser = $userService->getUser($other);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['msg'])) {
    $chatService->sendMessage($user, $other, $_POST['msg']);
    header('Location: chat.php?u=' . urlencode($other));
    exit();
}

$chat = $chatService->getConversation($user, $other);

function renderMessageBody(string $text): string
{
    $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $linked = preg_replace(
        '~(https?://[^\s<]+)~u',
        '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>',
        $escaped
    );

    return nl2br($linked);
}

$lastId = 0;
foreach ($chat as $message) {
    $lastId = max($lastId, (int)($message['id'] ?? 0));
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'partials/head.php'; ?>
    <style>
        .dm-chat-box{max-width:650px;height:470px;overflow-y:auto;}
        .dm-row{display:flex;width:100%;margin:10px 0;}
        .dm-row.dm-mine{justify-content:flex-end;}
        .dm-row.dm-theirs{justify-content:flex-start;}
        .dm-bubble{display:inline-block;max-width:72%;border-radius:18px;padding:10px 14px;line-height:1.45;word-break:break-word;white-space:normal;}
        .dm-mine .dm-bubble{background:#212529;color:#fff;border-bottom-right-radius:4px;}
        .dm-theirs .dm-bubble{background:#f1f3f5;color:#212529;border-bottom-left-radius:4px;}
        .dm-sender{font-size:12px;opacity:.75;margin-bottom:2px;}
        .dm-time{font-size:11px;opacity:.65;margin-top:4px;text-align:right;}
    </style>
</head>
<body class="bg-light">
<div class="container py-4 d-flex">
    <?php include 'partials/sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="d-flex align-items-center mb-3">
            <a href="message.php" class="btn btn-sm btn-outline-secondary me-2">← 返回</a>
            <img src="<?= htmlspecialchars(S3Images::url($otherUser['avatar'] ?? 'img/avatar.png')) ?>" width="42" height="42" class="rounded-circle me-2" style="object-fit: cover;">
            <div>
                <h5 class="fw-normal mb-0">與 @<?= htmlspecialchars($other) ?> 的聊天室</h5>
                <div class="text-muted small">你目前是 @<?= htmlspecialchars($user) ?>，每 2 秒自動更新</div>
            </div>
        </div>


        <?php if (!$canChat): ?>
            <div class="alert alert-warning" style="max-width: 650px;">
                你目前沒有追蹤 @<?= htmlspecialchars($other) ?>，所以只能看既有訊息，不能傳送訊息。若要傳送訊息，請先到對方個人頁追蹤。
                <a class="btn btn-sm btn-dark ms-2" href="profile.php?u=<?= urlencode($other) ?>">去追蹤</a>
            </div>
        <?php endif; ?>

        <div id="chatBox" class="dm-chat-box border rounded p-3 mb-3 bg-white">
            <?php if (empty($chat)): ?>
                <div id="emptyState" class="text-muted text-center my-4">
                    <?php if ($canChat): ?>
                        還沒有訊息，傳第一則訊息給 @<?= htmlspecialchars($other) ?>。
                    <?php else: ?>
                        還沒有訊息。追蹤 @<?= htmlspecialchars($other) ?> 後才可以開始聊天。
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($chat as $c): ?>
                    <?php $isMine = ($c['from'] === $user); ?>
                    <div class="dm-row <?= $isMine ? 'dm-mine' : 'dm-theirs' ?>" data-id="<?= (int)$c['id'] ?>">
                        <div class="dm-bubble">
                            <div class="dm-sender">@<?= htmlspecialchars($c['from']) ?></div>
                            <div><?= renderMessageBody((string)$c['text']) ?></div>
                            <div class="dm-time"><?= htmlspecialchars($c['time']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <form id="sendForm" method="post" autocomplete="off" style="max-width:650px;">
            <div class="input-group">
                <input id="msgInput" name="msg" class="form-control" placeholder="<?= $canChat ? '輸入訊息...' : '先追蹤對方才能傳訊息' ?>" <?= $canChat ? 'required' : 'disabled' ?>>
                <button class="btn btn-dark" <?= $canChat ? '' : 'disabled' ?>>送出</button>
            </div>
            <div id="sendError" class="text-danger small mt-2"></div>
        </form>
    </div>
</div>
<script>
const currentUser = <?= json_encode($user, JSON_UNESCAPED_UNICODE) ?>;
const otherUser = <?= json_encode($other, JSON_UNESCAPED_UNICODE) ?>;
let lastId = <?= (int)$lastId ?>;
const canChat = <?= $canChat ? 'true' : 'false' ?>;
const chatBox = document.getElementById('chatBox');
const sendForm = document.getElementById('sendForm');
const msgInput = document.getElementById('msgInput');
const sendError = document.getElementById('sendError');

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function linkifyText(value) {
    const escaped = escapeHtml(value).replaceAll('\n', '<br>');
    return escaped.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>');
}

function appendMessage(message) {
    const emptyState = document.getElementById('emptyState');
    if (emptyState) emptyState.remove();

    const isMine = message.from === currentUser;
    const row = document.createElement('div');
    row.className = 'dm-row ' + (isMine ? 'dm-mine' : 'dm-theirs');
    row.dataset.id = message.id;
    row.innerHTML = `
        <div class="dm-bubble">
            <div class="dm-sender">@${escapeHtml(message.from)}</div>
            <div>${linkifyText(message.text)}</div>
            <div class="dm-time">${escapeHtml(message.time)}</div>
        </div>
    `;
    chatBox.appendChild(row);
    lastId = Math.max(lastId, Number(message.id || 0));
    chatBox.scrollTop = chatBox.scrollHeight;
}

async function pollMessages() {
    try {
        const response = await fetch(`api/chat_messages.php?u=${encodeURIComponent(otherUser)}&after_id=${lastId}`, {
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        });
        const data = await response.json();
        if (!data.ok) return;
        for (const message of data.messages) {
            appendMessage(message);
        }
    } catch (error) {
    }
}

if (chatBox) {
    chatBox.scrollTop = chatBox.scrollHeight;
    setInterval(pollMessages, 2000);
}

if (sendForm && canChat) {
    sendForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        sendError.textContent = '';
        const text = msgInput.value.trim();
        if (!text) return;

        const body = new FormData();
        body.append('u', otherUser);
        body.append('msg', text);

        try {
            const response = await fetch('api/send_message.php', {
                method: 'POST',
                body,
                headers: { 'Accept': 'application/json' },
            });
            const data = await response.json();
            if (!data.ok) {
                sendError.textContent = data.error || '送出失敗';
                return;
            }
            msgInput.value = '';
            await pollMessages();
        } catch (error) {
            sendError.textContent = '送出失敗，請確認Apache / MySQL是否正在執行。';
        }
    });
}
</script>
</body>
</html>
