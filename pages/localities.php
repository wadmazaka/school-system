<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال المحليات</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $state_id       = (int)($_POST['state_id'] ?? 0);
        $locality_name  = trim($_POST['locality_name'] ?? '');
        if (!$state_id || !$locality_name) throw new Exception('جميع الحقول المطلوبة يجب ملؤها');
        $id = saveRecord($pdo, 'localities', compact('state_id', 'locality_name'));
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

$states = getOptions($pdo, 'states', 'state_id', 'state_name');
$localities = $pdo->query("
    SELECT l.locality_id, l.locality_name, s.state_name
    FROM localities l JOIN states s ON l.state_id = s.state_id
    ORDER BY s.state_name, l.locality_name
")->fetchAll();
?>

<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <a href="../index.php">الرئيسية</a>
    <a href="states.php">الولايات</a>
    <a href="localities.php" class="active">المحليات</a>
    <a href="admin_units.php">الوحدات</a>
    <a href="schools.php">المدارس</a>
    <a href="teachers.php">المعلمون</a>
    <a href="students.php">الطلاب</a>
</nav>

<div class="container">
    <div class="page-title">🏘️ إدخال بيانات المحليات</div>

    <div class="card">
        <div class="card-header">➕ إضافة محلية جديدة</div>
        <div class="card-body">
            <div id="alert" class="alert"></div>
            <form id="localityForm" action="localities.php" method="POST" novalidate>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="state_id">الولاية <span class="req">*</span></label>
                        <select id="state_id" name="state_id" required>
                            <option value="">-- اختر الولاية --</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s['state_id'] ?>"><?= htmlspecialchars($s['state_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="locality_name">اسم المحلية <span class="req">*</span></label>
                        <input type="text" id="locality_name" name="locality_name"
                               placeholder="مثال: محلية كرري" required maxlength="100">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="reset"  class="btn btn-outline">مسح</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ المحلية</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top:1.5rem">
        <div class="card-header">📋 المحليات المسجلة</div>
        <div class="card-body" style="padding:0">
            <table style="width:100%;border-collapse:collapse;font-size:.9rem" id="localitiesTable">
                <thead>
                    <tr style="background:var(--accent)">
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">#</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">الولاية</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">اسم المحلية</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($localities as $l): ?>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= $l['locality_id'] ?></td>
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= htmlspecialchars($l['state_name']) ?></td>
                        <td style="padding:.65rem 1rem"><?= htmlspecialchars($l['locality_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$localities): ?>
                    <tr><td colspan="3" style="text-align:center;padding:1.5rem;color:var(--muted)">لا توجد محليات مسجلة بعد</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/cascading.js"></script>
<script>
document.getElementById('localityForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    await submitForm('localityForm', 'alert', 'تم حفظ المحلية بنجاح');
    location.reload();
});
</script>
</body>
</html>
