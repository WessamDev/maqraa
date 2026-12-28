<?php
// انسخ هذا الملف باسم config.integrations.php ثم املأ البيانات التي تحتاجها فقط
define('APP_TIMEZONE', 'Africa/Cairo');
define('COUNTRY_CODE', '20');            // كود الدولة لروابط واتساب (مصر 20)

// ---- Zoom: تطبيق Server-to-Server OAuth من Zoom Marketplace (صلاحية meeting:write:admin أو meeting:write) ----
define('ZOOM_ACCOUNT_ID', '2065100480');
define('ZOOM_CLIENT_ID', '130538');
define('ZOOM_CLIENT_SECRET', '');
define('ZOOM_USER_ID', 'me');            // أو بريد مضيف زووم

// ---- Microsoft Teams: تطبيق في Microsoft Entra ID بصلاحية Application: Calendars.ReadWrite + موافقة المدير ----
define('TEAMS_TENANT_ID', '');
define('TEAMS_CLIENT_ID', '');
define('TEAMS_CLIENT_SECRET', '');
define('TEAMS_ORGANIZER', '');           // بريد الحساب المنظِّم للاجتماعات (UPN)
