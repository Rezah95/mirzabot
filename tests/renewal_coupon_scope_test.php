<?php
require_once dirname(__DIR__) . '/renewal_warnings.php';
require_once dirname(__DIR__) . '/db/Schema.php';

function checkScope(bool $ok, string $why): void {
    if (!$ok) { throw new RuntimeException($why); }
}
function assertSqlIdentifier($name): void {
    checkScope((bool) preg_match('/^\w+$/D', $name), 'Invalid identifier');
}
$socket = getenv('WARNING_TEST_SOCKET');
if (!$socket) { echo "Coupon SQL skipped, set WARNING_TEST_SOCKET\n"; exit; }
checkScope(str_starts_with($socket, '/tmp/mirza-warning-test.') && is_file(dirname($socket) . '/mysql.pid'), 'Isolated MySQL required');
$pdo = new PDO("mysql:unix_socket=$socket;charset=utf8mb4", 'root', '', [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db = 'coupon_scope_' . bin2hex(random_bytes(6));
$pdo->exec("CREATE DATABASE $db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $pdo->exec("USE $db");
    $schema = new Schema($pdo);
    $tables = ['renewal_warning_state','renewal_reminder_state','DiscountSell','Giftcodeconsumed','Discount','service_other'];
    foreach ($tables as $table) {
        $schema->apply($table, require dirname(__DIR__) . "/db/tables/$table.php");
    }
    $indexes = array_filter(require dirname(__DIR__) . '/db/indexes.php', fn($i) => in_array($i[0], $tables));
    $schema->applyIndexes($indexes);
    $schema->applyIndexes($indexes);
    $invoice = ['id_invoice'=>'A', 'id_user'=>'101', 'username'=>'sample', 'name_product'=>'plan', 'Status'=>'active'];
    $now = time();
    $settings = ['warning_enabled'=>1,'warning_days'=>3,'warning_gb'=>5,'warning_percent'=>10,'warning_valid_days'=>2];
    $fresh = ['status'=>'active','expire'=>$now+3600,'data_limit'=>1073741824,'used_traffic'=>100];
    renewalWarningNotify($pdo, $settings, $invoice, ['id'=>'101','User_Status'=>'Active'], $fresh,
        fn() => ['ok'=>true], require dirname(__DIR__).'/lang/fa.php', $now);
    $pdo->exec("INSERT INTO renewal_reminder_state (id,invoice_id,user_id,expired_at) VALUES ('r','A','101',1)");
    renewalReminderCoupon($pdo, ['discount_send'=>1,'discount_valid_days'=>2,'discount_mode'=>'fixed','discount_value'=>20],
        $invoice, ['id'=>'r','coupon_code'=>null], 1, $now);
    $codes = $pdo->query('SELECT codeDiscount FROM DiscountSell')->fetchAll(PDO::FETCH_COLUMN);
    checkScope(count($codes) === 3, 'Expected time, volume and post-expiry coupons');
    foreach ($codes as $code) {
        $preview = fn($id) => discountPreview($pdo,$code,'101','f','panel','plan','extend','test',$id);
        checkScope((int)$preview('A')['time'] === $now+172800 && !$preview('B') && !$preview(null), 'Invoice or TTL mismatch');
        $redeem = bin2hex(random_bytes(16));
        $claim = fn($id, $direct) => discountConsume($pdo,$redeem,$code,'101','f','panel','plan','extend','test',$id,
            $direct ? null : static fn() => true, $direct);
        checkScope(!$claim('B',false) && !$claim('B',true), 'Wrong invoice accepted');
        checkScope($claim('A',false) && !$claim('B',true), 'Wrong direct replay');
        discountRelease($pdo,$redeem);
        checkScope($preview('A') && $claim('A',true), 'Failed renewal did not release coupon');
        discountRemoveRenewal($pdo,$redeem);
        checkScope(!discountCodeRow($pdo,$code) && !$claim('A',true), 'Successful coupon persisted');
    }
    checkScope((int)$pdo->query('SELECT COUNT(*) FROM Giftcodeconsumed')->fetchColumn() === 3, 'History lost');
    $expired = renewalReminderCouponData(['discount_mode'=>'percent','discount_value'=>10,'discount_valid_days'=>1],$invoice,$now-86401);
    discountCreate($pdo,$expired);
    $manual = $expired;
    unset($manual['target_user_id']);
    $manual['codeDiscount'] = 'rn'.bin2hex(random_bytes(12));
    discountCreate($pdo,$manual);
    discountRemoveRenewal($pdo);
    checkScope(!discountCodeRow($pdo,$expired['codeDiscount']) && discountCodeRow($pdo,$manual['codeDiscount']), 'Expiry cleanup scope');
    $retry = renewalReminderCoupon($pdo, ['discount_send'=>1,'discount_valid_days'=>2,'discount_mode'=>'fixed','discount_value'=>20],
        $invoice, ['id'=>'r','coupon_code'=>$expired['codeDiscount'],'delivery_error_code'=>429], 1, $now);
    checkScope($retry && $retry['codeDiscount'] !== $expired['codeDiscount'] && $retry['time'] > $now, 'Expired retry');
    echo "Coupon scope OK: three sources, wrong invoice, replay, release, expiry, manual retention, history\n";
} finally { $pdo->exec("DROP DATABASE $db"); }
