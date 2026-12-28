<?php
// انسخ هذا الملف باسم config.payments.php واملأ ما تحتاجه فقط (ما تتركه فارغاً لا يظهر لأولياء الأمور)

// عنوان الموقع الكامل بدون / في النهاية، ويجب أن يكون https (مطلوب للبوابات الإلكترونية)
define('PAY_BASE_URL', '');                       // مثال: https://example.com/halaqat

// ---- Paymob (بطاقات + فودافون كاش + أورنج كاش + e& money + WE Pay + فوري وغيرها حسب تفعيل حسابك) ----
define('PAYMOB_SECRET_KEY', '');                  // Dashboard > Settings > Developers (egy_sk_...)
define('PAYMOB_PUBLIC_KEY', '');                  // egy_pk_...
define('PAYMOB_HMAC_SECRET', '');                 // HMAC من لوحة Paymob
define('PAYMOB_INTEGRATION_IDS', '');             // أرقام الـ Integration IDs مفصولة بفاصلة، مثال: 123456,123457 (بطاقة، محفظة)
define('PAYMOB_AUTH_SCHEME', 'Token');            // لو ظهر خطأ 401 جرّب Bearer

// ---- PayPal (لا يدعم الجنيه المصري، فيُحوَّل المبلغ بسعر الصرف التالي) ----
define('PAYPAL_MODE', 'sandbox');                 // sandbox أو live
define('PAYPAL_CLIENT_ID', '');
define('PAYPAL_SECRET', '');
define('PAYPAL_CURRENCY', 'USD');
define('PAYPAL_EGP_PER_USD', 50.0);               // حدّثه دورياً: كم جنيه = 1 دولار

// ---- وسائل الدفع اليدوية (تحويل ثم رفع إيصال ثم تأكيد المحاسب) ----
// اترك account فارغاً لإخفاء الوسيلة
define('MANUAL_METHODS', [
    'vodafone_cash' => ['account' => '01030107111', 'holder' => '01030107111'],   // رقم المحفظة 01xxxxxxxxx
    'orange_cash'   => ['account' => '', 'holder' => ''],
    'etisalat_cash' => ['account' => '', 'holder' => ''],
    'we_pay'        => ['account' => '', 'holder' => ''],
    'instapay'      => ['account' => '01115670527', 'holder' => '01115670527'],   // عنوان الدفع name@instapay أو الرقم
    'bank'          => ['account' => '', 'holder' => ''],   // رقم الحساب / IBAN
]);
