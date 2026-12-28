<?php
// عنوان الإشعار (Transaction Processed Callback) - اضبطه في لوحة Paymob، ويُرسل أيضاً مع كل عملية دفع
require __DIR__ . '/includes/init.php';
if (!paymob_enabled()) { http_response_code(404); exit; }
$in = json_decode(file_get_contents('php://input'), true);
$obj = is_array($in) ? ($in['obj'] ?? null) : null;
if (!is_array($obj) || !paymob_hmac_ok($obj, (string)($_GET['hmac'] ?? ''))) { http_response_code(403); exit('invalid'); }

$ref = (string)($obj['order']['id'] ?? '');
$s = $pdo->prepare("SELECT * FROM payments WHERE method='paymob' AND gateway_ref=?");
$s->execute([$ref]);
$p = $s->fetch();
if (!$p) { http_response_code(200); exit('unknown order'); }

$ok = ($obj['success'] ?? false) === true && ($obj['pending'] ?? false) === false
    && ($obj['is_voided'] ?? false) === false && ($obj['is_refunded'] ?? false) === false;
if ($ok && (int)($obj['amount_cents'] ?? 0) === (int)round($p['amount'] * 100)) {
    mark_payment_paid((int)$p['id']);
} elseif (($obj['pending'] ?? false) === false && ($obj['success'] ?? false) === false && $p['status'] === 'pending') {
    $pdo->prepare("UPDATE payments SET status='failed' WHERE id=? AND status='pending'")->execute([$p['id']]);
}
echo 'ok';
