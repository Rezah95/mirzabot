<?php
require_once dirname(__DIR__) . '/renewal_reminders_admin.php';
require_once dirname(__DIR__) . '/db/Schema.php';

function startCheck(bool $ok, string $why): void {
    if (!$ok) { throw new RuntimeException($why); }
}
function assertSqlIdentifier($name): void {
    startCheck((bool) preg_match('/^\w+$/D', $name), 'Invalid identifier');
}
$socket = getenv('WARNING_TEST_SOCKET');
if (!$socket) { echo "Start SQL skipped, set WARNING_TEST_SOCKET\n"; exit; }
startCheck(str_starts_with($socket, '/tmp/mirza-warning-test.') && is_file(dirname($socket) . '/mysql.pid'), 'Isolated MySQL required');
$pdo = new PDO("mysql:unix_socket=$socket;charset=utf8mb4", 'root', '', [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db = 'start_test_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $pdo->exec("USE $db");
    $schema = new Schema($pdo);
    require_once dirname(__DIR__) . '/start_reminders.php';
    foreach (['invoice','start_reminder_state','renewal_reminder_settings','renewal_reminder_state'] as $table) {
        $schema->apply($table, require dirname(__DIR__) . "/db/tables/$table.php");
    }
    $pdo->exec("CREATE TABLE user (id VARCHAR(20) PRIMARY KEY, User_Status VARCHAR(20), status_cron INT, lang VARCHAR(5), limit_usertest INT)");
    $pdo->exec('ALTER TABLE renewal_reminder_settings DROP COLUMN start_enabled');
    (new Schema($pdo))->apply('renewal_reminder_settings', require dirname(__DIR__) . '/db/tables/renewal_reminder_settings.php');
    $now = time();
    $due = $now + 259200;
    foreach (range(101,108) as $id) {
        $pdo->exec("INSERT INTO user VALUES ('$id','Active',1,'en',1)");
        startReminderSchedule($pdo, (string) $id, $now);
        startReminderSchedule($pdo, (string) $id, $now + 60);
    }
    $pdo->exec("UPDATE user SET status_cron=0 WHERE id='105'");
    $pdo->exec("UPDATE user SET User_Status='blocked' WHERE id='106'");
    $pdo->exec("UPDATE user SET limit_usertest=0, lang='fa' WHERE id='107'");
    $invoice = $pdo->prepare("INSERT INTO invoice(id_invoice,id_user,name_product,price_product,Status,notifctions) VALUES (?,?,?,?,?,'{}')");
    $invoice->execute(['a','102','test','0','active']);
    $invoice->execute(['b','103','paid','100','active']);
    $invoice->execute(['c','104','test','0','disabled']);
    $invoice->execute(['d','107','paid','100','unpaid']);
    $invoice->execute(['e','108','test','0','Unsuccessful']);
    $texts = static fn($lang) => (require dirname(__DIR__) . "/lang/$lang.php")['startReminders'];
    foreach (['fa','ru','zh','en'] as $lang) {
        startCheck(array_keys($texts($lang)) === ['message','test','buy','enable','disable'], $lang);
    }
    $messages = [];
    $send = static function ($id, $text, $keyboard) use (&$messages) {
        $messages[$id][] = [$text, array_column(json_decode($keyboard,true)['inline_keyboard'][0], 'callback_data')];
        return ['ok'=>true,'result'=>['message_id'=>123]];
    };
    $run = fn($time) => startReminderRun($pdo, true, true, $texts, $send, $time);
    $run($due-1);
    startCheck(!$messages, 'Too early');
    $run($due);
    $run($due+60);
    startCheck(count($messages) === 3 && isset($messages[108]), 'Exclude trials, purchases, muted and blocked users');
    startCheck($messages[101] === [[$texts('en')['message'], ['usertestbtn','buy']]], 'English invitation once');
    startCheck($messages[107] === [[$texts('fa')['message'], ['buy']]], 'Unpaid order, no test quota');
    $pdo->exec("INSERT INTO user VALUES ('109','Active',1,'fa',1)");
    startReminderSchedule($pdo, '109', $now);
    startReminderRun($pdo, true, true, $texts, fn()=>['ok'=>false,'error_code'=>429,'parameters'=>['retry_after'=>300]], $due);
    $run($due+299);
    startCheck(!isset($messages[109]), 'Respect retry delay');
    $invoice->execute(['f','109','paid','100','active']);
    $run($due+300);
    startCheck(!isset($messages[109]), 'Recheck after rate limit');
    function Editmessagetext($user,$message,$body,$keyboard) { $GLOBALS['menu'] = json_decode($keyboard,true); }
    function step($value,$user) {}
    $textbotlang = require dirname(__DIR__) . '/lang/fa.php';
    $from_id = 101;
    $message_id = 1;
    renewalReminderAdminHandle('renewal_start_0','',[]);
    startReminderSchedule($pdo, '110', $now);
    startCheck(!$pdo->query("SELECT 1 FROM start_reminder_state WHERE user_id='110'")->fetchColumn(), 'Disabled scheduling');
    startCheck($menu['inline_keyboard'][0][0]['callback_data'] === 'renewal_start_1', 'Admin toggle');
    echo "Start reminder timing, eligibility, languages, buttons, retry and admin passed\n";
} finally {
    $pdo->exec("DROP DATABASE $db");
}
