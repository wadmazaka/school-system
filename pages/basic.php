<?php
require_once '../includes/auth.php';
require_once '../includes/geo.php';
$user = requireLogin();
upgradeGeoTables($pdo);

$level = $_GET['level'] ?? '';
if (!is_string($level) || !isset(LEVELS[$level])) $level = 'state';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $id = (int)($_POST['id'] ?? 0);
        if (($_POST['op'] ?? '') === 'delete') deleteGeo($pdo, $level, $id);
        else $id = saveGeo($pdo, $level, $id, $_POST);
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

['table' => $table, 'name' => $label, 'plural' => $plural, 'max' => $max] = LEVELS[$level];
$ancestors = ancestorsOf($level);
$parent    = end($ancestors) ?: null;

// ── السجلات ──
const ROW_LIMIT = 200;
$q     = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$from  = "FROM $table r" . ($parent ? ' JOIN ' . LEVELS[$parent]['table'] . " p ON p.{$parent}_id = r.{$parent}_id" : '');
$where = $q === '' ? '' : " WHERE r.{$level}_name LIKE :q" . ($parent ? " OR p.{$parent}_name LIKE :p" : '');
$like  = '%' . addcslashes($q, '%_\\') . '%';
$bind  = $q === '' ? [] : ['q' => $like] + ($parent ? ['p' => $like] : []);

$stmt = $pdo->prepare("SELECT COUNT(*) $from$where");
$stmt->execute($bind);
$total = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT r.*" . ($parent ? ", p.{$parent}_name AS parent_name" : '') . " $from$where ORDER BY r.{$level}_id LIMIT " . ROW_LIMIT);
$stmt->execute($bind);
$rows = $stmt->fetchAll();

function pad(int $n): string { return str_pad((string)$n, 2, '0', STR_PAD_LEFT); }

function parentLabel(?string $parent, array $row): string {
    if (!$parent) return '—';
    $prefix = LEVELS[$parent]['prefix'];
    return str_starts_with($row['parent_name'], $prefix) ? $row['parent_name'] : "$prefix {$row['parent_name']}";
}

$states = $level === 'state' ? [] : getOptions($pdo, 'states', 'state_id', 'state_name');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>البيانات الأساسية – <?= $plural ?></title>
<link rel="stylesheet" href="../assets/vendor/leaflet/leaflet.css">
<link rel="stylesheet" href="../assets/css/dashboard.css">
<link rel="stylesheet" href="../assets/css/records.css">
</head>
<body>

<?php include '../includes/header.php'; ?>

