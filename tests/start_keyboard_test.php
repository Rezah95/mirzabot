<?php
// Run the actual keyboard builder and start branch against a recording Telegram client.
function sourcePart($file, $start, $end) {
    $source = file_get_contents(dirname(__DIR__) . '/' . $file);
    $a = strpos($source, $start);
    $b = strpos($source, $end, $a);
    if ($a === false || $b === false) throw new RuntimeException("Missing section in $file");
    return substr($source, $a, $b - $a);
}
function telegram($method, $data) {
    $GLOBALS['messages'][] = [$data['text'], json_decode($data['reply_markup'], true)];
    return ['ok' => true];
}
function update(...$args) {}
function step(...$args) {}
eval(sourcePart('botapi.php', 'function isTelegramChatIdEmpty', 'function walkKeyboardButtons'));
eval(sourcePart('botapi.php', 'function splitTelegramText', 'function sendDocument'));
eval(sourcePart('function.php', 'function applyKeyboardLabels', 'function languagechange'));
$build = sourcePart('keyboard.php', '$replacements = [', '$CartManage =');
$start = sourcePart('index.php', 'if ($text == "/start" ||', '} elseif ($text == $textbotlang[\'users\'][\'backbtn\']') . '}';
$from_id = 123;
$users = ['agent' => 'f'];
$count = 0;
foreach (['fa', 'en', 'ru', 'zh'] as $lang) {
    $textbotlang = require dirname(__DIR__) . "/lang/$lang.php";
    foreach (['', 'administrator', 'Seller', 'support'] as $role) {
        $admin_ids = $role ? ['123'] : [];
        $admin_idss = count($admin_ids);
        $adminrulecheck = ['rule' => $role];
        foreach (['oninline', 'offinline'] as $mode) {
            $setting = ['inlinebtnmain' => $mode, 'keyboardmain' => '{"keyboard":[[{"text":"text_sell"}]]}'];
            eval($build);
            $menu = json_decode($keyboard, true);
            $inline = $mode === 'oninline';
            $rows = $menu[$inline ? 'inline_keyboard' : 'keyboard'];
            if ($role && (empty($keyboardadmin) || $rows[1][0]['text'] !== $textbotlang['Admin']['panelAdmin']
                || ($inline && $rows[1][0]['callback_data'] !== 'admin'))) {
                throw new RuntimeException("Admin entry lost for $role");
            }
            foreach ([['private','/start',''], ['private','','start'], ['supergroup','/start','']] as [$Chat_type, $text, $datain]) {
                $messages = [];
                eval($start);
                $welcome = $textbotlang['users']['text_start'];
                $expected = $inline && !$role && $Chat_type === 'private'
                    ? [[$welcome, ['remove_keyboard' => true]], [$textbotlang['users']['selectoption'], $menu]]
                    : [[$welcome, $menu]];
                if ($messages !== $expected) throw new RuntimeException("Unexpected start messages for $lang/$role/$mode/$Chat_type/$text");
                $count++;
            }
        }
    }
}
echo "Start keyboard OK: $count cases\n";
