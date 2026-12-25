<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال المدارس</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $school_name     = trim($_POST['school_name']     ?? '');
        $state_id        = (int)($_POST['state_id']        ?? 0);
        $locality_id     = (int)($_POST['locality_id']     ?? 0);
        $unit_id         = (int)($_POST['unit_id']         ?? 0);
        $neighborhood_id = (int)($_POST['neighborhood_id'] ?? 0) ?: null;
        $block_id        = (int)($_POST['block_id']        ?? 0) ?: null;
        $street          = trim($_POST['street']           ?? '');

        if (!$school_name || !$state_id || !$locality_id || !$unit_id)
            throw new Exception('الحقول المطلوبة غير مكتملة');

        $id = saveRecord($pdo, 'schools', compact(
            'school_name','state_id','locality_id','unit_id',
            'neighborhood_id','block_id','street'
        ));
        echo json_encode(['success'=>true,'id'=>$id]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

$states = getOptions($pdo, 'states', 'state_id', 'state_name');

$schools = $pdo->query("
    SELECT sc.school_id, sc.school_name, sc.street,
           st.state_name, l.locality_name, u.unit_name
    FROM schools sc
    JOIN states st   ON sc.state_id    = st.state_id
    JOIN localities l ON sc.locality_id = l.locality_id
    JOIN admin_units u ON sc.unit_id    = u.unit_id
    ORDER BY sc.school_name
")->fetchAll();
?>

<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <a href="../index.php">الرئيسية</a>
    <a href="states.php">الولايات</a>
    <a href="localities.php">المحليات</a>
    <a href="admin_units.php">الوحدات</a>
    <a href="schools.php" class="active">المدارس</a>
    <a href="teachers.php">المعلمون</a>
    <a href="students.php">الطلاب</a>
</nav>

<div class="container">
    <div class="page-title">🏫 إدخال بيانات المدارس</div>

    <div class="card">
        <div class="card-header">➕ إضافة مدرسة جديدة</div>
        <div class="card-body">
            <div id="alert" class="alert"></div>
            <form id="schoolForm" action="schools.php" method="POST" novalidate>
                <div class="form-grid">

                    <div class="form-group full">
                        <label for="school_name">اسم المدرسة <span class="req">*</span></label>
                        <input type="text" id="school_name" name="school_name"
                               placeholder="مثال: مدرسة النيل الأساسية" required maxlength="150">
                    </div>

                    <div class="section-label">📍 الموقع الجغرافي</div>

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
                        <label for="locality_id">المحلية <span class="req">*</span></label>
                        <select id="locality_id" name="locality_id" disabled required>
                            <option value="">-- اختر الولاية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="unit_id">الوحدة الإدارية <span class="req">*</span></label>
                        <select id="unit_id" name="unit_id" disabled required>
                            <option value="">-- اختر المحلية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="neighborhood_id">الحي</label>
                        <select id="neighborhood_id" name="neighborhood_id" disabled>
                            <option value="">-- اختر الوحدة أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="block_id">المربع</label>
                        <select id="block_id" name="block_id" disabled>
                            <option value="">-- اختر الحي أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="street">الشارع</label>
                        <input type="text" id="street" name="street"
                               placeholder="اسم الشارع" maxlength="150">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="reset" class="btn btn-outline">مسح</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ المدرسة</button>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول المدارس -->
    <div class="card" style="margin-top:1.5rem">
        <div class="card-header">📋 المدارس المسجلة (<?= count($schools) ?>)</div>
        <div class="card-body" style="padding:0;overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:.88rem;min-width:600px">
                <thead>
                    <tr style="background:var(--accent)">
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">#</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">اسم المدرسة</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">الولاية</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">المحلية</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">الوحدة</th>
                        <th style="padding:.7rem 1rem;text-align:right;border-bottom:1px solid var(--border)">الشارع</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schools as $sc): ?>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= $sc['school_id'] ?></td>
                        <td style="padding:.65rem 1rem;font-weight:500"><?= htmlspecialchars($sc['school_name']) ?></td>
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= htmlspecialchars($sc['state_name']) ?></td>
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= htmlspecialchars($sc['locality_name']) ?></td>
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= htmlspecialchars($sc['unit_name']) ?></td>
                        <td style="padding:.65rem 1rem;color:var(--muted)"><?= htmlspecialchars($sc['street']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$schools): ?>
                    <tr><td colspan="6" style="text-align:center;padding:1.5rem;color:var(--muted)">لا توجد مدارس مسجلة بعد</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/cascading.js"></script>
<script>
bindLocationCascade({
    stateId:'state_id', localityId:'locality_id',
    unitId:'unit_id', neighborhoodId:'neighborhood_id', blockId:'block_id'
});

document.getElementById('schoolForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('schoolForm', 'alert', 'تم حفظ المدرسة بنجاح');
    setTimeout(() => location.reload(), 1200);
});
</script>
</body>
</html>
