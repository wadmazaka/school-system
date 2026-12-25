<?php
require_once 'includes/auth.php';

if (!hasUsers($pdo)) redirect('setup.php');
if (currentUser($pdo)) redirect('index.php');

$error    = null;
$username = '';
$role     = 'data_entry';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role     = (string)($_POST['role'] ?? '');
    $error = $username === '' || $password === ''
        ? 'يرجى إدخال اسم المستخدم وكلمة المرور.'
        : attemptLogin($pdo, $username, $password, $role, isset($_POST['remember']));
    if (!$error) redirect('index.php');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تسجيل الدخول</title>
<link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<?php include 'includes/login_hero.php'; ?>

<main class="login-side">
    <form class="login-card" method="POST" action="login.php">
        <h2>تسجيل الدخول</h2>
        <p class="sub">أدخل اسم المستخدم وكلمة المرور للدخول إلى النظام</p>

        <?php if ($error): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <label for="username">اسم المستخدم</label>
        <input type="text" id="username" name="username" placeholder="مثال: user01"
               value="<?= htmlspecialchars($username) ?>" autocomplete="username" required maxlength="50">

        <label for="password">كلمة المرور</label>
        <input type="password" id="password" name="password" placeholder="••••••••"
               autocomplete="current-password" required>

        <label for="role">نوع الصلاحية</label>
        <select id="role" name="role">
            <?php foreach (ROLES as $value => $label): ?>
            <option value="<?= $value ?>"<?= $value === $role ? ' selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>

        <div class="options">
            <label class="remember"><input type="checkbox" name="remember" value="1"> تذكرني</label>
            <button type="button" class="forgot" aria-expanded="false" aria-controls="forgotHelp">نسيت كلمة المرور؟</button>
        </div>
        <p id="forgotHelp" class="forgot-help" hidden>تواصل مع مدير النظام لإعادة تعيين كلمة المرور.</p>

        <button type="submit" class="submit">دخول</button>

        <div class="notice">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <span>الدخول مقصور على المستخدمين المصرّح لهم، وتُسجَّل جميع العمليات.</span>
        </div>
    </form>
</main>

<script>
document.querySelector('.forgot').addEventListener('click', function () {
    const help = document.getElementById('forgotHelp');
    help.hidden = !help.hidden;
    this.setAttribute('aria-expanded', String(!help.hidden));
});
</script>
</body>
</html>
