<?php
require_once '../includes/auth.php';
require_once '../includes/geo.php';
$user = requireLogin();
upgradeGeoTables($pdo);

// القيم المخزنة => التسمية. أضف خيارًا جديدًا هنا عند الحاجة
const SCHOOL_OPTIONS = [
    'school_type' => ['نوع المدرسة', ['boys' => 'بنين', 'girls' => 'بنات', 'mixed' => 'مختلطة']],
    'track'       => ['المساق', ['academic' => 'أكاديمي', 'industrial' => 'صناعي', 'commercial' => 'تجاري', 'agricultural' => 'زراعي', 'womens' => 'نسوي']],
    'affiliation' => ['التبعية', ['government' => 'حكومية', 'private' => 'خاصة', 'community' => 'أهلية']],
];
const FACILITIES = [
    'has_science_lab' => 'معمل علوم', 'has_computer_lab' => 'معمل حاسوب', 'has_library' => 'مكتبة',
    'has_electricity' => 'كهرباء', 'has_water' => 'مياه',
];

function parseCount(string $value, string $label): ?int {
    $value = westernDigits($value);
    if ($value === '') return null;
    if (!ctype_digit($value) || strlen($value) > 5 || (int)$value > 65535) throw new Exception("$label غير صحيح");
    return (int)$value;
}

function saveSchool(PDO $pdo, int $id, array $input): int {
    $input = array_filter($input, 'is_string');
    $name  = trim($input['school_name'] ?? '');
    if (!(int)($input['unit_id'] ?? 0)) throw new Exception('اختر الولاية والمحلية والوحدة الإدارية');
    if ($name === '') throw new Exception('أدخل اسم المدرسة');
    if (mb_strlen($name) > 150) throw new Exception('اسم المدرسة أطول من 150 حرفًا');

    // الموقع الإداري من أدق مستوى تم اختياره
    foreach (['street', 'block', 'neighborhood', 'unit'] as $level) {
        if ($levelId = (int)($input["{$level}_id"] ?? 0)) {
            $location = locationOf($pdo, $level, $levelId);
            break;
        }
    }
    $data = ['school_name' => $name] + $location + ['neighborhood_id' => null, 'block_id' => null, 'street_id' => null];

    foreach (SCHOOL_OPTIONS as $field => [$label, $options]) {
        $value = $input[$field] ?? '';
        if ($value !== '' && !isset($options[$value])) throw new Exception("$label غير صحيح");
        $data[$field] = $value ?: null;
    }
    $data['classrooms'] = parseCount($input['classrooms'] ?? '', 'عدد الفصول');
    $data['capacity']   = parseCount($input['capacity'] ?? '', 'الطاقة الاستيعابية');
    $data['phone']      = westernDigits($input['phone'] ?? '') ?: null;
    if ($data['phone'] && !preg_match('/^\+?[0-9][0-9 -]{5,18}$/', $data['phone'])) throw new Exception('هاتف المدرسة غير صحيح');
    foreach (FACILITIES as $field => $_) $data[$field] = isset($input[$field]) ? 1 : 0;
    $data += parseLocation($input);

    $stmt = $pdo->prepare('SELECT 1 FROM schools WHERE school_name = ? AND unit_id = ? AND school_id <> ?');
    $stmt->execute([$name, $data['unit_id'], $id]);
    if ($stmt->fetch()) throw new Exception('توجد مدرسة بهذا الاسم في الوحدة الإدارية نفسها');

    if (!$id) return saveRecord($pdo, 'schools', $data);
    if (!findSchool($pdo, $id)) throw new Exception('السجل غير موجود');
    saveRecord($pdo, 'schools', $data, $id, 'school_id');
    return $id;
}

function deleteSchool(PDO $pdo, int $id): void {
    foreach (['teachers' => 'المعلمون', 'students' => 'الطلاب'] as $table => $label) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE school_id = ?");
        $stmt->execute([$id]);
        if ($n = (int)$stmt->fetchColumn()) $used[] = "$label ($n)";
    }
    if (!empty($used)) throw new Exception('لا يمكن الحذف لوجود سجلات مرتبطة بالمدرسة: ' . implode('، ', $used));
    $stmt = $pdo->prepare('DELETE FROM schools WHERE school_id = ?');
    $stmt->execute([$id]);
    if (!$stmt->rowCount()) throw new Exception('السجل غير موجود');
    logActivity($pdo, 'delete', "schools #$id");
}

function findSchool(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM schools WHERE school_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $id = (int)($_POST['id'] ?? 0);
        if (($_POST['op'] ?? '') === 'delete') deleteSchool($pdo, $id);
        else $id = saveSchool($pdo, $id, $_POST);
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (PDOException $e) {
        error_log((string)$e);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'تعذّر تنفيذ العملية في قاعدة البيانات']);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── السجل المعروض: ?id= أو سجل جديد ──
