<?php
require_once '../includes/auth.php';
require_once '../includes/geo.php';
require_once '../includes/records.php';
$user = requireLogin();
upgradeGeoTables($pdo);

// المواد التي تظهر في «تغطية التخصصات»، ثم تخصصات أخرى
const SUBJECTS       = ['الرياضيات', 'اللغة العربية', 'اللغة الإنجليزية', 'التربية الإسلامية', 'الفيزياء', 'الكيمياء', 'الأحياء', 'الجغرافيا', 'التاريخ', 'الحاسوب'];
const OTHER_SUBJECTS = ['الفنون', 'التربية البدنية', 'أخرى'];
const TEACHER_LISTS  = [
    'specialization' => ['التخصص', 'اختر التخصص', [...SUBJECTS, ...OTHER_SUBJECTS]],
    'qualification'  => ['المؤهل', 'اختر المؤهل', ['بكالوريوس تربية', 'بكالوريوس', 'دبلوم', 'دبلوم عالٍ', 'ماجستير', 'دكتوراه']],
    'job_grade'      => ['الدرجة الوظيفية', 'الدرجة', ['مدرس', 'مدرس أول', 'مدرس رئيسي', 'وكيل مدير', 'مدير مدرسة']],
];
const GENDERS = ['male' => 'ذكر', 'female' => 'أنثى'];

function requireSchool(PDO $pdo, int $schoolId): int {
    if (!$schoolId || !findRecord($pdo, 'schools', 'school_id', $schoolId)) throw new Exception('اختر المدرسة');
    return $schoolId;
}

function saveTeacher(PDO $pdo, int $id, array $input): int {
    $input = array_filter($input, 'is_string');
    $old   = $id ? findRecord($pdo, 'teachers', 'teacher_id', $id) : null;
    if ($id && !$old) throw new Exception('السجل غير موجود');

    $data = ['school_id' => requireSchool($pdo, (int)($input['school_id'] ?? 0))];

    $data['employee_no'] = westernDigits($input['employee_no'] ?? '');
    if ($data['employee_no'] === '') throw new Exception('أدخل الرقم الوظيفي');
    if (!preg_match('/^[0-9A-Za-z\/-]{1,20}$/', $data['employee_no'])) throw new Exception('الرقم الوظيفي غير صحيح');

    $data['teacher_name'] = trim($input['teacher_name'] ?? '');
    if ($data['teacher_name'] === '') throw new Exception('أدخل اسم المعلم');
    if (mb_strlen($data['teacher_name']) > 150) throw new Exception('الاسم أطول من 150 حرفًا');

    foreach (TEACHER_LISTS as $field => [$label, , $options]) {
        $value = $input[$field] ?? '';
        // القيم القديمة خارج القائمة تبقى مقبولة لسجلها
        if ($value !== '' && !in_array($value, $options, true) && $value !== ($old[$field] ?? null)) throw new Exception("$label غير صحيح");
        $data[$field] = $value === '' ? null : $value;
    }
    $gender = $input['gender'] ?? '';
    if ($gender !== '' && !isset(GENDERS[$gender])) throw new Exception('النوع غير صحيح');
    $data['gender'] = $gender ?: null;

    $date = $input['appointment_date'] ?? '';
    if ($date !== '') {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $parsed->format('Y') < 1940) throw new Exception('تاريخ التعيين غير صحيح');
    }
    $data['appointment_date'] = $date ?: null;
    $data['phone'] = parsePhone($input['phone'] ?? '', 'رقم الجوال');

    // السكن من أدق مستوى تم اختياره
    $home = array_fill_keys(array_map(fn($l) => "{$l}_id", array_keys(LEVELS)), null);
    foreach (['street', 'block', 'neighborhood'] as $level) {
        if ($levelId = (int)($input["{$level}_id"] ?? 0)) {
            $home = locationOf($pdo, $level, $levelId) + $home;
            break;
        }
    }
    // سجل قديم كان سكنه محددًا حتى الوحدة فقط: لا نمسحه
    if (!$home['neighborhood_id'] && $old && !$old['neighborhood_id']) unset($home['state_id'], $home['locality_id'], $home['unit_id']);
    $data += $home;

    try {
        if (!$id) return saveRecord($pdo, 'teachers', $data);
        saveRecord($pdo, 'teachers', $data, $id, 'teacher_id');
        return $id;
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) throw new Exception('الرقم الوظيفي مسجَّل لمعلم آخر');
        throw $e;
    }
}

