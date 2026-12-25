<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال المعلمين</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $teacher_name     = trim($_POST['teacher_name']     ?? '');
        $specialization   = trim($_POST['specialization']   ?? '');
        $job_grade        = trim($_POST['job_grade']        ?? '');
        $appointment_date = trim($_POST['appointment_date'] ?? '') ?: null;
        $state_id         = (int)($_POST['state_id']         ?? 0);
        $locality_id      = (int)($_POST['locality_id']      ?? 0);
        $unit_id          = (int)($_POST['unit_id']          ?? 0);
        $neighborhood_id  = (int)($_POST['neighborhood_id']  ?? 0) ?: null;
        $block_id         = (int)($_POST['block_id']         ?? 0) ?: null;
        $street           = trim($_POST['street']            ?? '');
        $school_id        = (int)($_POST['school_id']        ?? 0) ?: null;
        $phone            = trim($_POST['phone']             ?? '');

        if (!$teacher_name || !$state_id || !$locality_id || !$unit_id)
            throw new Exception('يرجى ملء جميع الحقول الإلزامية');

        $id = saveRecord($pdo, 'teachers', compact(
            'teacher_name','specialization','job_grade','appointment_date',
            'state_id','locality_id','unit_id','neighborhood_id','block_id',
            'street','school_id','phone'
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

$teachers = $pdo->query("
    SELECT t.teacher_id, t.teacher_name, t.specialization, t.job_grade,
           t.appointment_date, t.phone,
           st.state_name, l.locality_name, u.unit_name,
           sc.school_name
    FROM teachers t
    JOIN states st       ON t.state_id    = st.state_id
    JOIN localities l    ON t.locality_id = l.locality_id
    JOIN admin_units u   ON t.unit_id     = u.unit_id
    LEFT JOIN schools sc ON t.school_id   = sc.school_id
    ORDER BY t.teacher_name
    LIMIT 50
")->fetchAll();

$specializations = ['رياضيات','علوم','لغة عربية','لغة إنجليزية','تاريخ','جغرافيا','تربية إسلامية','حاسوب','تربية بدنية','فنون','موسيقى','أخرى'];
$grades = ['مدرس','مدرس أول','مدرس رئيسي','وكيل مدير','مدير مدرسة'];
?>

<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <a href="../index.php">الرئيسية</a>
    <a href="states.php">الولايات</a>
    <a href="localities.php">المحليات</a>
    <a href="admin_units.php">الوحدات</a>
    <a href="schools.php">المدارس</a>
    <a href="teachers.php" class="active">المعلمون</a>
    <a href="students.php">الطلاب</a>
</nav>

<div class="container">
    <div class="page-title">👨‍🏫 إدخال بيانات المعلمين</div>

    <div class="card">
        <div class="card-header">➕ إضافة معلم جديد</div>
        <div class="card-body">
            <div id="alert" class="alert"></div>
            <form id="teacherForm" action="teachers.php" method="POST" novalidate>
                <div class="form-grid">

                    <!-- البيانات الشخصية -->
                    <div class="section-label">👤 البيانات الشخصية</div>

                    <div class="form-group">
                        <label for="teacher_name">اسم المعلم <span class="req">*</span></label>
                        <input type="text" id="teacher_name" name="teacher_name"
                               placeholder="الاسم الكامل" required maxlength="150">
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
                        <label for="job_grade">الدرجة الوظيفية</label>
                        <select id="job_grade" name="job_grade">
                            <option value="">-- اختر الدرجة --</option>
                            <?php foreach ($grades as $g): ?>
                            <option value="<?= $g ?>"><?= $g ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="appointment_date">تاريخ التعيين</label>
                        <input type="date" id="appointment_date" name="appointment_date">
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
                    <button type="submit" class="btn btn-primary">💾 حفظ بيانات المعلم</button>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول المعلمين -->
    <div class="card" style="margin-top:1.5rem">
        <div class="card-header">📋 المعلمون المسجلون (<?= count($teachers) ?>)</div>
        <div class="card-body" style="padding:0;overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:.85rem;min-width:750px">
                <thead>
                    <tr style="background:var(--accent)">
                        <?php foreach(['رقم','الاسم','التخصص','الدرجة','تاريخ التعيين','المدرسة','الولاية','الجوال'] as $h): ?>
                        <th style="padding:.65rem .85rem;text-align:right;border-bottom:1px solid var(--border);white-space:nowrap"><?= $h ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teachers as $t): ?>
                    <tr style="border-bottom:1px solid var(--border)">
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= $t['teacher_id'] ?></td>
                        <td style="padding:.6rem .85rem;font-weight:500"><?= htmlspecialchars($t['teacher_name']) ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($t['specialization'] ?? '—') ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($t['job_grade'] ?? '—') ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= $t['appointment_date'] ? date('Y/m/d', strtotime($t['appointment_date'])) : '—' ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($t['school_name'] ?? '—') ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($t['state_name']) ?></td>
                        <td style="padding:.6rem .85rem;color:var(--muted)"><?= htmlspecialchars($t['phone'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$teachers): ?>
                    <tr><td colspan="8" style="text-align:center;padding:1.5rem;color:var(--muted)">لا يوجد معلمون مسجلون بعد</td></tr>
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

document.getElementById('teacherForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('teacherForm', 'alert', 'تم حفظ بيانات المعلم بنجاح');
    setTimeout(() => location.reload(), 1200);
});
</script>
</body>
</html>
