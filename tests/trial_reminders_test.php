<?php
require_once dirname(__DIR__) . '/trial_reminders.php';
require_once dirname(__DIR__) . '/db/Schema.php';

function trialCheck(bool $ok, string $why): void {
    if (!$ok) { throw new RuntimeException($why); }
}
function assertSqlIdentifier($name): void {
    trialCheck((bool) preg_match('/^\w+$/D', $name), 'Invalid identifier');
}
$socket = getenv('WARNING_TEST_SOCKET');
if (!$socket) { echo "Trial SQL skipped, set WARNING_TEST_SOCKET\n"; exit; }
trialCheck(str_starts_with($socket, '/tmp/mirza-warning-test.') && is_file(dirname($socket) . '/mysql.pid'), 'Isolated MySQL required');
$pdo = new PDO("mysql:unix_socket=$socket;charset=utf8mb4", 'root', '', [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db = 'trial_test_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $pdo->exec("USE $db");
    $schema = new Schema($pdo);
    foreach (['invoice','trial_reminder_state','renewal_reminder_settings','DiscountSell','Giftcodeconsumed','Discount','service_other'] as $table) {
        $schema->apply($table, require dirname(__DIR__) . "/db/tables/$table.php");
    }
    $pdo->exec("CREATE TABLE user (id VARCHAR(20) PRIMARY KEY, User_Status VARCHAR(20), status_cron INT, Balance INT)");
    $pdo->exec("INSERT INTO user VALUES ('101','Active',1,0),('102','Active',1,0)");
    $pdo->exec("CREATE TABLE Payment_report (id_order VARCHAR(20), payment_Status VARCHAR(20))");
    $now = time();
    $add = $pdo->prepare("INSERT INTO invoice(id_invoice,id_user,username,Service_location,name_product,Status,time_sell,notifctions)
        VALUES (?,'101',?,'p','test','active',?,'{}')");
    $add->execute(['A','a',$now]);
    $messages = $removed = [];
    $reason = 'limited';
    $limited = true;
    $run = static function ($time) use ($pdo, &$reason, &$messages, &$removed, &$limited) {
        trialReminderRun($pdo, 'test', fn() => is_array($reason) ? $reason : ['status'=>$reason],
            static function ($invoice, $message, $invite) use (&$messages, &$limited) {
                if (!$invite && $limited) {
                    $limited = false;
                    return ['ok'=>false,'error_code'=>429];
                }
                $messages[] = [$invoice['id_invoice'], $message, $invite];
                return ['ok'=>true,'result'=>['message_id'=>count($messages)]];
            },
            static function ($invoice) use (&$removed) {
                $removed[] = $invoice['id_invoice'];
                return true;
            }, $time);
    };
    renewalReminderSave($pdo, ['trial_mode'=>1, 'trial_send'=>2]);
    $run($now);
    $run($now+120);
    trialCheck(count($messages) === 1 && str_contains($messages[0][1], 'حجم'), 'Immediate volume invitation');
    $run($now+86400);
    $run($now+86520);
    trialCheck(count($messages) === 3 && $messages[1][2] && !$messages[2][2], 'Separate code retry');
    $code = $pdo->query("SELECT coupon_code FROM trial_reminder_state WHERE invoice_id='A'")->fetchColumn();
    trialCheck(str_contains($messages[2][1], $code) && !str_contains($messages[1][1], $code), 'Code isolation');
    $preview = fn($id,$user) => discountPreview($pdo,$code,$user,'f','p','prod','extend','test',$id);
    trialCheck($preview('A','101') && !$preview('A','102') && !$preview('B','101'), 'Trial scope');
    $redeem = bin2hex(random_bytes(16));
    $claim = fn($id) => discountConsume($pdo,$redeem,$code,'101','f','p','prod','extend','test',$id,null,true);
    trialCheck($claim('A') && !$claim('B') && !$preview('A','101'), 'Replay scoped to trial');
    discountRelease($pdo, $redeem);
    trialCheck($preview('A','101') !== null, 'Refund unlocks code');
    $run($now+172800);
    $run($now+259200);
    $run($now+259320);
    trialCheck(count($messages) === 5 && !$removed, 'Three follow-ups only');
    $run($now+345600);
    trialCheck($removed === ['A'], 'Cleanup');
    renewalReminderSave($pdo, ['trial_mode'=>2,'trial_send'=>1,'trial_credit'=>25000]);
    $reason = 'expired';
    $add->execute(['B','b',$now]);
    $run($now);
    trialCheck(str_contains($messages[5][1], 'زمان') && !$messages[6][2], 'Time invitation and wallet code');
    $gift = $pdo->query("SELECT code FROM Discount")->fetchColumn();
    trialCheck(discountRedeemGift($pdo,$gift,'102') === null, 'Wrong wallet');
    $pdo->exec('UPDATE Discount SET expires_at=1');
    trialCheck(discountRedeemGift($pdo,$gift,'101') === null, 'Expired gift');
    $pdo->exec('UPDATE Discount SET expires_at=UNIX_TIMESTAMP()+3600');
    trialCheck(discountRedeemGift($pdo,$gift,'101') === 25000 && discountRedeemGift($pdo,$gift,'101') === null, 'One credit');
    trialCheck((int)$pdo->query("SELECT Balance FROM user WHERE id='101'")->fetchColumn() === 25000, 'Wallet balance');
    $pdo->exec("UPDATE invoice SET name_product='paid',price_product=100 WHERE id_invoice='B'");
    $run($now+86400);
    trialCheck(count($messages) === 7 && $removed === ['A'], 'Converted account protected');
    $add->execute(['C','c',$now+1]);
    $reason = 'Unsuccessful';
    $run($now+2);
    trialCheck(count($messages) === 7 && $removed === ['A'], 'Panel failure protected');
    $reason = ['status'=>'active','data_limit'=>500,'used_traffic'=>500,'expire'=>0];
    renewalReminderSave($pdo, ['trial_mode'=>0]);
    $run($now+120);
    trialCheck(count($messages) === 8 && $messages[7][2], 'No code when disabled');
    $reason = 'limited';
    $pdo->exec("UPDATE invoice SET time_sell=$now+180 WHERE id_invoice='B'");
    $run($now+86520);
    trialCheck(count($messages) === 8, 'New purchase stops reminders');
    $pdo->exec("INSERT INTO service_other (id_user,username,type,status,id_payment,value,time,price,output)
        VALUES ('101','c','extend_user','unpaid','pay','{}','0','100','')");
    $pdo->exec("INSERT INTO Payment_report VALUES ('pay','waiting')");
    $run($now+5*86400);
    trialCheck($removed === ['A'], 'Pending payment prevents cleanup');
    require_once dirname(__DIR__) . '/renewal_reminders_admin.php';
    function Editmessagetext($user,$message,$body,$keyboard) { $GLOBALS['menu'] = json_decode($keyboard,true); }
    function sendmessage($user,$body,$keyboard,$mode) { $GLOBALS['menu'] = json_decode($keyboard,true); }
    function step($value,$user) { $GLOBALS['step'] = $value; }
    $textbotlang = require dirname(__DIR__) . '/lang/fa.php';
    $from_id = 101;
    $message_id = 1;
    renewalReminderAdminHandle('renewal_trial_mode_1','',[]);
    renewalReminderAdminHandle('renewal_edit_trial_send','',[]);
    renewalReminderAdminHandle('', '4', ['step'=>$step]);
    $saved = renewalReminderSettings($pdo);
    trialCheck((int)$saved['trial_send'] === 4 && (int)$saved['trial_mode'] === 1 && isset($menu['inline_keyboard']), 'Admin routing');
    echo "Trial reminder schedule, cleanup, retry, coupon scope and wallet checks passed\n";
} finally {
    $pdo->exec("DROP DATABASE $db");
}