$id     = (int)($_GET['id'] ?? 0);
$school = $id ? findSchool($pdo, $id) : null;
if ($id && !$school) redirect('pages/schools.php');

$neighbor = function (string $sql, array $args = []) use ($pdo): ?int {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt->fetchColumn() ?: null;
};
$prev = $school ? $neighbor('SELECT MAX(school_id) FROM schools WHERE school_id < ?', [$id]) : $neighbor('SELECT MAX(school_id) FROM schools');
$next = $school ? $neighbor('SELECT MIN(school_id) FROM schools WHERE school_id > ?', [$id]) : null;

// ── قوائم الموقع: نملأ ما يلزم لعرض السجل مباشرة ──
$hints   = ['state' => 'الولاية', 'locality' => 'المحلية', 'unit' => 'الوحدة', 'neighborhood' => 'الحي', 'block' => 'المربع', 'street' => 'الشارع'];
$chosen  = [];
$choices = ['state' => getOptions($pdo, 'states', 'state_id', 'state_name')];
foreach (array_keys(LEVELS) as $level) $chosen[$level] = (int)($school["{$level}_id"] ?? 0);
if (!$school) {
    foreach ($choices['state'] as $s) {
        if (in_array($s['state_name'], ['الخرطوم', 'ولاية الخرطوم'], true)) $chosen['state'] = (int)$s['state_id'];
    }
}
$above = null;
foreach (LEVELS as $level => $l) {
    if ($above && $chosen[$above]) {
        $choices[$level] = getOptions($pdo, $l['table'], "{$level}_id", "{$level}_name", ["{$above}_id" => $chosen[$above]]);
    }
    $above = $level;
}

