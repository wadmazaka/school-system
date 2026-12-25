<?php
require_once '../includes/auth.php';
$user = requireLogin('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $op     = $_POST['op'] ?? '';
        $id     = (int)($_POST['user_id'] ?? 0);

        if ($op === 'create') {
            createUser($pdo, trim((string)($_POST['username'] ?? '')), trim((string)($_POST['full_name'] ?? '')),
                (string)($_POST['password'] ?? ''), (string)($_POST['role'] ?? ''));

        } elseif ($op === 'toggle' && $id) {
            // منع المدير من إيقاف نفسه يضمن بقاء مدير واحد فعّال على الأقل
            if ($id === (int)$user['user_id']) throw new Exception('لا يمكنك إيقاف حسابك');
            $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE user_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$id]);
            logActivity($pdo, 'user_toggle', "users #$id");

        } elseif ($op === 'password' && $id) {
            $hash = hashPassword((string)($_POST['password'] ?? ''));
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([$hash, $id]);
            $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$id]);
            logActivity($pdo, 'password_reset', "users #$id");
            // أبقِ جلسة المدير الحالية إن غيّر كلمة مروره
            if ($id === (int)$user['user_id']) startUserSession(['password_hash' => $hash] + $user);

        } else {
            throw new Exception('عملية غير معروفة');
        }
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

$users = $pdo->query('SELECT user_id, username, full_name, role, is_active FROM users ORDER BY username')->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>المستخدمون</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include '../includes/nav.php'; ?>

<div class="container">
    <div class="page-title">👤 المستخدمون والصلاحيات</div>
    <div id="alert" class="alert"></div>

    <div class="card">
        <div class="card-header">➕ إضافة مستخدم</div>
        <div class="card-body">
            <form id="userForm" action="users.php" method="POST" novalidate>
                <input type="hidden" name="op" value="create">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="full_name">الاسم الكامل <span class="req">*</span></label>
                        <input type="text" id="full_name" name="full_name" required maxlength="150">
                    </div>
                    <div class="form-group">
                        <label for="username">اسم المستخدم <span class="req">*</span></label>
                        <input type="text" id="username" name="username" placeholder="مثال: user01"
                               pattern="[A-Za-z0-9._\-]{3,50}" autocomplete="off" required maxlength="50">
                    </div>
                    <div class="form-group">
                        <label for="password">كلمة المرور <span class="req">*</span></label>
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               required minlength="<?= MIN_PASSWORD_LEN ?>">
                    </div>
                    <div class="form-group">
                        <label for="role">نوع الصلاحية <span class="req">*</span></label>
                        <select id="role" name="role" required>
                            <?php foreach (ROLES as $value => $label): ?>
                            <option value="<?= $value ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">💾 حفظ المستخدم</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card" id="list" style="margin-top:1.5rem">
        <div class="card-header">📋 المستخدمون المسجلون</div>
        <div class="card-body" style="padding:0;overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:.9rem;min-width:640px">
                <thead>
                    <tr style="background:var(--accent)">
                        <?php foreach (['اسم المستخدم', 'الاسم الكامل', 'الصلاحية', 'الحالة', ''] as $h): ?>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)"><?= $h ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:.65rem 1rem"><?= htmlspecialchars($u['username']) ?></td>
                        <td style="padding:.65rem 1rem"><?= htmlspecialchars($u['full_name']) ?></td>
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= ROLES[$u['role']] ?></td>
                        <td style="padding:.65rem 1rem;color:var(--<?= $u['is_active'] ? 'success' : 'danger' ?>)"><?= $u['is_active'] ? 'فعّال' : 'موقوف' ?></td>
                        <td style="padding:.65rem 1rem;white-space:nowrap">
                            <button type="button" class="btn btn-outline btn-sm" data-action="password" data-id="<?= $u['user_id'] ?>">تغيير كلمة المرور</button>
                            <?php if ($u['user_id'] != $user['user_id']): ?>
                            <button type="button" class="btn btn-outline btn-sm" data-action="toggle" data-id="<?= $u['user_id'] ?>"><?= $u['is_active'] ? 'إيقاف' : 'تفعيل' ?></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<dialog id="pwDialog">
    <form id="pwForm" class="form-group">
        <label for="newPassword">كلمة المرور الجديدة</label>
        <input type="password" id="newPassword" autocomplete="new-password" required minlength="<?= MIN_PASSWORD_LEN ?>">
        <div class="btn-row">
            <button type="button" class="btn btn-outline" id="pwCancel">إلغاء</button>
            <button type="submit" class="btn btn-primary">حفظ</button>
        </div>
    </form>
</dialog>

<script src="../assets/js/cascading.js"></script>
<script>
async function userAction(fields) {
    const body = new FormData();
    Object.entries(fields).forEach(([k, v]) => body.append(k, v));
    try {
        const json = await (await fetch('users.php', { method: 'POST', body })).json();
        if (!json.success) throw new Error(json.message);
        showAlert('alert', 'success', 'تم الحفظ بنجاح');
        setTimeout(() => location.reload(), 800);
    } catch (e) {
        showAlert('alert', 'danger', e.message);
    }
}

const dialog = document.getElementById('pwDialog');
const newPassword = document.getElementById('newPassword');
let targetId = null;

document.querySelectorAll('[data-action]').forEach(btn => btn.addEventListener('click', () => {
    if (btn.dataset.action === 'toggle') return userAction({ op: 'toggle', user_id: btn.dataset.id });
    targetId = btn.dataset.id;
    newPassword.value = '';
    dialog.showModal();
}));
document.getElementById('pwCancel').addEventListener('click', () => dialog.close());
document.getElementById('pwForm').addEventListener('submit', e => {
    e.preventDefault();
    dialog.close();
    userAction({ op: 'password', user_id: targetId, password: newPassword.value });
});

document.getElementById('userForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('userForm', 'alert', 'تم حفظ المستخدم بنجاح');
    if (document.getElementById('alert').classList.contains('alert-success'))
        setTimeout(() => location.reload(), 1200);
});
</script>
</body>
</html>
