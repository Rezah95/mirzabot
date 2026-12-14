<?php

require_once __DIR__ . '/renewal_reminders.php';

function trialReminderText(string $template, array $values): string
{
    $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $escaped = array_map($escape, $values);
    foreach (['{username}', '{code}'] as $key) {
        if (isset($escaped[$key])) { $escaped[$key] = '<code>' . $escaped[$key] . '</code>'; }
    }
    return strtr($escape($template), $escaped);
}

function trialIssueCoupon(PDO $pdo, array $settings, array $invoice, int $now): array
{
    $until = $now + $settings['trial_days'] * 86400;
    $user = $invoice['id_user'];
    $texts = $invoice['trial_texts'];
    $code = 'tr' . bin2hex(random_bytes(12));
    $pdo->beginTransaction();
    try {
        if ((int) $settings['trial_mode'] === 1) {
            $coupon = renewalReminderCouponData([
                'discount_mode' => 'percent', 'discount_value' => $settings['trial_percent'],
                'discount_valid_days' => $settings['trial_days'],
            ], $invoice, $now);
            $coupon['codeDiscount'] = $code;
            $created = discountCreate($pdo, $coupon);
            $label = trialReminderText($texts['discount'], [
                '{percent}' => $settings['trial_percent'], '{username}' => $invoice['username'],
            ]);
        } else {
            $created = discountCreateGift($pdo, $code, (int) $settings['trial_credit'], 1);
            if ($created) {
                $pdo->prepare('UPDATE Discount SET target_user_id = ?, expires_at = ? WHERE code = ?')
                    ->execute([$user, $until, $code]);
            }
            $label = trialReminderText($texts['wallet'], ['{amount}' => number_format($settings['trial_credit'])]);
        }
        if (!$created) { throw new RuntimeException('Trial code collision'); }
        $template = $texts['coupon'];
        if (!str_contains($template, '{code}')) { $template .= "\n{code}"; }
        $message = $label . "\n\n" . trialReminderText($template, [
            '{code}' => $code, '{valid_until}' => date('Y/m/d H:i', $until),
        ]);
        $pdo->prepare('UPDATE trial_reminder_state SET coupon_code=?, coupon_until=?, coupon_text=?, coupon_pending=1 WHERE invoice_id=?')
            ->execute([$code, $until, $message, $invoice['id_invoice']]);
        $pdo->commit();
        return [$message, $until];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function trialNotify(PDO $pdo, array $s, array $invoice, string $reason, callable $send, int $now): void
{
    $id = $invoice['id_invoice'];
    $ended = (int) ($invoice['ended_at'] ?? $now);
    if (!isset($invoice['ended_at'])) {
        $pdo->prepare('INSERT INTO trial_reminder_state (invoice_id,user_id,ended_at,next_at) VALUES (?,?,?,?)')
            ->execute([$id, $invoice['id_user'], $now, $now]);
    }
    $number = min(4, 1 + intdiv($now - $ended, 86400));
    $until = (int) $invoice['coupon_until'];
    $cleanup = max($ended + 4 * 86400, $until);
    $next = $number === 4 ? $cleanup : $ended + $number * 86400;
    $pending = $invoice['coupon_pending'] && $s['trial_mode'] && $until > $now;
    // Reserve each Telegram call before sending. Only a definite rate limit is safe to retry.
    $reserve = $pdo->prepare('UPDATE trial_reminder_state SET next_at=?, coupon_pending=0 WHERE invoice_id=?');
    $retry = $pdo->prepare('UPDATE trial_reminder_state SET next_at=?, coupon_pending=?, error_code=429 WHERE invoice_id=?');
    if (!$pending && (int) $invoice['message_number'] >= $number) {
        $reserve->execute([$next, $id]);
        return;
    }
    if (!$pending) {
        $template = $invoice['trial_texts'][$number === 1 ? $reason : 'reminder'];
        $message = trialReminderText($template, ['{username}' => $invoice['username'], '{number}' => $number]);
        $reserve->execute([$next, $id]);
        $result = $send($invoice, $message, true);
        if (($result['error_code'] ?? 0) == 429) {
            $retry->execute([$now + max(1, (int) ($result['parameters']['retry_after'] ?? 60)), 0, $id]);
            return;
        }
        $pdo->prepare('UPDATE trial_reminder_state SET message_number=?, message_id=?, error_code=?, next_at=? WHERE invoice_id=?')
            ->execute([$number, $result['result']['message_id'] ?? null, $result['error_code'] ?? null,
                ($result['error_code'] ?? 0) == 403 ? $cleanup : $next, $id]);
        if (empty($result['ok']) || !$s['trial_mode'] || $number !== (int) $s['trial_send']
            || $invoice['coupon_code'] || !empty($invoice['bottype'])) { return; }
        [$couponText, $until] = trialIssueCoupon($pdo, $s, $invoice, $now);
    } else {
        $couponText = $invoice['coupon_text'];
    }
    $reserve->execute([$number === 4 ? max($next, $until) : $next, $id]);
    $result = $send($invoice, $couponText, false);
    if (($result['error_code'] ?? 0) == 429) {
        $retry->execute([$now + max(1, (int) ($result['parameters']['retry_after'] ?? 60)), 1, $id]);
        return;
    }
    $pdo->prepare('UPDATE trial_reminder_state SET coupon_message_id=?, error_code=? WHERE invoice_id=?')
        ->execute([$result['result']['message_id'] ?? null, $result['error_code'] ?? null, $id]);
}

function trialReminderRun(PDO $pdo, string $testName, callable $read, callable $send, callable $remove, ?int $now = null, ?callable $textsFor = null): void
{
    $now ??= time();
    $settings = renewalReminderSettings($pdo);
    $claim = $pdo->prepare("UPDATE invoice SET time_cron=? WHERE id_invoice=? AND name_product=? AND Status='active'
        AND id_user=? AND username=? AND Service_location=? AND NOT EXISTS
        (SELECT 1 FROM trial_reminder_state WHERE invoice_id=? AND next_at>?)");
    $query = $pdo->prepare("SELECT i.*, s.ended_at, s.user_id AS original_owner, s.message_number, s.coupon_until, s.coupon_code, s.coupon_pending,
            s.coupon_text, u.status_cron, u.User_Status
        FROM invoice i JOIN user u ON u.id=i.id_user
        LEFT JOIN trial_reminder_state s ON s.invoice_id=i.id_invoice
        WHERE i.Status='active' AND i.name_product=? AND (s.next_at IS NULL OR s.next_at<=?)
        ORDER BY COALESCE(CAST(i.time_cron AS UNSIGNED), 0) LIMIT 30");
    $query->execute([$testName, $now]);
    $purchase = $pdo->prepare("SELECT 1 FROM invoice WHERE id_user=? AND name_product<>? AND time_sell+0 >= ?
        AND price_product+0 > 0 AND Status IN ('active','end_of_time','end_of_volume','sendedwarn','send_on_hold') LIMIT 1");
    $payment = $pdo->prepare("SELECT 1 FROM service_other o JOIN Payment_report p ON p.id_order=o.id_payment
        WHERE o.id_user=? AND o.username=? AND o.type='extend_user' AND o.status='unpaid'
        AND p.payment_Status IN ('Unpaid','waiting','paid') LIMIT 1");
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $invoice) {
        $id = $invoice['id_invoice'];
        $key = 'trial_' . sha1($id);
        $lock->execute([$key]);
        if (!$lock->fetchColumn()) { continue; }
        try {
            $claim->execute([$now, $id, $testName, $invoice['id_user'], $invoice['username'], $invoice['Service_location'], $id, $now]);
            if (!$claim->rowCount()) { continue; }
            $panel = $read($invoice);
            $reason = $panel['status'] ?? '';
            if ($reason === 'active' && renewalReminderObservedExpiry($invoice, $panel, $now) !== null) {
                $reason = renewalReminderObservedExpiry([], ['status'=>'active', 'expire'=>$panel['expire'] ?? null], $now)
                    ? 'expired' : 'limited';
            }
            if (!in_array($reason, ['expired', 'limited'], true)) { continue; }
            $purchase->execute([$invoice['id_user'], $testName, (int) $invoice['time_sell']]);
            $bought = (bool) $purchase->fetchColumn();
            $enabled = !$bought && $settings['trial_enabled'] && $invoice['status_cron'] && $invoice['User_Status'] === 'Active'
                && ($panel['extendable'] ?? true);
            $deadline = ($invoice['ended_at'] ?? $now) + 4 * 86400;
            if ($enabled && $now < $deadline && ($invoice['original_owner'] ?? $invoice['id_user']) === $invoice['id_user']) {
                $invoice['trial_texts'] = $textsFor ? $textsFor($invoice) : (require __DIR__ . '/lang/fa.php')['trialReminders'];
                trialNotify($pdo, $settings, $invoice, $reason, $send, $now);
                continue;
            }
            $cleanup = max($deadline, $invoice['coupon_until']);
            if ($invoice['ended_at'] !== null && $now < $cleanup) {
                $pdo->prepare('UPDATE trial_reminder_state SET next_at=? WHERE invoice_id=?')->execute([$cleanup, $id]);
                continue;
            }
            // A stale counter alone must never authorize removal of an active client.
            if ($panel['status'] === 'active') { continue; }
            $userLock = 'mirza_user_' . $invoice['id_user'];
            $lock->execute([$userLock]);
            if (!$lock->fetchColumn()) { continue; }
            try {
                $payment->execute([$invoice['id_user'], $invoice['username']]);
                if ($payment->fetchColumn()) { continue; }
                $current = $pdo->prepare("SELECT 1 FROM invoice WHERE id_invoice=? AND id_user=? AND name_product=? AND Status='active'");
                $current->execute([$id, $invoice['id_user'], $testName]);
                if (!$current->fetchColumn() || !$remove($invoice)) { continue; }
                $pdo->prepare("UPDATE invoice SET Status='disabled' WHERE id_invoice=? AND name_product=?")->execute([$id, $testName]);
            } finally {
                $release->execute([$userLock]);
            }
            if (!$bought && $invoice['ended_at'] === null && $invoice['status_cron'] && $invoice['User_Status'] === 'Active') {
                $send($invoice, null, false);
            }
        } catch (Throwable $e) {
            error_log('Trial reminder ' . $id . ': ' . $e->getMessage());
        } finally {
            $release->execute([$key]);
        }
    }
}
