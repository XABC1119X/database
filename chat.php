<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = requireLogin();
$chatService = new ChatService();
try {
    $room = $chatService->room($user, $_GET);
} catch (DomainException $e) {
    header('Location: message.php');
    exit;
}
$other = $room['other'];
$canChat = $room['can'];
$otherUser = $room['group'] ? null : (new UserService())->getUser($other);
$chat = $chatService->messages($user, $room, 0);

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
        .dm-image{display:block;width:260px;max-width:100%;max-height:320px;object-fit:contain;border-radius:12px;margin:5px 0}
        .dm-bubble a{color:inherit}
        .dm-recall{background:none;border:0;color:inherit;text-decoration:underline;font-size:13px;padding:4px 0 4px 10px}
        .dm-recall:hover{color:#ffb4b4}
        .dm-recalled .dm-bubble{background:transparent;color:#606870;font-size:13px;border:1px dashed #ced4da}
        .dm-recalled .dm-notice{font-style:italic}
        .content{min-width:0}
        .dm-chat-box{height:min(55dvh,520px)}
    </style>
</head>
<body class="bg-light">
<div class="container py-4 d-flex">
    <?php include 'partials/sidebar.php'; ?>
    <div class="content flex-grow-1">
        <div class="d-flex align-items-center mb-3">
            <a href="message.php" class="btn btn-sm btn-outline-secondary me-2">← 返回</a>
            <?php if (!$room['group']): ?>
            <img src="<?= htmlspecialchars(S3Images::url($otherUser['avatar'] ?? 'img/avatar.png')) ?>" width="42" height="42" class="rounded-circle me-2" style="object-fit: cover;">
            <?php endif; ?>
            <div>
                <h5 class="fw-normal mb-0"><?= $room['group'] ? '群組 · ' : '' ?><?= htmlspecialchars($room['title']) ?> <?= reportBadge($otherUser) ?></h5>
                <?php if ($room['group']): ?>
                    <?php $members = $chatService->members($user, $room['group']); ?>
                    <details class="small"><summary>成員（<?= count($members) ?>）</summary>
                        <?= htmlspecialchars('@' . implode('、@', $members)) ?>
                    </details>
                <?php endif; ?>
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
                        還沒有訊息，來打個招呼吧。
                    <?php else: ?>
                        還沒有訊息。追蹤 @<?= htmlspecialchars($other) ?> 後才可以開始聊天。
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($chat as $c): ?>
                    <?php $isMine = ($c['from'] === $user); ?>
                    <div class="dm-row <?= $isMine ? 'dm-mine' : 'dm-theirs' ?><?= $c['recalled'] ? ' dm-recalled' : '' ?>" data-id="<?= (int)$c['id'] ?>">
                        <div class="dm-bubble">
                            <div class="dm-sender">@<?= htmlspecialchars($c['from']) ?></div>
                            <?php if ($c['recalled']): ?>
                                <div class="dm-notice">已收回訊息</div>
                            <?php else: ?>
                            <?php if ($c['image']): ?>
                                <a href="<?= htmlspecialchars($c['image']) ?>" target="_blank" rel="noreferrer"><img class="dm-image" alt="聊天圖片" src="<?= htmlspecialchars($c['image']) ?>"></a>
                            <?php endif; ?>
                            <div><?= renderMessageBody((string)$c['text']) ?></div>
                            <?php endif; ?>
                            <div class="dm-time"><?= htmlspecialchars($c['time']) ?>
                                <?php if ($isMine && !$c['recalled']): ?>
                                    <button class="dm-recall" type="button">收回</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="recallError" class="text-danger small mb-2" role="alert"></div>
        <form id="sendForm" method="post" enctype="multipart/form-data" action="api/send_message.php" autocomplete="off" style="max-width:650px;">
            <input type="hidden" name="csrf" value="<?= formToken() ?>">
            <input type="hidden" name="<?= $room['group'] ? 'g' : 'u' ?>" value="<?= htmlspecialchars((string)($room['group'] ?: $other)) ?>">
            <div class="input-group">
                <button class="btn btn-outline-secondary" type="button" id="pick" <?= $canChat ? '' : 'disabled' ?>>圖片</button>
                <input id="msgInput" name="msg" class="form-control" placeholder="<?= $canChat ? '輸入訊息...' : '先追蹤對方才能傳訊息' ?>" <?= $canChat ? '' : 'disabled' ?>>
                <button id="send" class="btn btn-dark" <?= $canChat ? '' : 'disabled' ?>>送出</button>
            </div>
            <input hidden type="file" name="image_file" id="photo" accept="image/jpeg,image/png,image/webp,image/gif">
            <div class="small text-muted mt-1">JPG、PNG、GIF、WebP，最大 5 MB</div>
            <div id="preview" hidden><img alt="待傳圖片" style="height:80px;max-width:70%;object-fit:contain"><button type="button" class="btn btn-sm">移除圖片</button></div>
            <div id="syncError" role="status" class="small text-muted"></div>
            <div role="alert" id="sendError"  class="text-danger small mt-2"></div>
        </form>
    </div>
</div>
<script>
const currentUser = <?= json_encode($user, JSON_UNESCAPED_UNICODE) ?>;
const target = <?= json_encode(http_build_query($room['group'] ? ['g' => $room['group']] : ['u' => $other])) ?>;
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

function markRecalled(row) {
    if (!row || row.classList.contains('dm-recalled')) return;
    const bubble = row.querySelector('.dm-bubble');
    const time = bubble.querySelector('.dm-time');
    time.querySelector('.dm-recall')?.remove();
    const notice = document.createElement('div');
    notice.className = 'dm-notice';
    notice.textContent = '已收回訊息';
    bubble.replaceChildren(bubble.querySelector('.dm-sender'), notice, time);
    row.classList.add('dm-recalled');
}

const recallError = document.getElementById('recallError');
chatBox.addEventListener('click', async event => {
    const button = event.target.closest('.dm-recall');
    if (!button || button.disabled || !confirm('確定收回這則訊息？所有人都會看到「已收回訊息」，無法復原。')) return;
    const row = button.closest('.dm-row');
    const body = new URLSearchParams(target);
    body.set('csrf', sendForm.elements.csrf.value);
    body.set('id', row.dataset.id);
    button.disabled = true;
    recallError.textContent = '';
    try {
        const response = await fetch('api/recall_message.php', {method:'POST', body});
        const result = await response.json();
        if (result.ok) markRecalled(row);
        else recallError.textContent = result.error || '收回失敗，請稍後再試。';
    } catch {
        recallError.textContent = '無法確認是否收回，請檢查連線後再試。';
    } finally {
        button.disabled = false;
    }
});

function appendMessage(message) {
    if (Number(message.id) <= lastId) return;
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
    if (message.image) {
        const link = document.createElement('a');
        link.href = message.image;
        link.target = '_blank';
        link.rel = 'noreferrer';
        const image = new Image();
        image.src = message.image;
        image.alt = '聊天圖片';
        image.className = 'dm-image';
        link.append(image);
        row.querySelector('.dm-sender').after(link);
    }
    if (message.recalled) {
        markRecalled(row);
    } else if (isMine) {
        const button = document.createElement('button');
        button.className = 'dm-recall';
        button.type = 'button';
        button.textContent = '收回';
        row.querySelector('.dm-time').append(button);
    }
    chatBox.appendChild(row);
    lastId = Math.max(lastId, Number(message.id || 0));
    chatBox.scrollTop = chatBox.scrollHeight;
}

let polling = false, pending = false;
const syncError = document.getElementById('syncError');
async function pollMessages() {
    if (polling) { pending = true; return; }
    polling = true;
    try {
        const response = await fetch('api/chat_messages.php?' + target + '&after_id=' + lastId, {cache:'no-store'});
        const data = await response.json();
        if (!data.ok) throw new Error();
        syncError.textContent = '';
        for (const id of data.recalled || []) {
            markRecalled(chatBox.querySelector('.dm-row[data-id="' + Number(id) + '"]'));
        }
        for (const message of data.messages) appendMessage(message);
    } catch {
        syncError.textContent = '暫時無法更新訊息，正在重試…';
    } finally {
        polling = false;
        if (pending) { pending = false; pollMessages(); }
    }
}
chatBox.scrollTop = chatBox.scrollHeight;
chatBox.addEventListener('load', () => { chatBox.scrollTop = chatBox.scrollHeight; }, true);
setInterval(pollMessages, 2000);

if (canChat) {
    const photo = document.getElementById('photo');
    const preview = document.getElementById('preview');
    const pick = document.getElementById('pick');
    let sending = false, request = '', previewUrl = '';
    pick.onclick = () => photo.click();
    function updatePhoto() {
        request = '';
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        const file = photo.files[0];
        preview.hidden = true;
        sendError.textContent = '';
        if (!file) return;
        if (file.size > 5242880) {
            photo.value = '';
            sendError.textContent = '圖片超過 5 MB。';
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.querySelector('img').src = previewUrl;
        preview.hidden = false;
    }
    photo.onchange = updatePhoto;
    preview.querySelector('button').onclick = () => { photo.value = ''; updatePhoto(); };
    msgInput.oninput = () => { request = ''; };
    sendForm.addEventListener('submit', async event => {
        event.preventDefault();
        if (sending || (!msgInput.value.trim() && !photo.files.length)) return;
        const body = new FormData(sendForm);
        // Keep the same ID for a retry after a lost response, even over HTTP.
        if (!request) request = Array.from(crypto.getRandomValues(new Uint8Array(16)),
            n => n.toString(16).padStart(2, '0')).join('');
        body.set('request_id', request);
        sending = true;
        sendError.textContent = '';
        const controls = sendForm.querySelectorAll('button,input');
        controls.forEach(el => el.disabled = true);
        try {
            const response = await fetch('api/send_message.php', {method:'POST', body});
            const data = await response.json();
            if (!data.ok) {
                sendError.textContent = data.error || '傳送失敗';
                return;
            }
            sendForm.reset();
            updatePhoto();
            pollMessages();
        } catch {
            sendError.textContent = '無法確認是否送達，可直接重試。';
        } finally {
            sending = false;
            controls.forEach(el => el.disabled = false);
            msgInput.focus();
        }
    });
}
</script>
</body>
</html>
