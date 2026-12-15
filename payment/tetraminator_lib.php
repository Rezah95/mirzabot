<?php
/* TetrAminator library for Mirzabot */
if (!function_exists('tetra_setting')) {
    function tetra_setting($name, $default = '') {
        $value = getPaySettingValue($name, $default);
        return ($value === null || $value === '') ? $default : $value;
    }
}
if (!function_exists('tetraminatorCreateOrder')) {
    function tetraminatorCreateOrder($id_user, $amount) {
        global $pdo;
        $order_id = 'tm' . bin2hex(random_bytes(6));
        $time = date('Y/m/d H:i:s');
        $price = (int)$amount;
        $status = 'Unpaid';
        $method = 'Tetraminator';
        $invoice = 'tetraminatorwallet';
        
        $stmt = $pdo->prepare("INSERT INTO Payment_report (id_user,id_order,time,price,payment_Status,Payment_Method,id_invoice) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$id_user, $order_id, $time, $price, $status, $method, $invoice]);
        return $order_id;
    }
}
function tetra_success_status($status): bool {
    return $status === true || (is_string($status) && strcasecmp($status, 'true') === 0);
}

if (!function_exists('tetra_pick_pay_url')) {
    function tetra_pick_pay_url($data) {
        if (!is_array($data)) {
            return '';
        }
        foreach (['url', 'payment_link', 'mini_app_link', 'gateway_link'] as $key) {
            $val = is_string($data[$key] ?? null) ? trim($data[$key]) : '';
            if (filter_var($val, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $val)) {
                return $val;
            }
        }
        return '';
    }
}

if (!function_exists('createPayTetraminator')) {
    function createPayTetraminator($price, $order_id) {
        global $domainhosts;
        $base   = rtrim(tetra_setting('tetraminator_baseurl', 'https://api.tetraminator.com/v1'), '/');
        $apikey = trim((string) tetra_setting('tetraminator_apikey', ''));
        if ((int) $price <= 0) {
            return ['success' => false, 'detail' => 'مبلغ نامعتبر است.'];
        }
        if ($apikey === '' || $apikey === '0') {
            return ['success' => false, 'detail' => 'کلید درگاه تنظیم نشده است.'];
        }
        $cb = 'https://' . preg_replace('~^https?://~i', '', trim((string)$domainhosts));
        $secure_sig = hash_hmac('sha256', (string)$order_id, $apikey);
        $cb = rtrim($cb, '/') . '/payment/tetraminator.php?order_id=' . urlencode((string)$order_id) . '&token=' . $secure_sig;

        $payload = [
            'price'        => (int)$price,
            'callback_url' => $cb
        ];

        $ch = curl_init($base . '/invoice/create');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_USERAGENT => 'Tetraminator-Mirza/1.1',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-API-KEY: ' . $apikey],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($res === false) return ['success' => false, 'detail' => 'ارتباط با سرور برقرار نشد: ' . $err];
        
        $data = json_decode($res, true);
        if (!is_array($data)) {
            $raw_safe = mb_substr(strip_tags(trim($res)), 0, 150);
            return ['success' => false, 'detail' => "پاسخ نامعتبر کد $http_code. خروجی خام: " . ($raw_safe ?: "خالی")];
        }

        $pay_url = tetra_pick_pay_url($data);
        $pay_id = $data['pay_id'] ?? null;
        if ($http_code >= 200 && $http_code < 300 && tetra_success_status($data['status'] ?? null)
            && $pay_url !== '' && (is_string($pay_id) || is_int($pay_id)) && !in_array(trim((string)$pay_id), ['', '0'], true)) {
            return ['success' => true, 'data' => ['payment_url' => $pay_url, 'pay_id' => trim((string)$pay_id)]];
        }

        return ['success' => false, 'detail' => "Rejected invoice response (HTTP $http_code)"];
    }
}

if (!function_exists('tetraminatorInquire')) {
    function tetraminatorInquire($pay_id) {
        $base = rtrim(tetra_setting('tetraminator_baseurl', 'https://api.tetraminator.com/v1'), '/');
        $apikey = trim((string) tetra_setting('tetraminator_apikey', ''));
        if ($apikey === '' || $apikey === '0' || $pay_id === '') {
            return ['ok' => false, 'detail' => 'Missing API key or pay_id'];
        }
        $ch = curl_init($base . '/payment/inquiry/' . rawurlencode((string) $pay_id));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['X-API-KEY: ' . $apikey],
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
            return ['ok' => false, 'detail' => 'Inquiry request failed'];
        }
        $data = json_decode($response, true);
        if (!is_array($data)) {
            return ['ok' => false, 'detail' => 'Invalid inquiry response'];
        }
        $paid = tetra_success_status($data['status'] ?? null) && ($data['payment_status'] ?? null) === 'paid'
            && (is_string($data['pay_id'] ?? null) || is_int($data['pay_id'] ?? null))
            && (string) $data['pay_id'] === (string) $pay_id;
        return ['ok' => true, 'paid' => $paid, 'data' => $data];
    }
}
