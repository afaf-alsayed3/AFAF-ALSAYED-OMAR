<?php
// رؤوس أمان: تخبر المتصفح ما المسموح له
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');   // لا تخمّن نوع الملف
header('X-Frame-Options: DENY');             // يمنع وضع الموقع داخل إطار
header('Referrer-Policy: no-referrer');

// لا تعرض تفاصيل الأخطاء للزائر
ini_set('display_errors', '0');

// كوكي الجلسة: لا يقرؤها JavaScript ولا تُرسل من مواقع أخرى
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
ini_set('session.use_strict_mode', '1');
session_start();

// رمز CSRF: يثبت أن النموذج أُرسل من موقعنا
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// تحويل الرموز الخطرة إلى نص عادي (حماية من XSS)
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
