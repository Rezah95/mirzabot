<?php

function startReminderSchedule(PDO $pdo, string $id, int $now): void
{
    $pdo->prepare('INSERT IGNORE INTO start_reminder_state (user_id, due_at)
        SELECT ?, ? FROM renewal_reminder_settings WHERE id=1 AND start_enabled=1')
        ->execute([$id, $now + 3 * 86400]);
}

function startReminderRun(PDO $pdo, bool $test, bool $buy, callable $textsFor, callable $send, int $now): void
{
    $due = $pdo->prepare('SELECT user_id, due_at FROM start_reminder_state
        WHERE due_at <= ? ORDER BY due_at LIMIT 30');
    $due->execute([$now]);
    // Reserve before contacting Telegram. Only a confirmed rate limit permits a retry.
    $claim = $pdo->prepare('UPDATE start_reminder_state SET due_at=NULL WHERE user_id=? AND due_at=?');
    $eligible = $pdo->prepare("SELECT u.lang, u.limit_usertest FROM user u
        JOIN renewal_reminder_settings s ON s.id=1 AND s.start_enabled=1
        WHERE u.id=? AND u.User_Status='Active' AND u.status_cron='1'
        AND NOT EXISTS (SELECT 1 FROM invoice i WHERE i.id_user=u.id
            AND i.Status NOT IN ('unpaid','Unsuccessful'))");
    $record = $pdo->prepare('UPDATE start_reminder_state SET due_at=?, message_id=?, error_code=? WHERE user_id=?');
    foreach ($due->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id = $row['user_id'];
        $claim->execute([$id, $row['due_at']]);
        if (!$claim->rowCount()) { continue; }
        $eligible->execute([$id]);
        $user = $eligible->fetch(PDO::FETCH_ASSOC);
        if (!$user) { continue; }
        $t = $textsFor($user['lang'] ?? 'fa');
        $buttons = [];
        if ($test && $user['limit_usertest'] > 0) {
            $buttons[] = ['text' => $t['test'], 'callback_data' => 'usertestbtn'];
        }
        if ($buy) { $buttons[] = ['text' => $t['buy'], 'callback_data' => 'buy']; }
        if (!$buttons) { continue; }
        try {
            $result = $send($id, $t['message'], json_encode(['inline_keyboard' => [$buttons]]));
        } catch (Throwable $e) {
            error_log('Start reminder send failed: ' . get_class($e));
            $result = [];
        }
        $error = ($result['ok'] ?? false) ? null : (int) ($result['error_code'] ?? 0);
        $retry = $error === 429 ? $now + max(120, (int) ($result['parameters']['retry_after'] ?? 0)) : null;
        $record->execute([$retry, $result['result']['message_id'] ?? null, $error, $id]);
        if ($retry) { break; }
    }
}
