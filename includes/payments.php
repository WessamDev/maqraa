<?php
function pcfg($n) { return defined($n) ? constant($n) : ''; }
function pay_labels() {
    return ['paymob' => 'بطاقة / محفظة إلكترونية (Paymob)', 'paypal' => 'PayPal', 'vodafone_cash' => 'فودافون كاش', 'orange_cash' => 'أورنج كاش',
        'etisalat_cash' => 'اتصالات كاش (e&)', 'we_pay' => 'وي باي', 'instapay' => 'إنستا باي', 'bank' => 'تحويل بنكي', 'cash' => 'نقداً'];
}
function base_url() {
    if (pcfg('PAY_BASE_URL') !== '') return rtrim(PAY_BASE_URL, '/');
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . root_url();
}
function paymob_enabled() { return pcfg('PAY_BASE_URL') !== '' && pcfg('PAYMOB_SECRET_KEY') !== '' && pcfg('PAYMOB_PUBLIC_KEY') !== '' && pcfg('PAYMOB_HMAC_SECRET') !== '' && pcfg('PAYMOB_INTEGRATION_IDS') !== ''; }
function paypal_enabled() { return pcfg('PAY_BASE_URL') !== '' && pcfg('PAYPAL_CLIENT_ID') !== '' && pcfg('PAYPAL_SECRET') !== ''; }
function manual_methods() { $m = pcfg('MANUAL_METHODS'); return is_array($m) ? array_filter($m, fn($x) => !empty($x['account'])) : []; }
function fee_link($token) { return base_url() . '/pay.php?t=' . $token; }

