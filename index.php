<?php
require_once 'includes/auth.php';
$user    = requireLogin();
$isAdmin = $user['role'] === 'admin';

// العام الدراسي: يُحتسب من يوليو إلى يونيو
$startYear    = (int)date('Y') - ((int)date('n') < 7 ? 1 : 0);
$academicYear = $startYear . '/' . ($startYear + 1);

$stats = [
    'المحليات'          => 'localities',
    'المدارس الثانوية'  => 'schools',
    'المعلمون'          => 'teachers',
    'الطلاب / الطالبات' => 'students',
];
foreach ($stats as $label => $table) {
    $stats[$label] = (int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
}

// وحدات لم تُبنَ بعد: روابطها تعرض تنبيهًا في هذه الصفحة
$soon = [
    'reports' => 'التقارير',
    'maps'    => 'التقارير المكانية',
    'backup'  => 'النسخ الاحتياطي',
];
$notice = null;
if (isset($_GET['denied'])) {
    $notice = 'ليست لديك صلاحية لفتح هذه الصفحة.';
} elseif (is_string($_GET['soon'] ?? null) && isset($soon[$_GET['soon']])) {
    $notice = 'وحدة «' . $soon[$_GET['soon']] . '» قيد الإنشاء ولم تُفعَّل بعد.';
}

// البحث
$q = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$results = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $searches = [
        ['مدرسة', 'pages/schools.php',
         'SELECT s.school_name AS name, l.locality_name AS info FROM schools s
          JOIN localities l ON l.locality_id = s.locality_id WHERE s.school_name LIKE ? ORDER BY s.school_name LIMIT 20'],
        ['معلم', 'pages/teachers.php',
         'SELECT t.teacher_name AS name, s.school_name AS info FROM teachers t
          LEFT JOIN schools s ON s.school_id = t.school_id WHERE t.teacher_name LIKE ? ORDER BY t.teacher_name LIMIT 20'],
        ['طالب', 'pages/students.php',
         'SELECT t.student_name AS name, s.school_name AS info FROM students t
          LEFT JOIN schools s ON s.school_id = t.school_id WHERE t.student_name LIKE ? ORDER BY t.student_name LIMIT 20'],
    ];
    foreach ($searches as [$type, $href, $sql]) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$like]);
        foreach ($stmt as $row) $results[] = $row + ['type' => $type, 'href' => $href];
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>الشاشة الرئيسية</title>
<link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

<header class="topbar">
    <svg class="cap" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 2.5 9 2.5 12 0v-5"/><path d="M22 10v5"/></svg>
    <div class="titles">
        <strong>وزارة التربية والتعليم – ولاية الخرطوم – المرحلة الثانوية</strong>
        <span>نظام المعلومات الجغرافية للتعليم الثانوي</span>
    </div>
    <span class="year">العام الدراسي: <bdi><?= $academicYear ?></bdi></span>
    <div class="who">
        <span class="avatar" aria-hidden="true"><?= htmlspecialchars(mb_substr($user['full_name'], 0, 1)) ?></span>
        <span><bdi><?= htmlspecialchars($user['full_name']) ?></bdi> · <?= ROLES[$user['role']] ?></span>
    </div>
    <form id="logoutForm" action="logout.php" method="POST"><button type="submit" class="exit">خروج</button></form>
</header>

<div class="layout">
    <nav class="sidebar" aria-label="القائمة الرئيسية">
        <a href="index.php" class="active" aria-current="page">الرئيسية</a>
        <h2>البيانات</h2>
        <?php if ($isAdmin): ?><a href="pages/states.php">البيانات الأساسية</a><?php endif; ?>
        <a href="pages/schools.php">المدارس</a>
        <a href="pages/teachers.php">المعلمون</a>
        <a href="pages/students.php">الطلاب / الطالبات</a>
        <h2>المخرجات</h2>
        <a href="index.php?soon=reports">التقارير</a>
        <a href="index.php?soon=maps">التقارير المكانية</a>
        <?php if ($isAdmin): ?>
        <h2>النظام</h2>
        <a href="pages/users.php">إدارة المستخدمين</a>
        <a href="index.php?soon=backup">النسخ الاحتياطي</a>
        <?php endif; ?>
    </nav>

    <main>
        <div class="page-head">
            <div>
                <h1>الشاشة الرئيسية</h1>
                <p>اختر الوحدة التي تريد العمل عليها</p>
            </div>
            <form class="search" action="index.php" method="GET" role="search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4-4"/></svg>
                <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="بحث عن مدرسة أو معلم أو طالب" aria-label="بحث عن مدرسة أو معلم أو طالب">
            </form>
        </div>

        <?php if ($notice): ?>
        <div class="notice" role="status"><?= $notice ?></div>
        <?php endif; ?>

        <?php if ($q !== ''): ?>
        <section class="panel results">
            <h2>نتائج البحث عن «<?= htmlspecialchars($q) ?>»</h2>
            <?php foreach ($results as $r): ?>
            <a class="tile" href="<?= $r['href'] ?>">
                <span><?= htmlspecialchars($r['name']) ?></span>
                <small><?= $r['type'] ?><?= $r['info'] ? ' · ' . htmlspecialchars($r['info']) : '' ?></small>
            </a>
            <?php endforeach; ?>
            <?php if (!$results): ?><p>لا توجد نتائج مطابقة.</p><?php endif; ?>
        </section>
        <?php endif; ?>

        <div class="stats">
            <?php foreach ($stats as $label => $count): ?>
            <div class="stat"><span><?= $label ?></span><strong><?= number_format($count) ?></strong></div>
            <?php endforeach; ?>
        </div>

        <div class="modules<?= $isAdmin ? '' : ' compact' ?>">
            <?php if ($isAdmin): ?>
            <section class="panel">
                <div class="panel-head">
                    <span class="icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M3 6l6-2 6 2 6-2v14l-6 2-6-2-6 2z"/><path d="M9 4v14M15 6v14"/></svg></span>
                    <div><h2>إدخال البيانات الأساسية</h2><p>التقسيم الإداري والجغرافي</p></div>
                </div>
                <div class="tiles two">
                    <a class="tile" href="pages/states.php">الولايات</a>
                    <a class="tile" href="pages/localities.php">المحليات</a>
                    <a class="tile" href="pages/admin_units.php#unit">الوحدات الإدارية</a>
                    <a class="tile" href="pages/admin_units.php#neighborhood">الأحياء</a>
                    <a class="tile" href="pages/admin_units.php#block">المربعات</a>
                    <a class="tile" href="pages/admin_units.php#block">الشوارع</a>
                </div>
            </section>
            <?php endif; ?>

            <section class="panel">
                <div class="panel-head">
                    <span class="icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 16L16 4l3 3L7 19l-4 1z"/><path d="M13 20.5h8"/></svg></span>
                    <div><h2>إدخال البيانات</h2><p>المدارس والمعلمون والطلاب</p></div>
                </div>
                <div class="tiles">
                    <a class="tile go" href="pages/schools.php">بيانات المدارس</a>
                    <a class="tile go" href="pages/teachers.php">بيانات المعلمين</a>
                    <a class="tile go" href="pages/students.php">بيانات الطلاب / الطالبات</a>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <span class="icon gold"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h9l5 5v13H5z"/><path d="M9 9h2M9 13h6M9 17h6"/></svg></span>
                    <div><h2>التقارير</h2><p>تقارير وصفية قابلة للطباعة</p></div>
                </div>
                <div class="tiles">
                    <a class="tile go" href="index.php?soon=reports">تقارير المدارس</a>
                    <a class="tile go" href="index.php?soon=reports">تقارير المعلمين</a>
                    <a class="tile go" href="index.php?soon=reports">تقارير الطلاب</a>
                </div>
            </section>

            <section class="maps">
                <span class="icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 22c4.5-5 7-8.5 7-12a7 7 0 0 0-14 0c0 3.5 2.5 7 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
                <div><h2>التقارير المكانية</h2><p>خرائط محليات ولاية الخرطوم: كثافة الطلاب، المناطق المحرومة، نواتج التعلم</p></div>
                <a href="index.php?soon=maps">فتح الخرائط</a>
            </section>

            <?php if ($isAdmin): ?>
            <section class="panel">
                <h2>إدارة النظام</h2>
                <div class="tiles two">
                    <a class="tile" href="pages/users.php">مستخدم جديد</a>
                    <a class="tile" href="pages/users.php#list">تعديل مستخدم</a>
                    <a class="tile" href="pages/users.php#list">كلمة المرور</a>
                    <button class="tile" type="submit" form="logoutForm">خروج</button>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>
</div>

</body>
</html>
