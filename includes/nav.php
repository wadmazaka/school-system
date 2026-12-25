<?php
// includes/nav.php — شريط التنقل المشترك، تظهر الروابط حسب الصلاحية
// يتوقع: $user من requireLogin()
$links = [
    'index.php'             => ['الرئيسية', null],
    'pages/states.php'      => ['الولايات', 'admin'],
    'pages/localities.php'  => ['المحليات', 'admin'],
    'pages/admin_units.php' => ['الوحدات', 'admin'],
    'pages/schools.php'     => ['المدارس', null],
    'pages/teachers.php'    => ['المعلمون', null],
    'pages/students.php'    => ['الطلاب', null],
    'pages/users.php'       => ['المستخدمون', 'admin'],
];
?>
<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <?php foreach ($links as $href => [$label, $role]): ?>
    <?php if ($role && $user['role'] !== $role) continue; ?>
    <a href="<?= ROOT . $href ?>"<?= basename($href) === basename($_SERVER['SCRIPT_NAME']) ? ' class="active"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
    <form class="nav-user" action="<?= ROOT ?>logout.php" method="POST">
        <span><?= htmlspecialchars($user['full_name']) ?> (<?= ROLES[$user['role']] ?>)</span>
        <button type="submit">خروج</button>
    </form>
</nav>