/** تأكيد دفعة وتسجيلها كإيراد وتحديث حالة الفاتورة (آمنة ضد التكرار) */
function mark_payment_paid($pid) {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT p.*, f.title ftitle, f.student_id, f.amount famount FROM payments p JOIN fees f ON f.id=p.fee_id WHERE p.id=? FOR UPDATE');
        $s->execute([$pid]);
        $p = $s->fetch();
        if (!$p || $p['status'] === 'paid') { $pdo->rollBack(); return false; }
        $ref = $p['gateway_ref'] ?: $p['reference_no'];
        $pdo->prepare('INSERT INTO revenues (title,category,amount,rev_date,student_id,notes) VALUES (?,?,?,?,?,?)')
            ->execute(['رسوم: ' . $p['ftitle'], 'رسوم اشتراك', $p['amount'], date('Y-m-d'), $p['student_id'], 'دفع عبر ' . (pay_labels()[$p['method']] ?? $p['method']) . ($ref ? ' | مرجع ' . $ref : '')]);
        $rid = $pdo->lastInsertId();
        $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW(), revenue_id=? WHERE id=?")->execute([$rid, $pid]);
        $tot = (float)scalar("SELECT COALESCE(SUM(amount),0) FROM payments WHERE fee_id=? AND status='paid'", [$p['fee_id']]);
        if ($tot + 0.001 >= (float)$p['famount']) $pdo->prepare("UPDATE fees SET status='paid' WHERE id=?")->execute([$p['fee_id']]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

/* ---------------- Paymob ---------------- */
function paymob_create_intention(array $fee, $paymentId, $name, $phone, $email) {
    $cents = (int)round($fee['amount'] * 100);
    $parts = preg_split('/\s+/', trim($name), 2);
    $body = json_encode([
        'amount' => $cents, 'currency' => 'EGP',
        'payment_methods' => array_values(array_filter(array_map('intval', explode(',', PAYMOB_INTEGRATION_IDS)))),
        'items' => [['name' => mb_substr($fee['title'], 0, 50), 'amount' => $cents, 'description' => 'رسوم حلقة التحفيظ', 'quantity' => 1]],
        'billing_data' => ['first_name' => $parts[0] ?: 'NA', 'last_name' => $parts[1] ?? 'NA', 'phone_number' => $phone, 'email' => $email, 'country' => 'EG'],
        'special_reference' => 'pay-' . $paymentId,
        'notification_url' => base_url() . '/paymob_callback.php',
        'redirection_url' => base_url() . '/pay.php?t=' . $fee['token'],
    ], JSON_UNESCAPED_UNICODE);
    $scheme = pcfg('PAYMOB_AUTH_SCHEME') ?: 'Token';
    [$c, $j, $e] = http_json('POST', 'https://accept.paymob.com/v1/intention/', ['Authorization: ' . $scheme . ' ' . PAYMOB_SECRET_KEY, 'Content-Type: application/json'], $body);
    if ($c < 200 || $c >= 300 || empty($j['client_secret'])) throw new Exception('تعذر بدء الدفع عبر Paymob (' . ($j['detail'] ?? $j['message'] ?? $e ?: $c) . ')');
    return [
        'url' => 'https://accept.paymob.com/unifiedcheckout/?publicKey=' . urlencode(PAYMOB_PUBLIC_KEY) . '&clientSecret=' . urlencode($j['client_secret']),
        'order_id' => (string)($j['intention_order_id'] ?? $j['id'] ?? ''),
    ];
}
function paymob_hmac_ok(array $obj, $given) {
    $b = fn($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string)$v;
    $s = $obj['source_data'] ?? [];
    $str = '';
    foreach (['amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment', 'is_voided'] as $k) $str .= $b($obj[$k] ?? '');
    $str .= $b($obj['order']['id'] ?? '') . $b($obj['owner'] ?? '') . $b($obj['pending'] ?? '');
    $str .= $b($s['pan'] ?? '') . $b($s['sub_type'] ?? '') . $b($s['type'] ?? '') . $b($obj['success'] ?? '');
    return $given !== '' && hash_equals(hash_hmac('sha512', $str, PAYMOB_HMAC_SECRET), strtolower($given));
}

/* ---------------- PayPal ---------------- */
function paypal_api() { return pcfg('PAYPAL_MODE') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com'; }
function paypal_token() {
    [$c, $j, $e] = http_json('POST', paypal_api() . '/v1/oauth2/token', ['Authorization: Basic ' . base64_encode(PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET), 'Content-Type: application/x-www-form-urlencoded'], 'grant_type=client_credentials');
    if ($c !== 200 || empty($j['access_token'])) throw new Exception('فشل التوثيق مع PayPal');
    return $j['access_token'];
}
function paypal_usd($egp) { $r = (float)(pcfg('PAYPAL_EGP_PER_USD') ?: 50); return max(0.01, round($egp / $r, 2)); }
function paypal_create_order($paymentId, $title, $usd, $feeToken) {
    $tok = paypal_token();
    $cur = pcfg('PAYPAL_CURRENCY') ?: 'USD';
    $body = json_encode(['intent' => 'CAPTURE',
        'purchase_units' => [['custom_id' => (string)$paymentId, 'description' => mb_substr($title, 0, 120), 'amount' => ['currency_code' => $cur, 'value' => number_format($usd, 2, '.', '')]]],
        'payment_source' => ['paypal' => ['experience_context' => ['user_action' => 'PAY_NOW', 'return_url' => base_url() . '/paypal_return.php?pid=' . $paymentId, 'cancel_url' => base_url() . '/pay.php?t=' . $feeToken]]]], JSON_UNESCAPED_UNICODE);
    [$c, $j, $e] = http_json('POST', paypal_api() . '/v2/checkout/orders', ['Authorization: Bearer ' . $tok, 'Content-Type: application/json', 'PayPal-Request-Id: pay-' . $paymentId], $body);
    $url = '';
    foreach ($j['links'] ?? [] as $l) if (in_array($l['rel'] ?? '', ['payer-action', 'approve'], true)) $url = $l['href'];
    if ($c < 200 || $c >= 300 || empty($j['id']) || $url === '') throw new Exception('تعذر بدء الدفع عبر PayPal');
    return [$j['id'], $url];
}
function paypal_capture($orderId) {
    $tok = paypal_token();
    [$c, $j] = http_json('POST', paypal_api() . '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', ['Authorization: Bearer ' . $tok, 'Content-Type: application/json'], '{}');
    $cap = $j['purchase_units'][0]['payments']['captures'][0] ?? [];
    return ['ok' => ($j['status'] ?? '') === 'COMPLETED' && ($cap['status'] ?? '') === 'COMPLETED', 'value' => $cap['amount']['value'] ?? '', 'currency' => $cap['amount']['currency_code'] ?? ''];
}
