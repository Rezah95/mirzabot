<?php
// Run the actual Telegram callback branch with a fake panel and capture chat mutations.
$source = file_get_contents(dirname(__DIR__) . '/index.php');
$start = strpos($source, "elseif (preg_match('/^(?:offer)?extend_");
$end = strpos($source, '} elseif ($user[\'step\'] == "gettimecustomvolomforextend")', $start);
$branch = 'if' . substr($source, $start + 6, $end - $start - 6) . '}';
$textbotlang = require dirname(__DIR__) . '/lang/fa.php';
function invoiceBelongsToUser($invoice, $id) { return $invoice['id_user'] === $id; }
function sendmessage(...$args) { $GLOBALS['calls'][] = 'send'; }
function Editmessagetext($id,$message,...$args) { $GLOBALS['calls'][] = "edit:$message"; }
function deletemessage($id,$message) { $GLOBALS['calls'][] = "delete:$message"; }
function savedata(...$args) {}
function step(...$args) {}
function keyboardTimeCategory(...$args) { return '{}'; }
function select($table,...$args) {
    return match ($table) {
        'invoice' => ['id_invoice'=>'123','id_user'=>101,'Service_location'=>'panel','username'=>'person','name_product'=>$GLOBALS['plan']],
        'marzban_panel' => ['status_extend'=>'on','name_panel'=>'panel','pricecustomvolume'=>'[10]','mainvolume'=>'[1]','maxvolume'=>'[50]'],
        'shopSetting' => ['value'=>'offshowprice'],
    };
}
$pdo = $ManagePanel = new class {
    function DataUser(...$args) { return ['status'=>'active']; }
    function prepare($sql) { return $this; }
    function execute($args) {}
    function rowCount() { return $GLOBALS['count']; }
    function fetch($mode) { return false; }
};
$user = ['agent'=>0]; $from_id = 101; $backuser = null; $message_id = 789;
foreach (['normal','category','custom','zero'] as $case) {
    $count = $case === 'zero' ? 0 : 1;
    $plan = $case === 'custom' ? $textbotlang['users']['customSellVolume']['btnVolume'] : 'basic';
    $setting = ['statuscategory'=>$case === 'category' ? 'oncategory' : 'offcategory'];
    foreach (['offer','legacy','ordinary'] as $origin) {
        $datain = $origin === 'offer' ? 'offerextend_123' : 'extend_123';
        $text_inline = $origin === 'legacy' ? 'کد rn'.str_repeat('a',24) : 'service';
        $calls = [];
        eval($branch);
        $expected = $origin !== 'ordinary' ? ['send'] :
            (in_array($case,['zero','custom']) ? ['send','delete:789'] : ['edit:789']);
        if ($calls !== $expected) { throw new RuntimeException("$case/$origin: ".json_encode($calls)); }
    }
}
echo "Renewal button OK: 12 callback paths\n";
