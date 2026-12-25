<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>الوحدات الإدارية</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    try {
        $type = $_POST['type'] ?? '';

        if ($type === 'unit') {
            $state_id    = (int)($_POST['state_id']    ?? 0);
            $locality_id = (int)($_POST['locality_id'] ?? 0);
            $unit_name   = trim($_POST['unit_name']    ?? '');
            if (!$state_id || !$locality_id || !$unit_name) throw new Exception('جميع الحقول مطلوبة');
            $id = saveRecord($pdo, 'admin_units', compact('state_id','locality_id','unit_name'));
            echo json_encode(['success'=>true,'id'=>$id]);

        } elseif ($type === 'neighborhood') {
            $state_id         = (int)($_POST['state_id']         ?? 0);
            $locality_id      = (int)($_POST['locality_id']      ?? 0);
            $unit_id          = (int)($_POST['unit_id']          ?? 0);
            $neighborhood_name= trim($_POST['neighborhood_name'] ?? '');
            if (!$state_id || !$locality_id || !$unit_id || !$neighborhood_name) throw new Exception('جميع الحقول مطلوبة');
            $id = saveRecord($pdo, 'neighborhoods', compact('state_id','locality_id','unit_id','neighborhood_name'));
            echo json_encode(['success'=>true,'id'=>$id]);

        } elseif ($type === 'block') {
            $state_id        = (int)($_POST['state_id']        ?? 0);
            $locality_id     = (int)($_POST['locality_id']     ?? 0);
            $unit_id         = (int)($_POST['unit_id']         ?? 0);
            $neighborhood_id = (int)($_POST['neighborhood_id'] ?? 0);
            $block_name      = trim($_POST['block_name']       ?? '');
            $street_name     = trim($_POST['street_name']      ?? '');
            if (!$state_id || !$locality_id || !$unit_id || !$neighborhood_id || !$block_name)
                throw new Exception('جميع الحقول المطلوبة يجب ملؤها');
            $id = saveRecord($pdo, 'blocks', compact('state_id','locality_id','unit_id','neighborhood_id','block_name','street_name'));
            echo json_encode(['success'=>true,'id'=>$id]);

        } else {
            throw new Exception('نوع غير معروف');
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    }
    exit;
}

$states = getOptions($pdo, 'states', 'state_id', 'state_name');
?>

<nav>
    <span class="brand">📚 نظام البيانات المدرسية</span>
    <a href="../index.php">الرئيسية</a>
    <a href="states.php">الولايات</a>
    <a href="localities.php">المحليات</a>
    <a href="admin_units.php" class="active">الوحدات</a>
    <a href="schools.php">المدارس</a>
    <a href="teachers.php">المعلمون</a>
    <a href="students.php">الطلاب</a>
</nav>

