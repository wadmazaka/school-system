<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال الطلاب</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $student_name    = trim($_POST['student_name']    ?? '');
        $class           = trim($_POST['class']           ?? '');
        $specialization  = trim($_POST['specialization']  ?? '');
        $phone           = trim($_POST['phone']           ?? '');
        $state_id        = (int)($_POST['state_id']        ?? 0);
        $locality_id     = (int)($_POST['locality_id']     ?? 0);
        $unit_id         = (int)($_POST['unit_id']         ?? 0);
        $neighborhood_id = (int)($_POST['neighborhood_id'] ?? 0) ?: null;
        $block_id        = (int)($_POST['block_id']        ?? 0) ?: null;
        $street          = trim($_POST['street']           ?? '');
        $school_id       = (int)($_POST['school_id']       ?? 0) ?: null;

        if (!$student_name || !$state_id || !$locality_id || !$unit_id)
            throw new Exception('يرجى ملء جميع الحقول الإلزامية');

        $id = saveRecord($pdo, 'students', compact(
            'student_name','class','specialization','phone',
            'state_id','locality_id','unit_id','neighborhood_id','block_id',
            'street','school_id'
        ));
        echo json_encode(['success'=>true,'id'=>$id]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

$states  = getOptions($pdo, 'states',  'state_id',  'state_name');
$schools = getOptions($pdo, 'schools', 'school_id', 'school_name');

$students = $pdo->query("
    SELECT s.student_id, s.student_name, s.class, s.specialization, s.phone,
           st.state_name, l.locality_name, sc.school_name
    FROM students s
    JOIN states st       ON s.state_id    = st.state_id
    JOIN localities l    ON s.locality_id = l.locality_id
    LEFT JOIN schools sc ON s.school_id   = sc.school_id
    ORDER BY s.student_name
    LIMIT 100
")->fetchAll();

$classes = [
    'أول ابتدائي','ثاني ابتدائي','ثالث ابتدائي','رابع ابتدائي','خامس ابتدائي','سادس ابتدائي',
    'أول إعدادي','ثاني إعدادي','ثالث إعدادي',
    'أول ثانوي','ثاني ثانوي','ثالث ثانوي'
];
$specializations = ['علمي','أدبي','تجاري','زراعي','صناعي','عام'];
?>

<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <a href="../index.php">الرئيسية</a>
    <a href="states.php">الولايات</a>
    <a href="localities.php">المحليات</a>
    <a href="admin_units.php">الوحدات</a>
    <a href="schools.php">المدارس</a>
    <a href="teachers.php">المعلمون</a>
    <a href="students.php" class="active">الطلاب</a>
</nav>

<div class="container">
    <div class="page-title">🎒 إدخال بيانات الطلاب والطالبات</div>

    <div class="card">
        <div class="card-header">➕ تسجيل طالب / طالبة جديد</div>
        <div class="card-body">
            <div id="alert" class="alert"></div>
            <form id="studentForm" action="students.php" method="POST" novalidate>
                <div class="form-grid">

                    <!-- البيانات الأساسية -->
                    <div class="section-label">📝 البيانات الأساسية</div>

                    <div class="form-group">
                        <label for="student_name">اسم الطالب/الطالبة <span class="req">*</span></label>
                        <input type="text" id="student_name" name="student_name"
                               placeholder="الاسم الكامل" required maxlength="150">
                    </div>
                    <div class="form-group">
                        <label for="class">الصف</label>
                        <select id="class" name="class">
                            <option value="">-- اختر الصف --</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?= $c ?>"><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="specialization">التخصص</label>
                        <select id="specialization" name="specialization">
                            <option value="">-- اختر التخصص --</option>
                            <?php foreach ($specializations as $sp): ?>
                            <option value="<?= $sp ?>"><?= $sp ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="phone">رقم الجوال</label>
                        <input type="tel" id="phone" name="phone"
                               placeholder="مثال: 0912345678" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="school_id">المدرسة</label>
                        <select id="school_id" name="school_id">
                            <option value="">-- اختر المدرسة --</option>
                            <?php foreach ($schools as $sc): ?>
                            <option value="<?= $sc['school_id'] ?>"><?= htmlspecialchars($sc['school_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- عنوان السكن -->
                    <div class="section-label">🏠 عنوان السكن</div>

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
                    <button type="submit" class="btn btn-primary">💾 حفظ بيانات الطالب</button>
                </div>
            </form>
        </div>
    </div>

    <!-- البحث -->
    <div style="margin:1.5rem 0 .75rem;display:flex;align-items:center;gap:.75rem">
        <input type="text" id="searchInput" placeholder="🔍 بحث باسم الطالب أو المدرسة..."
               style="flex:1;padding:.55rem .85rem;border:1px solid var(--border);border-radius:6px;font-size:.9rem">
    </div>

    <!-- جدول الطلاب -->
    <div class="card">
        <div class="card-header">📋 الطلاب المسجلون (<span id="count"><?= count($students) ?></span>)</div>
        <div class="card-body" style="padding:0;overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:.85rem;min-width:700px" id="studentsTable">
                <thead>
                    <tr style="background:var(--accent)">
                        <?php foreach(['رقم','الاسم','الصف','التخصص','المدرسة','الولاية','الجوال'] as $h): ?>
                        <th style="padding:.65rem .85rem;text-align:right;border-bottom:1px solid var(--border);white-space:nowrap"><?= $h ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody id="studentsBody">
                    <?php foreach ($students as $st): ?>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= $st['student_id'] ?></td>
                        <td style="padding:.6rem .85rem;font-weight:500"><?= htmlspecialchars($st['student_name']) ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($st['class'] ?? '—') ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($st['specialization'] ?? '—') ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($st['school_name'] ?? '—') ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($st['state_name']) ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($st['phone'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$students): ?>
                    <tr id="emptyRow"><td colspan="7" style="text-align:center;padding:1.5rem;color:var(--muted)">لا يوجد طلاب مسجلون بعد</td></tr>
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

document.getElementById('studentForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('studentForm', 'alert', 'تم حفظ بيانات الطالب بنجاح');
    setTimeout(() => location.reload(), 1200);
});

// بحث فوري في الجدول
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    const rows = document.querySelectorAll('#studentsBody tr');
    let visible = 0;
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const show = !q || text.includes(q);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('count').textContent = visible;
});
</script>
</body>
</html>