<div class="layout">
    <?php $active = 'pages/basic.php'; include '../includes/sidebar.php'; ?>

    <main>
        <div class="crumbs"><a href="../index.php">الرئيسية</a> / البيانات الأساسية</div>
        <h1>إدخال البيانات الأساسية</h1>
        <p class="lead">التقسيم الإداري الهرمي: الولاية ← المحلية ← الوحدة الإدارية ← الحي ← المربع ← الشارع</p>

        <nav class="steps" aria-label="مستويات التقسيم الإداري">
            <?php $n = 0; foreach (LEVELS as $key => $l): $n++; ?>
            <a href="basic.php?level=<?= $key ?>"<?= $key === $level ? ' class="active" aria-current="page"' : '' ?>><?= $n ?>. <?= $l['name'] ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="split">
            <form class="sheet" id="recordForm" method="POST" action="basic.php?level=<?= $level ?>" novalidate
                  data-level="<?= $level ?>" data-next="<?= pad(nextId($pdo, $level)) ?>">
                <div class="sheet-head">
                    <h2>بيانات <?= $label ?></h2>
                    <span class="state-badge" id="stateBadge">سجل جديد</span>
                </div>
                <div class="message" id="message" role="status" hidden></div>

                <input type="hidden" name="id" id="recordId" value="">
                <fieldset id="fields">
                    <?php if ($ancestors): ?>
                    <div class="parents<?= count($ancestors) > 1 ? ' two' : '' ?>">
                        <?php foreach ($ancestors as $a): ?>
                        <div>
                            <label for="<?= $a ?>_id"><?= LEVELS[$a]['name'] ?></label>
                            <select id="<?= $a ?>_id" name="<?= $a ?>_id" data-parent="<?= $a ?>" required<?= $a === 'state' ? '' : ' disabled' ?>>
                                <option value="">-- اختر <?= LEVELS[$a]['name'] ?> --</option>
                                <?php if ($a === 'state') foreach ($states as $s): ?>
                                <option value="<?= $s['state_id'] ?>"<?= in_array($s['state_name'], ['الخرطوم', 'ولاية الخرطوم'], true) ? ' selected' : '' ?>><?= htmlspecialchars($s['state_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div class="identity">
                        <div>
                            <label for="recordNo">رقم <?= $label ?></label>
                            <input type="text" id="recordNo" readonly tabindex="-1">
                        </div>
                        <div>
                            <label for="name">اسم <?= $label ?> <span class="req">*</span></label>
                            <input type="text" id="name" name="name" placeholder="أدخل اسم <?= $label ?>" required maxlength="<?= $max ?>" autocomplete="off">
                        </div>
                    </div>

                    <span class="label" id="locationLabel">الموقع على الخريطة (اختياري)</span>
                    <div class="location" role="group" aria-labelledby="locationLabel">
                        <input type="text" inputmode="decimal" id="lng" name="lng" placeholder="X (خط الطول)" aria-label="X (خط الطول)" autocomplete="off">
                        <input type="text" inputmode="decimal" id="lat" name="lat" placeholder="Y (خط العرض)" aria-label="Y (خط العرض)" autocomplete="off">
                        <button type="button" class="b outline" id="openMap">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 22c4.5-5 7-8.5 7-12a7 7 0 0 0-14 0c0 3.5 2.5 7 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            الخريطة
                        </button>
                    </div>
                </fieldset>

                <div class="actions">
                    <button type="submit" class="b primary" id="saveBtn">حفظ</button>
                    <button type="button" class="b" id="newBtn">إضافة</button>
                    <button type="button" class="b" id="editBtn">تعديل</button>
                    <button type="button" class="b danger" id="deleteBtn">حذف</button>
                    <a class="b leave" href="../index.php">خروج</a>
                </div>
            </form>

            <section class="sheet records">
                <div class="records-head">
                    <h2>السجلات المسجّلة – <?= $plural ?></h2>
                    <input type="search" id="filter" placeholder="بحث..." aria-label="بحث في <?= $plural ?>" value="<?= htmlspecialchars($q) ?>">
                </div>
                <div id="records">
                    <div class="table-wrap">
                    <table>
                        <thead><tr><th>الرقم</th><th>الاسم</th><th>يتبع لـ</th><th>إجراء</th></tr></thead>
                        <tbody>
                            <?php foreach ($rows as $r):
                                $record = ['id' => $r["{$level}_id"], 'no' => pad($r["{$level}_id"]), 'name' => $r["{$level}_name"],
                                    'lng' => $r['lng'] === null ? '' : (string)(float)$r['lng'],
                                    'lat' => $r['lat'] === null ? '' : (string)(float)$r['lat'], 'parents' => []];
                                foreach ($ancestors as $a) $record['parents'][$a] = $r["{$a}_id"];
                            ?>
                            <tr data-record="<?= htmlspecialchars(json_encode($record, JSON_UNESCAPED_UNICODE)) ?>">
                                <td><?= $record['no'] ?></td>
                                <td><?= htmlspecialchars($record['name']) ?></td>
                                <td><?= htmlspecialchars(parentLabel($parent, $r)) ?></td>
                                <td><button type="button" class="link" aria-label="تعديل <?= htmlspecialchars($record['name']) ?>">تعديل</button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (!$rows): ?>
                            <tr><td colspan="4" class="empty"><?= $q === '' ? 'لا توجد سجلات بعد' : 'لا توجد نتائج مطابقة' ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    </div>
                    <div class="records-foot"><?= $total > ROW_LIMIT
                        ? 'يُعرض أول ' . ROW_LIMIT . " من $total سجل، استخدم البحث للوصول إلى البقية"
                        : "عدد السجلات: $total" ?></div>
                </div>
            </section>
        </div>
    </main>
</div>

<dialog id="mapDialog" aria-label="تحديد الموقع على الخريطة">
    <div class="map-head"><h2>تحديد الموقع</h2><p>انقر على الخريطة لاختيار النقطة</p></div>
    <div id="map"></div>
    <p class="map-error" id="mapError" hidden>تعذّر تحميل الخريطة. تحقق من الاتصال بالإنترنت، أو أدخل الإحداثيات يدويًا.</p>
    <div class="actions">
        <button type="button" class="b primary" id="mapOk" disabled>اعتماد الموقع</button>
        <button type="button" class="b" id="mapCancel">إلغاء</button>
        <bdi id="mapPoint" dir="ltr"></bdi>
    </div>
</dialog>

<script src="../assets/vendor/leaflet/leaflet.js"></script>
<script src="../assets/js/cascading.js"></script>
<script src="../assets/js/basic.js"></script>
</body>
</html>