<div class="container">
    <div class="page-title">📍 الوحدات الإدارية والأحياء والمربعات</div>

    <!-- تبويبات -->
    <div style="display:flex;gap:.5rem;margin-bottom:1.25rem;flex-wrap:wrap">
        <button class="btn btn-primary tab-btn active" data-tab="unit">الوحدة الإدارية</button>
        <button class="btn btn-outline tab-btn" data-tab="neighborhood">الحي</button>
        <button class="btn btn-outline tab-btn" data-tab="block">المربع</button>
    </div>

    <!-- ── نموذج الوحدة الإدارية ── -->
    <div class="card tab-panel" id="tab-unit">
        <div class="card-header">➕ إضافة وحدة إدارية</div>
        <div class="card-body">
            <div id="alert-unit" class="alert"></div>
            <form id="unitForm" action="admin_units.php" method="POST" novalidate>
                <input type="hidden" name="type" value="unit">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="u_state_id">الولاية <span class="req">*</span></label>
                        <select id="u_state_id" name="state_id" required>
                            <option value="">-- اختر الولاية --</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s['state_id'] ?>"><?= htmlspecialchars($s['state_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="u_locality_id">المحلية <span class="req">*</span></label>
                        <select id="u_locality_id" name="locality_id" disabled required>
                            <option value="">-- اختر الولاية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label for="u_unit_name">اسم الوحدة الإدارية <span class="req">*</span></label>
                        <input type="text" id="u_unit_name" name="unit_name"
                               placeholder="مثال: وحدة شمال كرري" required maxlength="100">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="reset" class="btn btn-outline">مسح</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ الوحدة</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── نموذج الحي ── -->
    <div class="card tab-panel" id="tab-neighborhood" style="display:none">
        <div class="card-header">➕ إضافة حي</div>
        <div class="card-body">
            <div id="alert-neighborhood" class="alert"></div>
            <form id="neighborhoodForm" action="admin_units.php" method="POST" novalidate>
                <input type="hidden" name="type" value="neighborhood">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="n_state_id">الولاية <span class="req">*</span></label>
                        <select id="n_state_id" name="state_id" required>
                            <option value="">-- اختر الولاية --</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s['state_id'] ?>"><?= htmlspecialchars($s['state_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="n_locality_id">المحلية <span class="req">*</span></label>
                        <select id="n_locality_id" name="locality_id" disabled required>
                            <option value="">-- اختر الولاية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="n_unit_id">الوحدة الإدارية <span class="req">*</span></label>
                        <select id="n_unit_id" name="unit_id" disabled required>
                            <option value="">-- اختر المحلية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="n_neighborhood_name">اسم الحي <span class="req">*</span></label>
                        <input type="text" id="n_neighborhood_name" name="neighborhood_name"
                               placeholder="مثال: حي النيل" required maxlength="100">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="reset" class="btn btn-outline">مسح</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ الحي</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── نموذج المربع ── -->
    <div class="card tab-panel" id="tab-block" style="display:none">
        <div class="card-header">➕ إضافة مربع</div>
        <div class="card-body">
            <div id="alert-block" class="alert"></div>
            <form id="blockForm" action="admin_units.php" method="POST" novalidate>
                <input type="hidden" name="type" value="block">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="b_state_id">الولاية <span class="req">*</span></label>
                        <select id="b_state_id" name="state_id" required>
                            <option value="">-- اختر الولاية --</option>
                            <?php foreach ($states as $s): ?>
                            <option value="<?= $s['state_id'] ?>"><?= htmlspecialchars($s['state_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="b_locality_id">المحلية <span class="req">*</span></label>
                        <select id="b_locality_id" name="locality_id" disabled required>
                            <option value="">-- اختر الولاية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="b_unit_id">الوحدة الإدارية <span class="req">*</span></label>
                        <select id="b_unit_id" name="unit_id" disabled required>
                            <option value="">-- اختر المحلية أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="b_neighborhood_id">الحي <span class="req">*</span></label>
                        <select id="b_neighborhood_id" name="neighborhood_id" disabled required>
                            <option value="">-- اختر الوحدة أولاً --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="b_block_name">اسم المربع <span class="req">*</span></label>
                        <input type="text" id="b_block_name" name="block_name"
                               placeholder="مثال: مربع 7" required maxlength="100">
                    </div>
                    <div class="form-group">
                        <label for="b_street_name">اسم الشارع</label>
                        <input type="text" id="b_street_name" name="street_name"
                               placeholder="مثال: شارع النيل" maxlength="150">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="reset" class="btn btn-outline">مسح</button>
                    <button type="submit" class="btn btn-primary">💾 حفظ المربع</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../assets/js/cascading.js"></script>
<script>
// ── تبويبات ──
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.className = 'btn btn-outline tab-btn');
        document.querySelectorAll('.tab-panel').forEach(p => p.style.display = 'none');
        btn.className = 'btn btn-primary tab-btn active';
        document.getElementById('tab-' + btn.dataset.tab).style.display = '';
    });
});

// ── سلاسل القوائم ──
bindLocationCascade({
    stateId: 'u_state_id', localityId: 'u_locality_id',
    unitId: null, neighborhoodId: null, blockId: null
});

bindLocationCascade({
    stateId: 'n_state_id', localityId: 'n_locality_id',
    unitId: 'n_unit_id', neighborhoodId: null, blockId: null
});

bindLocationCascade({
    stateId: 'b_state_id', localityId: 'b_locality_id',
    unitId: 'b_unit_id', neighborhoodId: 'b_neighborhood_id', blockId: null
});

// ── إرسال النماذج ──
document.getElementById('unitForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('unitForm', 'alert-unit', 'تم حفظ الوحدة الإدارية');
});
document.getElementById('neighborhoodForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('neighborhoodForm', 'alert-neighborhood', 'تم حفظ الحي بنجاح');
});
document.getElementById('blockForm').addEventListener('submit', async e => {
    e.preventDefault();
    await submitForm('blockForm', 'alert-block', 'تم حفظ المربع بنجاح');
});
</script>
</body>
</html>
