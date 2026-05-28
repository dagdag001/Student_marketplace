<?php

require_once '../includes/auth_check.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

$current_user_id = (int) $_SESSION['user_id'];

$partner_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

if ($partner_id <= 0) {
    header('Location: /market/backend/messages/index.php');
    exit;
}

if ($partner_id === $current_user_id) {
    header('Location: /market/backend/messages/index.php');
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id, username FROM users WHERE id = ? LIMIT 1');
if (!$stmt) {
    die('Database error.');
}
mysqli_stmt_bind_param($stmt, 'i', $partner_id);
mysqli_stmt_execute($stmt);
$partner_result = mysqli_stmt_get_result($stmt);
$partner = mysqli_fetch_assoc($partner_result);
mysqli_stmt_close($stmt);

if (!$partner) {
    header('Location: /market/backend/messages/index.php');
    exit;
}

$partner_username = htmlspecialchars($partner['username'], ENT_QUOTES, 'UTF-8');

$mark_read_sql = "UPDATE messages SET is_read = TRUE WHERE sender_id = ? AND receiver_id = ? AND is_read = FALSE";
$mark_read_stmt = mysqli_prepare($conn, $mark_read_sql);
if ($mark_read_stmt) {
    mysqli_stmt_bind_param($mark_read_stmt, 'ii', $partner_id, $current_user_id);
    mysqli_stmt_execute($mark_read_stmt);
    mysqli_stmt_close($mark_read_stmt);
}

$sql = "
    SELECT
        m.id,
        m.sender_id,
        m.message,
        m.created_at,
        u.username AS sender_username
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE
        (m.sender_id = ? AND m.receiver_id = ?)
        OR
        (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
";

$stmt = mysqli_prepare($conn, $sql);
$messages = [];

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'iiii',
        $current_user_id, $partner_id,
        $partner_id,      $current_user_id
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $messages[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$page_title = 'Chat with ' . $partner_username;
require_once '../includes/header.php';
?>

<div class="chat-wrapper">

    <div class="chat-header">
        <a href="/market/backend/messages/index.php" class="back-link" aria-label="Back to messages">&
        <div class="chat-avatar" aria-hidden="true">
            <?php echo mb_strtoupper(mb_substr($partner_username, 0, 1)); ?>
        </div>
        <span class="chat-partner-name"><?php echo $partner_username; ?></span>
        <a href="/market/backend/reviews/view.php?user_id=<?php echo $partner_id; ?>"
           class="btn btn-sm btn-outline view-profile-btn">View Profile</a>
    </div>

    <div class="chat-messages" id="chatMessages">
        <?php if (empty($messages)): ?>
            <p class="no-messages">No messages yet. Say hello!</p>
        <?php else: ?>
            <?php
            $prev_date = null;
            foreach ($messages as $msg):
                $is_sent  = ((int) $msg['sender_id'] === $current_user_id);
                $ts       = strtotime($msg['created_at']);
                $msg_date = date('Y-m-d', $ts);
                $time_str = date('g:i A', $ts);

                if ($msg_date !== $prev_date):
                    $prev_date = $msg_date;
                    $date_label = (date('Y-m-d') === $msg_date)
                        ? 'Today'
                        : date('M j, Y', $ts);
            ?>
                <div class="date-separator">
                    <span><?php echo htmlspecialchars($date_label, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

                <div class="message-bubble <?php echo $is_sent ? 'sent' : 'received'; ?>">
                    <div class="bubble-text">
                        <?php echo nl2br(htmlspecialchars($msg['message'], ENT_QUOTES, 'UTF-8')); ?>
                    </div>
                    <span class="bubble-time"><?php echo htmlspecialchars($time_str, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form class="chat-form" method="POST" action="/market/backend/messages/send_message.php" id="chatForm">
        <input type="hidden" name="receiver_id" value="<?php echo $partner_id; ?>">
        <textarea
            name="message"
            id="messageInput"
            class="chat-input"
            placeholder="Type a message…"
            rows="1"
            maxlength="2000"
            required
            aria-label="Message input"
        ></textarea>
        <button type="submit" class="btn btn-primary send-btn" aria-label="Send message">
            Send
        </button>
    </form>

    <div class="chat-actions">
        <a href="/market/backend/messages/chat.php?user_id=<?php echo $partner_id; ?>"
           class="btn btn-sm btn-outline">&
    </div>

</div>

<style>
.chat-wrapper {
    max-width: 720px;
    margin: 0 auto;
    padding: 0 16px 32px;
    display: flex;
    flex-direction: column;
    gap: 0;
}

.chat-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 0 12px;
    border-bottom: 1px solid
    margin-bottom: 16px;
}

.back-link {
    font-size: 1.4rem;
    color:
    text-decoration: none;
    line-height: 1;
    padding: 4px 8px;
    border-radius: 6px;
    transition: background 0.15s;
}

.back-link:hover {
    background:
}

.chat-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background:
    color:
    font-size: 1rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.chat-partner-name {
    font-size: 1.05rem;
    font-weight: 600;
    color:
    flex: 1;
}

.view-profile-btn {
    font-size: 0.8rem;
    padding: 5px 10px;
    white-space: nowrap;
}

.chat-messages {
    min-height: 300px;
    max-height: 520px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 8px 0;
    scroll-behavior: smooth;
}

.no-messages {
    text-align: center;
    color:
    font-size: 0.9rem;
    margin: auto;
    padding: 40px 0;
}

.date-separator {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 12px 0 6px;
    color:
    font-size: 0.78rem;
}

.date-separator::before,
.date-separator::after {
    content: '';
    flex: 1;
    height: 1px;
    background:
}

.message-bubble {
    display: flex;
    flex-direction: column;
    max-width: 72%;
}

.message-bubble.sent {
    align-self: flex-end;
    align-items: flex-end;
}

.message-bubble.received {
    align-self: flex-start;
    align-items: flex-start;
}

.bubble-text {
    padding: 10px 14px;
    border-radius: 18px;
    font-size: 0.92rem;
    line-height: 1.45;
    word-break: break-word;
}

.sent .bubble-text {
    background:
    color:
    border-bottom-right-radius: 4px;
}

.received .bubble-text {
    background:
    color:
    border-bottom-left-radius: 4px;
}

.bubble-time {
    font-size: 0.72rem;
    color:
    margin-top: 3px;
    padding: 0 4px;
}

.chat-form {
    display: flex;
    gap: 10px;
    align-items: flex-end;
    margin-top: 16px;
    padding-top: 12px;
    border-top: 1px solid
}

.chat-input {
    flex: 1;
    padding: 10px 14px;
    border: 1px solid
    border-radius: 22px;
    font-size: 0.92rem;
    resize: none;
    line-height: 1.4;
    font-family: inherit;
    transition: border-color 0.2s;
    overflow-y: hidden;
}

.chat-input:focus {
    outline: none;
    border-color:
}

.send-btn {
    padding: 10px 20px;
    border-radius: 22px;
    white-space: nowrap;
    min-width: 72px;
    min-height: 44px;
}

.chat-actions {
    display: flex;
    justify-content: center;
    margin-top: 10px;
}

@media (max-width: 480px) {
    .message-bubble {
        max-width: 88%;
    }

    .chat-messages {
        max-height: 400px;
    }
}
</style>

<script>
(function () {
    var chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    var textarea = document.getElementById('messageInput');
    if (textarea) {
        textarea.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 160) + 'px';
        });

        textarea.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('chatForm').submit();
            }
        });
    }
})();
</script>

<?php require_once '../includes/footer.php'; ?>
