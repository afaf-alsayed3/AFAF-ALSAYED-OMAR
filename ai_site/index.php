<?php
require __DIR__ . '/includes/security.php';

$file = __DIR__ . '/data/comments.json';   // هنا تُحفظ التعليقات
$message = '';

// ===== استقبال التعليق =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // نتأكد أن القيم نصوص وليست مصفوفات
    $get = fn($k) => isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : '';
    $name = $get('name');
    $text = $get('comment');

    if (!hash_equals($_SESSION['token'], $get('token'))) {
        $message = 'انتهت صلاحية الصفحة، حدّثها وأعد المحاولة.';
    } elseif ($get('website') !== '') {
        $message = 'تم رفض الإرسال.';   // حقل مخفي لا يملؤه إلا الروبوت
    } elseif (time() - ($_SESSION['last'] ?? 0) < 20) {
        $message = 'انتظر 20 ثانية بين كل تعليق وآخر.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 40 || mb_strlen($text) < 3 || mb_strlen($text) > 500) {
        $message = 'الاسم من 2 إلى 40 حرفاً، والتعليق من 3 إلى 500 حرف.';
    } else {
        $f = fopen($file, 'c+');            // فتح للقراءة والكتابة
        if ($f && flock($f, LOCK_EX)) {     // قفل حتى لا يكتب اثنان معاً
            $list = json_decode(stream_get_contents($f), true) ?: [];
            $list[] = ['name' => $name, 'text' => $text, 'date' => date('Y-m-d')];
            $list = array_slice($list, -100);   // آخر 100 تعليق فقط
            ftruncate($f, 0);
            rewind($f);
            fwrite($f, json_encode($list, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
            fclose($f);
            $_SESSION['last'] = time();
            header('Location: index.php?sent=1#comments');  // يمنع تكرار الإرسال عند التحديث
            exit;
        }
        $message = 'تعذر حفظ التعليق.';
    }
}
if (isset($_GET['sent'])) $message = 'تم نشر تعليقك.';

$comments = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];

// ===== تقسيم البحث إلى أقسام عند كل عنوان رئيسي =====
$parts = preg_split('/(?=<h1[ >])/', file_get_contents(__DIR__ . '/includes/content.html'));
$cover = array_shift($parts);   // ما قبل أول عنوان = صفحة الغلاف
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>هندسة الذكاء الاصطناعي</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/script.js" defer></script>
</head>
<body>
<header>
    <?= $cover /* محتوى ثابت من بحثك وليس من الزوار */ ?>
    <button id="theme" type="button">الوضع الليلي</button>
</header>
<div class="layout">
    <nav>
        <input id="search" type="search" placeholder="ابحث في البحث">
        <button type="button" data-show="all">كل الأقسام</button>
        <?php foreach ($parts as $i => $html): preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $html, $m); ?>
            <button type="button" data-show="s<?= $i ?>"><?= e(html_entity_decode(strip_tags($m[1] ?? 'قسم'))) ?></button>
        <?php endforeach; ?>
        <a href="#comments">التعليقات</a>
    </nav>
    <main>
        <?php foreach ($parts as $i => $html): ?>
            <section id="s<?= $i ?>"><?= $html ?></section>
        <?php endforeach; ?>
        <p id="empty" hidden>لا توجد نتائج، جرّب كلمة أخرى.</p>

        <div id="comments">
            <h2>أسئلتكم وتعليقاتكم</h2>
            <p role="status"><?= e($message) ?></p>
            <form method="post" action="index.php#comments">
                <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
                <input class="trap" name="website" tabindex="-1" autocomplete="off">
                <label>الاسم <input name="name" required minlength="2" maxlength="40"></label>
                <label>التعليق <textarea name="comment" required minlength="3" maxlength="500"></textarea></label>
                <small id="count"></small>
                <button>انشر التعليق</button>
            </form>
            <?php foreach (array_reverse($comments) as $c): ?>
                <article><b><?= e($c['name']) ?></b> <small><?= e($c['date']) ?></small><p><?= e($c['text']) ?></p></article>
            <?php endforeach; ?>
        </div>
    </main>
</div>
</body>
</html>
