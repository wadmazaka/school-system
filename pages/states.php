<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال الولايات</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php
require_once '../includes/db.php';

$message = '';
$msgType = '';

// ── معالجة POST ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $name = trim($_POST['state_name'] ?? '');
        if (!$name) throw new Exception('اسم الولاية مطلوب');
        $id = saveRecord($pdo, 'states', ['state_name' => $name]);
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'تم حفظ الولاية بنجاح']);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── جلب الولايات الموجودة ──────────────────
$states = $pdo->query("SELECT * FROM states ORDER BY state_name")->fetchAll();
?>

<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <a href="../index.php">الرئيسية</a>
    <a href="states.php" class="active">الولايات</a>
    <a href="localities.php">المحليات</a>
    <a href="admin_units.php">الوحدات</a>
    <a href="schools.php">المدارس</a>
    <a href="teachers.php">المعلمون</a>
    <a href="students.php">الطلاب</a>
</nav>

<div class="container">
    <div class="page-title">🗺️ إدخال بيانات الولايات</div>

    <div class="card">
        <div class="card-header">➕ إضافة ولاية جديدة</div>
        <div class="card-body">
            <div id="alert" class="alert"></div>
            <form id="stateForm" action="states.php" method="POST" novalidate>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="state_name">اسم الولاية <span class="req">*</span></label>
                        <input type="text" id="state_name" name="state_name"
                               placeholder="مثال: الخرطوم" required maxlength="100">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="reset"  class="btn btn-outline">مسح</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ الولاية</button>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول العرض -->
    <div class="card" style="margin-top:1.5rem">
        <div class="card-header">📋 الولايات المسجلة</div>
        <div class="card-body" style="padding:0">
            <table style="width:100%;border-collapse:collapse;font-size:.9rem" id="statesTable">
                <thead>
                    <tr style="background:var(--accent)">
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">رقم الولاية</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">اسم الولاية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($states as $s): ?>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= $s['state_id'] ?></td>
                        <td style="padding:.65rem 1rem"><?= htmlspecialchars($s['state_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$states): ?>
                    <tr><td colspan="2" style="text-align:center;padding:1.5rem;color:var(--muted)">لا توجد ولايات مسجلة بعد</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/cascading.js"></script>
<script>
document.getElementById('stateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    await submitForm('stateForm', 'alert', 'تم حفظ الولاية بنجاح');

    // تحديث الجدول بدون إعادة تحميل الصفحة
    const res  = await fetch('states.php');
    const html = await res.text();
    const parser = new DOMParser();
    const doc    = parser.parseFromString(html, 'text/html');
    document.getElementById('statesTable').innerHTML =
        doc.getElementById('statesTable').innerHTML;
});
</script>
</body>
</html>