function transferTeacher(PDO $pdo, int $id, int $schoolId): void {
    $teacher = findRecord($pdo, 'teachers', 'teacher_id', $id) ?? throw new Exception('السجل غير موجود');
    requireSchool($pdo, $schoolId);
    if ((int)$teacher['school_id'] === $schoolId) throw new Exception('المعلم يعمل في هذه المدرسة بالفعل');
    $pdo->prepare('UPDATE teachers SET school_id = ? WHERE teacher_id = ?')->execute([$schoolId, $id]);
    logActivity($pdo, 'transfer', "teachers #$id: schools #" . ($teacher['school_id'] ?? '-') . " > #$schoolId");
}

/** لوحة معلمي المدرسة؛ بدون مدرسة تعرض من لم تُحدَّد مدرستهم */
function renderPanel(PDO $pdo, ?array $school, int $currentId = 0): void {
    $stmt = $pdo->prepare('SELECT teacher_id, employee_no, teacher_name, specialization FROM teachers
                           WHERE school_id <=> ? ORDER BY teacher_name LIMIT 300');
    $stmt->execute([$school['school_id'] ?? null]);
    $teachers = $stmt->fetchAll();
    $counts   = array_count_values(array_filter(array_column($teachers, 'specialization')));
    $most     = max([1, ...array_map(fn($s) => $counts[$s] ?? 0, SUBJECTS)]);
    ?>
    <div class="panel-top">
        <h2><?= $school || !$teachers ? 'معلمو المدرسة المختارة' : 'معلمون بلا مدرسة' ?></h2>
        <p><?= $school ? htmlspecialchars($school['school_name']) . ' · العدد: ' . count($teachers)
            : ($teachers ? 'اضغط على الاسم لتحديد مدرسته' : 'اختر المدرسة لعرض معلميها') ?></p>
    </div>
    <?php if ($school || $teachers): ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>الرقم</th><th>الاسم</th><th>التخصص</th></tr></thead>
            <tbody>
                <?php foreach ($teachers as $t): ?>
                <tr<?= (int)$t['teacher_id'] === $currentId ? ' class="selected"' : '' ?>>
                    <td><?= htmlspecialchars($t['employee_no'] ?? '—') ?></td>
                    <td><a href="teachers.php?id=<?= $t['teacher_id'] ?>"><?= htmlspecialchars($t['teacher_name']) ?></a></td>
                    <td><?= htmlspecialchars($t['specialization'] ?: '—') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$teachers): ?><tr><td colspan="3" class="empty">لا يوجد معلمون في هذه المدرسة بعد</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php if ($school): ?>
    <div class="coverage">
        <h3>تغطية التخصصات في المدرسة</h3>
        <?php foreach (SUBJECTS as $s): $n = $counts[$s] ?? 0; ?>
        <div class="cover" title="<?= "$s: $n" ?>">
            <span><?= $s ?></span>
            <i><b class="<?= $n * 2 <= $most && $most > 1 ? 'low' : '' ?>" style="width:<?= round($n / $most * 100) ?>%"></b></i>
            <?php if (!$n): ?><em>عجز</em><?php else: ?><span class="sr"><?= $n ?></span><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    respondJson(function () use ($pdo) {
        $id = (int)($_POST['id'] ?? 0);
        switch ($_POST['op'] ?? '') {
            case 'delete':   deleteRecord($pdo, 'teachers', 'teacher_id', $id); return $id;
            case 'transfer': transferTeacher($pdo, $id, (int)($_POST['school_id'] ?? 0)); return $id;
            default:         return saveTeacher($pdo, $id, $_POST);
        }
    });
}

if (isset($_GET['panel'])) {
    renderPanel($pdo, findRecord($pdo, 'schools', 'school_id', (int)$_GET['panel']));
    exit;
}

// ── السجل المعروض: ?id= ، أو سجل جديد (?school= لاختيار المدرسة مسبقًا) ──
$id      = (int)($_GET['id'] ?? 0);
$teacher = $id ? findRecord($pdo, 'teachers', 'teacher_id', $id) : null;
if ($id && !$teacher) redirect('pages/teachers.php');
$school = findRecord($pdo, 'schools', 'school_id', (int)($teacher['school_id'] ?? $_GET['school'] ?? 0));

