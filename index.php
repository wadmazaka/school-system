<?php
require_once 'includes/auth.php';
$user = requireLogin();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>نظام إدارة البيانات المدرسية</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.hero { text-align: center; padding: 3rem 1rem 2rem; }
.hero h1 { font-size: 1.8rem; color: var(--primary-dk); margin-bottom: .5rem; }
.hero p  { color: var(--muted); font-size: 1rem; }
.modules-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 2rem;
}
.module-card {
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.5rem 1.25rem;
    text-align: center;
    text-decoration: none;
    color: var(--text);
    box-shadow: var(--shadow);
    transition: transform .15s, box-shadow .15s;
}
.module-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.12); }
.module-card .icon { font-size: 2.2rem; margin-bottom: .75rem; }
.module-card h3 { font-size: 1rem; font-weight: 600; color: var(--primary-dk); }
.module-card p  { font-size: .82rem; color: var(--muted); margin-top: .3rem; }
</style>
</head>
<body>

<?php include 'includes/nav.php'; ?>

<div class="container">
    <?php if (isset($_GET['denied'])): ?>
    <div class="alert alert-danger show">✖ ليست لديك صلاحية لفتح هذه الصفحة</div>
    <?php endif; ?>
    <div class="hero">
        <h1>نظام إدارة البيانات المدرسية</h1>
        <p>نظام متكامل لإدارة بيانات الولايات، المحليات، المدارس، المعلمين والطلاب</p>
    </div>

    <div class="modules-grid">
        <?php if ($user['role'] === 'admin'): ?>
        <a class="module-card" href="pages/states.php">
            <div class="icon">🗺️</div>
            <h3>الولايات</h3>
            <p>إدارة بيانات الولايات</p>
        </a>
        <a class="module-card" href="pages/localities.php">
            <div class="icon">🏘️</div>
            <h3>المحليات</h3>
            <p>إدارة المحليات التابعة للولايات</p>
        </a>
        <a class="module-card" href="pages/admin_units.php">
            <div class="icon">📍</div>
            <h3>الوحدات الإدارية</h3>
            <p>الأحياء والمربعات والشوارع</p>
        </a>
        <a class="module-card" href="pages/users.php">
            <div class="icon">👤</div>
            <h3>المستخدمون</h3>
            <p>الحسابات والصلاحيات</p>
        </a>
        <?php endif; ?>
        <a class="module-card" href="pages/schools.php">
            <div class="icon">🏫</div>
            <h3>المدارس</h3>
            <p>تسجيل بيانات المدارس</p>
        </a>
        <a class="module-card" href="pages/teachers.php">
            <div class="icon">👨‍🏫</div>
            <h3>المعلمون</h3>
            <p>بيانات المعلمين والتخصصات</p>
        </a>
        <a class="module-card" href="pages/students.php">
            <div class="icon">🎒</div>
            <h3>الطلاب</h3>
            <p>تسجيل بيانات الطلاب والطالبات</p>
        </a>
    </div>
</div>

</body>
</html>
