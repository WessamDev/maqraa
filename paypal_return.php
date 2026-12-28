<?php
require __DIR__ . '/includes/init.php';
if (!paypal_enabled()) { http_response_code(404); exit; }
$pid = (int)($_GET['pid'] ?? 0);
$order = preg_replace('/[^A-Za-z0-9]/', '', $_GET['token'] ?? '');
$s = $pdo->prepare("SELECT p.*, f.token FROM payments p JOIN fees f ON f.id=p.fee_id WHERE p.id=? AND p.method='paypal' AND p.gateway_ref=?");
$s->execute([$pid, $order]);
$p = $s->fetch();
if (!$p) { http_response_code(404); exit('طلب غير صالح'); }
if ($p['status'] === 'pending') {
    try {
        $r = paypal_capture($order);
        if ($r['ok'] && abs((float)$r['value'] - (float)$p['foreign_amount']) < 0.01 && $r['currency'] === $p['foreign_currency']) {
            mark_payment_paid($pid);
            flash('تم استلام الدفع بنجاح، جزاكم الله خيراً');
        } else {
            $pdo->prepare("UPDATE payments SET status='failed' WHERE id=? AND status='pending'")->execute([$pid]);
            flash('لم تكتمل عملية الدفع', 'danger');
        }
    } catch (Throwable $e) { flash('تعذر تأكيد الدفع مع PayPal، تواصل مع الإدارة', 'danger'); }
}
redirect('pay.php?t=' . $p['token']);
