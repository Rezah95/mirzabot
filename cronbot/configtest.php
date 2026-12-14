<?php
chdir(__DIR__);
date_default_timezone_set('Asia/Tehran');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../panels.php';
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../trial_reminders.php';

$panel = new ManagePanel();
$lang = languagechange(dirname(__DIR__));
trialReminderRun($pdo, $lang['common']['labels']['testServiceName'],
    static function (array $invoice) use ($panel): ?array {
        $location = $invoice['Service_location'];
        $settings = select('marzban_panel', '*', 'name_panel', $location, 'select');
        if (!$settings || $settings['status'] === 'disabled') { return null; }
        $data = $panel->DataUser($location, $invoice['username']);
        if (!is_array($data)) { return null; }
        $data['extendable'] = $settings['status_extend'] !== 'off_extend'
            && !in_array($settings['type'], ['ibsng', 'mikrotik'], true);
        return $data;
    },
    static function (array $invoice, ?string $message, bool $invite) use ($lang): array {
        $keyboard = null;
        if ($invite) {
            $button = ['text' => $invoice['trial_texts']['buy'], 'callback_data' => 'offerextend_' . $invoice['id_invoice']];
            $keyboard = json_encode(['inline_keyboard' => [[$button]]]);
        } elseif ($message === null) {
            $message = str_replace('{username}', htmlspecialchars($invoice['username']), $lang['textbot']['testExpired']);
            $keyboard = json_encode(['inline_keyboard' => [[['text' => $lang['keyboard']['buyService'], 'callback_data' => 'buy']]]]);
        }
        return sendmessage($invoice['id_user'], $message, $keyboard, 'HTML', $invoice['bottype'] ?: null);
    },
    static function (array $invoice) use ($panel): bool {
        $result = $panel->RemoveUser($invoice['Service_location'], $invoice['username']);
        return ($result['status'] ?? '') === 'successful';
    },
    null,
    static function (array $invoice): array {
        $user = select('user', 'lang', 'id', $invoice['id_user'], 'select');
        return languagechange(dirname(__DIR__), $user['lang'] ?? 'fa')['trialReminders'];
    }
);

require_once __DIR__ . '/../start_reminders.php';
try {
    $settings = select('setting', '*', null, null, 'select');
    if (!$settings || $settings['Bot_Status'] === 'botstatusoff') { return; }
    startReminderRun($pdo,
        check_active_btn($settings['keyboardmain'], 'text_usertest')
            && select('marzban_panel', '*', 'TestAccount', 'ONTestAccount', 'count') > 0,
        check_active_btn($settings['keyboardmain'], 'text_sell'),
        static fn($lang) => languagechange(dirname(__DIR__), $lang)['startReminders'],
        static fn($id, $text, $keyboard) => sendmessage($id, htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $keyboard, 'HTML'),
        time()
    );
} catch (Throwable $e) {
    error_log('Start reminder cron failed: ' . get_class($e));
}
