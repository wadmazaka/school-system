<?php
// إنشاء جداول الدخول وأول حساب مدير. تتوقف الصفحة عن العمل بعد إنشاء أول مستخدم.
require_once 'includes/auth.php';

if (hasUsers($pdo)) redirect('login.php');

$error = null;
$username = $fullName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    try {
        if (($_POST['password'] ?? '') !== ($_POST['password2'] ?? ''))
            throw new Exception('كلمتا المرور غير متطابقتين');

        $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/database_login.sql'));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) $pdo->exec($statement);

        createUser($pdo, $username, $fullName, (string)($_POST['password'] ?? ''), 'admin');
        redirect('login.php');
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إعداد النظام</title>
<link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<?php include 'includes/login_hero.php'; ?>

<main class="login-side">
    <form class="login-card" method="POST" action="setup.php">
        <h2>إعداد النظام</h2>
        <p class="sub">أنشئ حساب مدير النظام الأول</p>

        <?php if ($error): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <label for="full_name">الاسم الكامل</label>
        <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($fullName) ?>" required maxlength="150">

        <label for="username">اسم المستخدم</label>
        <input type="text" id="username" name="username" placeholder="مثال: admin"
               value="<?= htmlspecialchars($username) ?>" autocomplete="username" required maxlength="50">

        <label for="password">كلمة المرور (<?= MIN_PASSWORD_LEN ?> أحرف على الأقل)</label>
        <input type="password" id="password" name="password" autocomplete="new-password" required minlength="<?= MIN_PASSWORD_LEN ?>">

        <label for="password2">تأكيد كلمة المرور</label>
        <input type="password" id="password2" name="password2" autocomplete="new-password" required>

        <button type="submit" class="submit">إنشاء الحساب</button>
    </form>
</main>
</body>
</html>
