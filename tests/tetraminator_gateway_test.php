<?php
// Run with php tests/tetraminator_gateway_test.php. Only a loopback provider is used.
if (PHP_SAPI === 'cli-server') {
    $fixture = json_decode(file_get_contents(getenv('TETRA_TEST_RESPONSE')), true);
    $valid = ($_SERVER['HTTP_X_API_KEY'] ?? '') === 'fixture-key';
    if ($_SERVER['REQUEST_URI'] === '/v1/invoice/create') {
        $body = json_decode(file_get_contents('php://input'), true);
        $expected = 'https://bot.example/payment/tetraminator.php?order_id=tm1&token=' . hash_hmac('sha256', 'tm1', 'fixture-key');
        $valid = $valid && $_SERVER['REQUEST_METHOD'] === 'POST' && $body === ['price' => 65000, 'callback_url' => $expected];
    } else {
        $valid = $valid && $_SERVER['REQUEST_URI'] === '/v1/payment/inquiry/pay-1' && $_SERVER['REQUEST_METHOD'] === 'GET';
    }
    http_response_code($valid ? $fixture[0] : 400);
    echo json_encode($fixture[1]);
    return;
}
if (PHP_SAPI !== 'cli') exit;
require_once dirname(__DIR__) . '/payment/tetraminator_lib.php';
function getPaySettingValue($key, $default) {
    return $GLOBALS['settings'][$key] ?? $default;
}
function checkTetra($condition, $why) {
    if (!$condition) throw new RuntimeException($why);
}
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);
$domainhosts = 'http://bot.example/';
$settings = ['tetraminator_baseurl' => "http://$address/v1/", 'tetraminator_apikey' => 'fixture-key'];
$file = tempnam(sys_get_temp_dir(), 'tetra-test-');
$server = proc_open([PHP_BINARY, '-S', $address, __FILE__], [1 => ['file','/dev/null','w'], 2 => ['file','/dev/null','w']],
    $pipes, null, ['TETRA_TEST_RESPONSE' => $file]);
try {
    for ($i = 0; $i < 50; $i++) {
        $conn = @stream_socket_client("tcp://$address", $errno, $error, 0.1);
        if ($conn) { fclose($conn); break; }
        usleep(50000);
    }
    checkTetra($conn !== false, 'Local provider failed to start');
    $reply = fn($data, $code = 200) => file_put_contents($file, json_encode([$code, $data]));
    $create = fn() => createPayTetraminator(65000, 'tm1');
    $url = 'https://pay.example/checkout';
    $invoice = ['status' => true, 'pay_id' => 'pay-1'];
    foreach (['url', 'payment_link', 'mini_app_link', 'gateway_link'] as $field) {
        $reply($invoice + [$field => $url], $field === 'payment_link' ? 201 : 200);
        checkTetra(($create()['data'] ?? null) === ['payment_url' => $url, 'pay_id' => 'pay-1'], $field);
    }
    $reply(['status' => 'True', 'url' => 'invalid', 'payment_link' => $url] + $invoice);
    checkTetra($create()['success'], 'String status and URL fallback');
    foreach ([[$invoice, 200], [['url' => $url, 'status' => true], 200],
              [['status' => 'false', 'url' => $url] + $invoice, 200], [$invoice + ['url' => $url], 500]] as [$body, $code]) {
        $reply($body, $code);
        checkTetra(!$create()['success'], 'Invalid invoice accepted');
    }
    $paid = $invoice + ['payment_status' => 'paid', 'amount' => 65000];
    $reply($paid);
    checkTetra(tetraminatorInquire('pay-1')['paid'], 'Confirmed inquiry');
    foreach ([['pay_id' => 'other'], ['payment_status' => 'pending'], ['status' => 'false']] as $override) {
        $reply($override + $paid);
        checkTetra(!tetraminatorInquire('pay-1')['paid'], 'Unconfirmed payment accepted');
    }
    echo "Tetraminator HTTP OK: signed callback, four URL fields, invoice errors and inquiry checks\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    unlink($file);
}