$defaults = ['school_type' => 'boys', 'track' => 'academic', 'affiliation' => 'government'];
$value    = fn(string $field): string => htmlspecialchars((string)($school[$field] ?? ($school ? '' : $defaults[$field] ?? '')));
$degrees  = fn(string $field): string => isset($school[$field]) ? (string)(float)$school[$field] : '';
$oldStreet = $school && !$school['street_id'] ? trim((string)$school['street']) : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>إدخال بيانات المدارس</title>
<link rel="stylesheet" href="../assets/vendor/leaflet/leaflet.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/records.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="layout">
    <?php $active = 'pages/schools.php'; include '../includes/sidebar.php'; ?>

    <main>
        <div class="title-row">
            <div>
                <div class="crumbs"><a href="../index.php">الرئيسية</a> / إدخال البيانات / المدارس</div>
                <h1>إدخال بيانات المدارس</h1>
            </div>
            <div class="pager">
                <?php foreach (['‹ السابق' => $prev, 'التالي ›' => $next] as $text => $target): ?>
                <?php if ($target): ?><a class="b" href="schools.php?id=<?= $target ?>"><?= $text ?></a>
                <?php else: ?><span class="b" aria-disabled="true"><?= $text ?></span><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <form id="schoolForm" class="parts" method="POST" action="schools.php" novalidate data-id="<?= $school ? $id : '' ?>">
            <div class="message" id="message" role="status" hidden></div>
            <input type="hidden" name="id" value="<?= $school ? $id : '' ?>">

            <div class="parts-main">
                <fieldset class="sheet part"<?= $school ? ' disabled' : '' ?>>
                    <h2><span class="num">1</span> الموقع الإداري</h2>
                    <div class="grid3">
                        <?php foreach (LEVELS as $level => $l): ?>
                        <div>
                            <label for="<?= $level ?>_id"><?= $l['name'] ?></label>
                            <select id="<?= $level ?>_id" name="<?= $level ?>_id" data-parent="<?= $level ?>"<?= isset($choices[$level]) ? '' : ' disabled' ?><?= in_array($level, ['state', 'locality', 'unit'], true) ? ' required' : '' ?>>
                                <option value="">[اختر <?= $hints[$level] ?>]</option>
                                <?php foreach ($choices[$level] ?? [] as $o): ?>
                                <option value="<?= $o["{$level}_id"] ?>"<?= (int)$o["{$level}_id"] === $chosen[$level] ? ' selected' : '' ?>><?= htmlspecialchars($o["{$level}_name"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($level === 'street' && $oldStreet !== ''): ?>
                            <small class="hint">المسجَّل سابقًا: <?= htmlspecialchars($oldStreet) ?></small>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <fieldset class="sheet part"<?= $school ? ' disabled' : '' ?>>
                    <h2><span class="num">2</span> بيانات المدرسة</h2>
                    <div class="grid3">
                        <div>
                            <label for="schoolNo">رقم المدرسة</label>
                            <input type="text" id="schoolNo" value="<?= $school ? str_pad((string)$id, 2, '0', STR_PAD_LEFT) : '[تلقائي]' ?>" readonly tabindex="-1">
                        </div>
                        <div class="span2">
                            <label for="school_name">اسم المدرسة <span class="req">*</span></label>
                            <input type="text" id="school_name" name="school_name" value="<?= $value('school_name') ?>" placeholder="اسم المدرسة الثانوية" required maxlength="150" autocomplete="off">
                        </div>
                        <?php foreach (SCHOOL_OPTIONS as $field => [$text, $options]): ?>
                        <div>
                            <label for="<?= $field ?>"><?= $text ?></label>
                            <select id="<?= $field ?>" name="<?= $field ?>">
                                <option value="">[اختر]</option>
                                <?php foreach ($options as $key => $optionText): ?>
                                <option value="<?= $key ?>"<?= $value($field) === $key ? ' selected' : '' ?>><?= $optionText ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                        <div>
                            <label for="classrooms">عدد الفصول</label>
                            <input type="text" inputmode="numeric" id="classrooms" name="classrooms" value="<?= $value('classrooms') ?>" placeholder="0" maxlength="5" autocomplete="off">
                        </div>
                        <div>
                            <label for="capacity">الطاقة الاستيعابية</label>
                            <input type="text" inputmode="numeric" id="capacity" name="capacity" value="<?= $value('capacity') ?>" placeholder="0" maxlength="5" autocomplete="off">
                        </div>
                        <div>
                            <label for="phone">هاتف المدرسة</label>
                            <input type="tel" id="phone" name="phone" dir="ltr" value="<?= $value('phone') ?>" placeholder="09xxxxxxxx" maxlength="20" autocomplete="off">
                        </div>
                    </div>
                </fieldset>

                <fieldset class="sheet part"<?= $school ? ' disabled' : '' ?>>
                    <h2><span class="num">3</span> المرافق والموارد</h2>
                    <div class="chips">
                        <?php foreach (FACILITIES as $field => $text): ?>
                        <label class="chip"><input type="checkbox" name="<?= $field ?>" value="1"<?= !empty($school[$field]) ? ' checked' : '' ?>> <?= $text ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>

            <fieldset class="sheet part"<?= $school ? ' disabled' : '' ?>>
                <h2><span class="num">4</span> الموقع الجغرافي (GIS)</h2>
                <div id="schoolMap"></div>
                <p class="map-help" id="mapHelp">انقر على الخريطة لتحديد الموقع، أو أدخل الإحداثيات يدويًا.</p>
                <div class="grid2">
                    <div>
                        <label for="lng">الإحداثي X</label>
                        <input type="text" inputmode="decimal" id="lng" name="lng" class="coord" dir="ltr" value="<?= $degrees('lng') ?>" placeholder="32.xxxxx" autocomplete="off">
                    </div>
                    <div>
                        <label for="lat">الإحداثي Y</label>
                        <input type="text" inputmode="decimal" id="lat" name="lat" class="coord" dir="ltr" value="<?= $degrees('lat') ?>" placeholder="15.xxxxx" autocomplete="off">
                    </div>
                </div>
                <button type="button" class="b outline wide" id="gpsBtn">التقاط الموقع عبر GPS</button>
            </fieldset>

            <div class="sheet bar">
                <button type="submit" class="b primary" id="saveBtn"<?= $school ? ' disabled' : '' ?>>حفظ</button>
                <a class="b" href="schools.php">إضافة جديد</a>
                <button type="button" class="b" id="editBtn">تعديل</button>
                <button type="button" class="b danger" id="deleteBtn">حذف</button>
                <button type="button" class="b" id="searchBtn">بحث</button>
                <a class="b leave" href="../index.php">خروج</a>
            </div>
        </form>
    </main>
</div>

<dialog id="searchDialog" class="picker sheet" aria-label="بحث عن مدرسة">
    <div class="picker-head">
        <h2>بحث عن مدرسة</h2>
        <button type="button" class="b" id="searchClose">إغلاق</button>
    </div>
    <input type="search" id="searchInput" placeholder="اسم المدرسة أو المحلية أو الوحدة" aria-label="اسم المدرسة أو المحلية أو الوحدة">
    <div id="searchResults" aria-live="polite"></div>
</dialog>

<script src="../assets/vendor/leaflet/leaflet.js"></script>
<script src="../assets/js/cascading.js"></script>
<script src="../assets/js/schools.js"></script>
</body>
</html>