$localities = $pdo->query('SELECT l.locality_id, l.locality_name, s.state_name FROM localities l
                           JOIN states s ON s.state_id = l.state_id ORDER BY s.state_id, l.locality_name')->fetchAll();
$units   = $school ? getOptions($pdo, 'admin_units', 'unit_id', 'unit_name', ['locality_id' => $school['locality_id']]) : [];
$schools = $school ? getOptions($pdo, 'schools', 'school_id', 'school_name', ['unit_id' => $school['unit_id']]) : [];

// السكن قد يكون في محلية غير محلية المدرسة، لذلك نعرض كل الأحياء مجمَّعة
$neighborhoods = $pdo->query('SELECT n.neighborhood_id, n.neighborhood_name, l.locality_name, u.unit_name FROM neighborhoods n
                              JOIN localities l ON l.locality_id = n.locality_id JOIN admin_units u ON u.unit_id = n.unit_id
                              ORDER BY l.locality_name, u.unit_name, u.unit_id, n.neighborhood_name')->fetchAll();
$blocks  = !empty($teacher['neighborhood_id']) ? getOptions($pdo, 'blocks', 'block_id', 'block_name', ['neighborhood_id' => $teacher['neighborhood_id']]) : [];
$streets = !empty($teacher['block_id']) ? getOptions($pdo, 'streets', 'street_id', 'street_name', ['block_id' => $teacher['block_id']]) : [];

// عنوان قديم لم يُربط بالقوائم بعد
$oldHome = [];
if ($teacher && !$teacher['neighborhood_id'] && $teacher['unit_id']) {
    $unit      = findRecord($pdo, 'admin_units', 'unit_id', (int)$teacher['unit_id']);
    $locality  = findRecord($pdo, 'localities', 'locality_id', (int)$teacher['locality_id']);
    $oldHome[] = $locality['locality_name'];
    $oldHome[] = $unit['unit_name'];
}
if ($teacher && !$teacher['street_id'] && trim((string)$teacher['street']) !== '') $oldHome[] = trim($teacher['street']);

$distance = $teacher ? homeDistance($pdo, $teacher) : null;
$value    = fn(string $field): string => htmlspecialchars((string)($teacher[$field] ?? ''));
$locked   = $teacher ? ' disabled' : '';

/** خيارات قائمة، مع تجميع اختياري */
function options(array $rows, string $idCol, string $nameCol, ?int $selected, ?callable $group = null): void {
    $open = null;
    foreach ($rows as $r) {
        $name = $group ? $group($r) : null;
        if ($name !== $open) {
            if ($open !== null) echo '</optgroup>';
            if ($name !== null) echo '<optgroup label="' . htmlspecialchars($name) . '">';
            $open = $name;
        }
        echo '<option value="' . $r[$idCol] . '"' . ((int)$r[$idCol] === $selected ? ' selected' : '') . '>' . htmlspecialchars($r[$nameCol]) . '</option>';
    }
    if ($open !== null) echo '</optgroup>';
}
$manyStates = count(array_unique(array_column($localities, 'state_name'))) > 1;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال بيانات المعلمين</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/records.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="layout">
    <?php $active = 'pages/teachers.php'; include '../includes/sidebar.php'; ?>

    <main>
        <div class="title-row">
            <div>
                <div class="crumbs"><a href="../index.php">الرئيسية</a> / إدخال البيانات / المعلمون</div>
                <h1>إدخال بيانات المعلمين</h1>
            </div>
        </div>

        <form id="teacherForm" class="parts staff" method="POST" action="teachers.php" novalidate
              data-id="<?= $teacher ? $id : '' ?>"<?= $school ? " data-back=\"teachers.php?school={$school['school_id']}\"" : '' ?>>
            <div class="message" id="message" role="status" hidden></div>
            <input type="hidden" name="id" value="<?= $teacher ? $id : '' ?>">

            <div class="parts-main">
                <fieldset class="sheet part"<?= $locked ?>>
                    <h2><span class="num">1</span> جهة العمل</h2>
                    <div class="grid2">
                        <div>
                            <label for="work_locality">المحلية</label>
                            <select id="work_locality" data-parent="locality">
                                <option value="">[اختر المحلية]</option>
                                <?php options($localities, 'locality_id', 'locality_name', $school ? (int)$school['locality_id'] : null, $manyStates ? fn($r) => $r['state_name'] : null); ?>
                            </select>
                        </div>
                        <div>
                            <label for="work_unit">الوحدة الإدارية</label>
                            <select id="work_unit" data-parent="unit" data-load="get_schools"<?= $school ? '' : ' disabled' ?>>
                                <option value="">[اختر الوحدة]</option>
                                <?php options($units, 'unit_id', 'unit_name', $school ? (int)$school['unit_id'] : null); ?>
                            </select>
                        </div>
                        <div class="span2">
                            <label for="school_id">المدرسة <span class="req">*</span></label>
                            <select id="school_id" name="school_id" required<?= $school ? '' : ' disabled' ?>>
                                <option value="">[اختر المدرسة]</option>
                                <?php options($schools, 'school_id', 'school_name', $school ? (int)$school['school_id'] : null); ?>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="sheet part"<?= $locked ?>>
                    <h2><span class="num">2</span> البيانات الوظيفية</h2>
                    <div class="grid3">
                        <div>
                            <label for="employee_no">الرقم الوظيفي <span class="req">*</span></label>
                            <input type="text" id="employee_no" name="employee_no" class="coord" dir="ltr" value="<?= $value('employee_no') ?>" placeholder="00000" required maxlength="20" autocomplete="off">
                        </div>
                        <div class="span2">
                            <label for="teacher_name">اسم المعلم / المعلمة <span class="req">*</span></label>
                            <input type="text" id="teacher_name" name="teacher_name" value="<?= $value('teacher_name') ?>" placeholder="الاسم رباعيًا" required maxlength="150" autocomplete="off">
                        </div>
                        <?php foreach (TEACHER_LISTS as $field => [$label, $hint, $list]):
                            $current = (string)($teacher[$field] ?? '');
                            if ($current !== '' && !in_array($current, $list, true)) $list[] = $current; ?>
                        <div>
                            <label for="<?= $field ?>"><?= $label ?></label>
                            <select id="<?= $field ?>" name="<?= $field ?>">
                                <option value="">[<?= $hint ?>]</option>
                                <?php foreach ($list as $o): ?>
                                <option<?= $o === $current ? ' selected' : '' ?>><?= htmlspecialchars($o) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                        <div>
                            <label for="appointment_date">تاريخ التعيين</label>
                            <input type="date" id="appointment_date" name="appointment_date" value="<?= $value('appointment_date') ?>" min="1940-01-01">
                        </div>
                        <div>
                            <label for="phone">الجوال</label>
                            <input type="tel" id="phone" name="phone" dir="ltr" value="<?= $value('phone') ?>" placeholder="09xxxxxxxx" maxlength="20" autocomplete="off">
                        </div>
                        <div>
                            <label for="gender">النوع</label>
                            <select id="gender" name="gender">
                                <option value="">[اختر النوع]</option>
                                <?php foreach (GENDERS as $key => $label): ?>
                                <option value="<?= $key ?>"<?= $value('gender') === $key ? ' selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="sheet part" id="home"<?= $locked ?>>
                    <h2><span class="num">3</span> عنوان السكن</h2>
                    <div class="grid3">
                        <div>
                            <label for="neighborhood_id">الحي</label>
                            <select id="neighborhood_id" name="neighborhood_id" data-parent="neighborhood">
                                <option value="">[الحي]</option>
                                <?php options($neighborhoods, 'neighborhood_id', 'neighborhood_name', (int)($teacher['neighborhood_id'] ?? 0), fn($r) => "{$r['locality_name']} – {$r['unit_name']}"); ?>
                            </select>
                        </div>
                        <div>
                            <label for="block_id">المربع</label>
                            <select id="block_id" name="block_id" data-parent="block"<?= $blocks ? '' : ' disabled' ?>>
                                <option value="">[المربع]</option>
                                <?php options($blocks, 'block_id', 'block_name', (int)($teacher['block_id'] ?? 0)); ?>
                            </select>
                        </div>
                        <div>
                            <label for="street_id">الشارع</label>
                            <select id="street_id" name="street_id" data-parent="street"<?= $streets ? '' : ' disabled' ?>>
                                <option value="">[الشارع]</option>
                                <?php options($streets, 'street_id', 'street_name', (int)($teacher['street_id'] ?? 0)); ?>
                            </select>
                        </div>
                    </div>
                    <?php if ($oldHome): ?>
                    <small class="hint">المسجَّل سابقًا: <?= htmlspecialchars(implode('، ', $oldHome)) ?></small>
                    <?php endif; ?>
                    <div class="info">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 11v5M12 7.5v.1"/></svg>
                        <span>يُحسب بُعد سكن المعلم عن المدرسة تلقائيًا لاستخدامه في التحليل المكاني.<?php if ($distance !== null): ?>
                            <strong id="distance">البُعد: <?= number_format($distance, 1) ?> كم</strong><?php elseif ($teacher): ?>
                            <strong id="distance">لا يمكن حسابه بعد: يلزم تحديد إحداثيات المدرسة وإحداثيات الحي.</strong><?php endif; ?></span>
                    </div>
                </fieldset>
            </div>

            <section class="sheet records" id="panel" aria-live="polite"><?php renderPanel($pdo, $school, $id); ?></section>

            <div class="sheet bar">
                <button type="submit" class="b primary" id="saveBtn"<?= $locked ?>>حفظ</button>
                <a class="b" href="teachers.php<?= $school ? "?school={$school['school_id']}" : '' ?>">إضافة جديد</a>
                <button type="button" class="b" id="editBtn">تعديل</button>
                <button type="button" class="b danger" id="deleteBtn">حذف</button>
                <button type="button" class="b" id="transferBtn">نقل إلى مدرسة أخرى</button>
                <a class="b leave" href="../index.php">خروج</a>
            </div>
        </form>
    </main>
</div>

<?php $searchTitle = 'نقل إلى مدرسة أخرى'; include '../includes/school_search.php'; ?>

<script src="../assets/js/cascading.js"></script>
<script src="../assets/js/record-form.js"></script>
<script src="../assets/js/teachers.js"></script>
</body>
</html>
