<?php
// includes/sidebar.php — القائمة الجانبية. يتوقع $user و$active (مسار الرابط الحالي)
$menuGroups = [
    '' => ['index.php' => 'الرئيسية'],
    'البيانات' => [
        'pages/basic.php'    => 'البيانات الأساسية',
        'pages/schools.php'  => 'المدارس',
        'pages/teachers.php' => 'المعلمون',
        'pages/students.php' => 'الطلاب / الطالبات',
    ],
    'المخرجات' => [
        'index.php?soon=reports' => 'التقارير',
        'index.php?soon=maps'    => 'التقارير المكانية',
    ],
];
if ($user['role'] === 'admin') {
    $menuGroups['النظام'] = [
        'pages/users.php'       => 'إدارة المستخدمين',
        'index.php?soon=backup' => 'النسخ الاحتياطي',
    ];
}
?>
<nav class="sidebar" aria-label="القائمة الرئيسية">
    <?php foreach ($menuGroups as $menuTitle => $menuLinks): ?>
    <?php if ($menuTitle): ?><h2><?= $menuTitle ?></h2><?php endif; ?>
    <?php foreach ($menuLinks as $menuHref => $menuLabel): ?>
    <a href="<?= ROOT . $menuHref ?>"<?= $menuHref === $active ? ' class="active" aria-current="page"' : '' ?>><?= $menuLabel ?></a>
    <?php endforeach; ?>
    <?php endforeach; ?>
</nav>
