<?php
require_once '../includes/auth_check.php';

require_once '../config/db.php';
require_once '../includes/functions.php';

$current_user_id = (int) $_SESSION['user_id'];

$sql = "
    SELECT
        u.id          AS partner_id,
        u.username    AS partner_username,
        m_latest.message      AS last_message,
        m_latest.created_at   AS last_message_at
    FROM (
        -- Collect every distinct partner the current user has talked with
        SELECT
            CASE
                WHEN sender_id   = ? THEN receiver_id
                ELSE sender_id
            END AS partner_id,
            MAX(created_at) AS max_ts
        FROM messages
        WHERE sender_id = ? OR receiver_id = ?
        GROUP BY partner_id
    ) AS threads
    JOIN users u ON u.id = threads.partner_id
    -- Re-join messages to get the actual text of the most recent message
    JOIN messages m_latest ON (
        (
            (m_latest.sender_id = ? AND m_latest.receiver_id = threads.partner_id)
            OR
            (m_latest.sender_id = threads.partner_id AND m_latest.receiver_id = ?)
        )
        AND m_latest.created_at = threads.max_ts
    )
    ORDER BY threads.max_ts DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    $threads = [];
} else {
    mysqli_stmt_bind_param($stmt, 'iiiii',
        $current_user_id,
        $current_user_id,
        $current_user_id,
        $current_user_id,
        $current_user_id
    );
    mysqli_stmt_execute($stmt);
    $result  = mysqli_stmt_get_result($stmt);
    $threads = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $threads[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$page_title = 'Messages';

require_once '../includes/header.php';
?>

<div class="messages-container">

    <div class="messages-header">
        <h1>Messages</h1>
    </div>

    <?php if (empty($threads)): ?>
        <div class="empty-state">
            <p>You have no conversations yet.</p>
            <a href="/market/frontend/index.php" class="btn btn-primary">Browse Products</a>
        </div>
    <?php else: ?>
        <ul class="thread-list">
            <?php foreach ($threads as $thread): ?>
                <?php
                    $preview = htmlspecialchars($thread['last_message'], ENT_QUOTES, 'UTF-8');
                    if (mb_strlen($preview) > 80) {
                        $preview = mb_substr($preview, 0, 80) . '…';
                    }

                    $ts = strtotime($thread['last_message_at']);
                    $now = time();
                    if ($now - $ts < 86400) {
                        $time_label = date('g:i A', $ts);
                    } else {
                        $time_label = date('M j, Y', $ts);
                    }

                    $partner_id       = (int) $thread['partner_id'];
                    $partner_username = htmlspecialchars($thread['partner_username'], ENT_QUOTES, 'UTF-8');
                    $chat_url         = '/market/backend/messages/chat.php?user_id=' . $partner_id;
                ?>
                <li class="thread-item">
                    <a href="<?php echo $chat_url; ?>" class="thread-link">
                        <div class="thread-avatar" aria-hidden="true">
                            <?php echo mb_strtoupper(mb_substr($partner_username, 0, 1)); ?>
                        </div>
                        <div class="thread-body">
                            <div class="thread-top">
                                <span class="thread-username"><?php echo $partner_username; ?></span>
                                <span class="thread-time"><?php echo htmlspecialchars($time_label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <p class="thread-preview"><?php echo $preview; ?></p>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

</div>

<style>
.messages-container {
    max-width: 680px;
    margin: 0 auto;
    padding: 24px 16px;
}

.messages-header {
    margin-bottom: 20px;
}

.messages-header h1 {
    font-size: 1.6rem;
    color:
    margin: 0;
}

.empty-state {
    text-align: center;
    padding: 48px 16px;
    color:
}

.empty-state p {
    margin-bottom: 16px;
    font-size: 1rem;
}

.thread-list {
    list-style: none;
    margin: 0;
    padding: 0;
    border: 1px solid
    border-radius: 10px;
    overflow: hidden;
}

.thread-item {
    border-bottom: 1px solid
}

.thread-item:last-child {
    border-bottom: none;
}

.thread-link {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    text-decoration: none;
    color: inherit;
    transition: background 0.15s;
}

.thread-link:hover {
    background:
}

.thread-avatar {
    flex-shrink: 0;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background:
    color:
    font-size: 1.1rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

.thread-body {
    flex: 1;
    min-width: 0;
}

.thread-top {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 4px;
}

.thread-username {
    font-weight: 600;
    font-size: 0.95rem;
    color:
}

.thread-time {
    font-size: 0.78rem;
    color:
    white-space: nowrap;
    margin-left: 8px;
}

.thread-preview {
    margin: 0;
    font-size: 0.88rem;
    color:
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (max-width: 480px) {
    .thread-link {
        padding: 12px;
        gap: 10px;
    }

    .thread-avatar {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
