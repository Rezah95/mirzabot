<?php
// Run the actual trial delivery block without starting the webhook or contacting Telegram.
$root = dirname(__DIR__);
$autoload = getenv('TRIAL_AUTOLOAD') ?: "$root/vendor/autoload.php";
require_once $autoload;
function deliveryCheck(bool $ok, string $why): void {
    if (!$ok) { throw new RuntimeException($why); }
}
function isTelegramChatIdEmpty($id): bool { return !$id; }
function telegram($method, $params) {
    global $photo, $reject;
    deliveryCheck($method === 'sendphoto' && $params['chat_id'] === 123, 'Wrong recipient or method');
    $photo = [$params['caption'], file_get_contents($params['photo']->getFilename())];
    return ['ok'=>!$reject];
}
function sendmessage($id, $text, $keyboard, $mode) { $GLOBALS['fallback'] = $text; }

$source = file_get_contents("$root/function.php");
$functions = '';
foreach (['addBackgroundImage','check_active_btn','createqrcode','qrTempPath','trialServiceCaption','sendMessageService','sendWireguardFiles'] as $name) {
    $start = strpos($source, "function $name(");
    $functions .= substr($source, $start, strpos($source, "\n}", $start) + 2 - $start) . "\n";
}
preg_match_all('/^use Endroid.*;$/m', $source, $uses);
eval(implode("\n", $uses[0]) . str_replace('__DIR__', var_export($root,true), $functions));
$index = file_get_contents("$root/index.php");
$start = strpos($index, '    $subscription =', strpos($index, "['errorTestAccountCreate']"));
$block = substr($index, $start, strpos($index, '    sendmessage($from_id,', $start) - $start);
$setting = ['keyboardmain'=>'{"keyboard":[]}', 'status_keyboard_config'=>'0'];
$from_id = 123;
$randomString = bin2hex(random_bytes(6));
$marzban_list_get = ['type'=>'Marzban','name_panel'=>'A & B','time_usertest'=>4,'val_usertest'=>512,'sublink'=>'onsublink','config'=>'onconfig'];
$url = 'https://example.org/sub/test?a=1&b=2';
$dataoutput = ['username'=>'user<42>', 'subscription_url'=>$url,'configs'=>['vless://test']];
$reject = false;
foreach (['fa','en','ru','zh'] as $lang) {
    $user = ['lang'=>$lang];
    $textbotlang = require "$root/lang/$lang.php";
    $base = $textbotlang['textbot']['afterText'];
    $textbotlang['textbot']['afterText'] = '⚠️ x50';
    $photo = $fallback = null;
    eval($block);
    [$caption, $png] = $photo;
    foreach (['user&lt;42&gt;', 'A &amp; B', '4', '512', $textbotlang['common']['labels']['test'], '<code>https://example.org/sub/test?a=1&amp;b=2</code>', 'vless://test'] as $value) {
        deliveryCheck(str_contains($caption, $value), "$lang missing $value");
    }
    deliveryCheck(!str_contains($caption,'x50') && !$fallback && getimagesizefromstring($png), 'Incomplete template or QR failure');
    if ($lang === 'fa') { deliveryCheck(str_contains($caption, 'سرویس‌های من'), 'Renewal instructions'); }
    $dataoutput['configs'] = [];
    $marzban_list_get['config'] = 'offconfig';
    $textbotlang['textbot']['afterText'] = 'CUSTOM ' . $base;
    $reject = true;
    eval($block);
    deliveryCheck($photo[1] === $png && $fallback === $photo[0] && str_starts_with($fallback,'CUSTOM '), 'QR payload or photo fallback');
    $reject = false;
    $dataoutput['configs'] = ['vless://test'];
    $marzban_list_get['config'] = 'onconfig';
}
$marzban_list_get['sublink'] = 'offsublink';
eval($block);
deliveryCheck(!str_contains($photo[0], 'example.org') && str_contains($photo[0], 'vless://test'), 'Respect disabled subscription');
echo "Trial delivery passed: 4 locales, real QR, override, photo fallback, config only\n";
