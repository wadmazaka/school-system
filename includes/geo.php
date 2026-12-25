<?php
// includes/geo.php — التقسيم الإداري: الولاية ← المحلية ← الوحدة ← الحي ← المربع ← الشارع

// الترتيب مهم: كل مستوى يتبع الذي قبله
const LEVELS = [
    'state'        => ['table' => 'states',        'name' => 'الولاية',          'plural' => 'الولايات',          'prefix' => 'ولاية', 'max' => 100],
    'locality'     => ['table' => 'localities',    'name' => 'المحلية',          'plural' => 'المحليات',          'prefix' => 'محلية', 'max' => 100],
    'unit'         => ['table' => 'admin_units',   'name' => 'الوحدة الإدارية', 'plural' => 'الوحدات الإدارية', 'prefix' => 'وحدة',  'max' => 100],
    'neighborhood' => ['table' => 'neighborhoods', 'name' => 'الحي',             'plural' => 'الأحياء',           'prefix' => 'حي',    'max' => 100],
    'block'        => ['table' => 'blocks',        'name' => 'المربع',           'plural' => 'المربعات',          'prefix' => 'مربع',  'max' => 100],
    'street'       => ['table' => 'streets',       'name' => 'الشارع',           'plural' => 'الشوارع',           'prefix' => 'شارع',  'max' => 150],
];
const PEOPLE_TABLES = ['schools' => 'المدارس', 'teachers' => 'المعلمون', 'students' => 'الطلاب'];

/** المستويات التي تعلو المستوى المعطى، من الأعلى إلى الأقرب */
function ancestorsOf(string $level): array {
    $keys = array_keys(LEVELS);
    return array_slice($keys, 0, array_search($level, $keys, true));
}

/** الجداول التي تشير إلى المستوى المعطى: [الجدول => الاسم للعرض] */
function tablesUnder(string $level): array {
    $tables = [];
    foreach (array_slice(LEVELS, count(ancestorsOf($level)) + 1) as $l) $tables[$l['table']] = $l['plural'];
    return $level === 'street' ? [] : $tables + PEOPLE_TABLES;
}

/** ترقية قاعدة بيانات قديمة: أعمدة الإحداثيات وجدول الشوارع. لا تحذف أي بيانات. */
function upgradeGeoTables(PDO $pdo): void {
    $hasColumn = function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns
                               WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        $stmt->execute([$table, $column]);
        return (bool)$stmt->fetchColumn();
    };
    $done = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
                         AND column_name = 'lat' AND table_name IN ('" . implode("','", array_column(LEVELS, 'table')) . "')");
    if ((int)$done->fetchColumn() === count(LEVELS)) return;

    $pdo->query("SELECT GET_LOCK('school_geo_upgrade', 15)")->fetchColumn();
    try {
        foreach (array_column(LEVELS, 'table') as $table) {
            if ($table === 'streets') continue;
            if (!$hasColumn($table, 'lng')) $pdo->exec("ALTER TABLE $table ADD COLUMN lng DECIMAL(10,7) NULL");
            if (!$hasColumn($table, 'lat')) $pdo->exec("ALTER TABLE $table ADD COLUMN lat DECIMAL(9,7) NULL");
        }
        if (!$hasColumn('streets', 'lat')) {
            // نبني الجدول باسم مؤقت ثم نعيد تسميته، حتى لا يبقى نصف مكتمل عند أي انقطاع
            $pdo->exec('DROP TABLE IF EXISTS streets_new');
            $columns = $keys = '';
            foreach (ancestorsOf('street') as $a) {
                $columns .= "{$a}_id INT NOT NULL, ";
                $keys    .= ", FOREIGN KEY ({$a}_id) REFERENCES " . LEVELS[$a]['table'] . "({$a}_id) ON DELETE CASCADE";
            }
            $pdo->exec("CREATE TABLE streets_new (street_id INT AUTO_INCREMENT PRIMARY KEY, $columns
                street_name VARCHAR(150) NOT NULL, lng DECIMAL(10,7) NULL, lat DECIMAL(9,7) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP $keys) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            if ($hasColumn('blocks', 'street_name')) {
                $pdo->exec("INSERT INTO streets_new (state_id, locality_id, unit_id, neighborhood_id, block_id, street_name)
                            SELECT state_id, locality_id, unit_id, neighborhood_id, block_id, TRIM(street_name)
                            FROM blocks WHERE TRIM(COALESCE(street_name, '')) <> '' ORDER BY block_id");
            }
            $pdo->exec('RENAME TABLE streets_new TO streets');
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('school_geo_upgrade')")->fetchColumn();
    }
}

/** الرقم الذي ستعطيه قاعدة البيانات للسجل التالي */
function nextId(PDO $pdo, string $level): int {
    $ddl = $pdo->query('SHOW CREATE TABLE ' . LEVELS[$level]['table'])->fetch(PDO::FETCH_NUM)[1];
    return preg_match('/\bAUTO_INCREMENT=(\d+)/', $ddl, $m) ? (int)$m[1] : 1;
}

function parseCoordinate(string $value, float $limit, string $label): ?float {
    $value = trim(strtr($value, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9','٫'=>'.']));
    if ($value === '') return null;
    if (!is_numeric($value) || abs((float)$value) > $limit) throw new Exception("$label غير صحيح");
    return round((float)$value, 7);
}

/** إضافة سجل (id = 0) أو تعديله. تُرجع رقم السجل. */
function saveGeo(PDO $pdo, string $level, int $id, array $input): int {
    ['table' => $table, 'name' => $label, 'max' => $max] = LEVELS[$level];
    $pk        = "{$level}_id";
    $ancestors = ancestorsOf($level);
    $parent    = end($ancestors) ?: null;

    $input = array_filter($input, 'is_string');
    $name  = trim($input['name'] ?? '');
    if ($name === '') throw new Exception("أدخل اسم $label");
    if (mb_strlen($name) > $max) throw new Exception("الاسم أطول من $max حرفًا");
    $lng = parseCoordinate($input['lng'] ?? '', 180, 'خط الطول (X)');
    $lat = parseCoordinate($input['lat'] ?? '', 90, 'خط العرض (Y)');
    if (($lng === null) !== ($lat === null)) throw new Exception('أدخل خط الطول وخط العرض معًا، أو اتركهما فارغين');

    // المستويات الأعلى تُؤخذ من سجل الأب نفسه لا من المتصفح، فلا يمكن أن تتعارض
    $location = [];
    if ($parent) {
        $stmt = $pdo->prepare('SELECT * FROM ' . LEVELS[$parent]['table'] . " WHERE {$parent}_id = ?");
        $stmt->execute([(int)($input["{$parent}_id"] ?? 0)]);
        $row = $stmt->fetch() ?: throw new Exception('اختر ' . LEVELS[$parent]['name']);
        foreach ($ancestors as $a) $location["{$a}_id"] = (int)$row["{$a}_id"];
    }

    $sql  = "SELECT 1 FROM $table WHERE {$level}_name = ? AND $pk <> ?" . ($parent ? " AND {$parent}_id = ?" : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $id, ...($parent ? [$location["{$parent}_id"]] : [])]);
    if ($stmt->fetch()) throw new Exception('هذا الاسم مسجَّل من قبل');

    $data = $location + ["{$level}_name" => $name, 'lng' => $lng, 'lat' => $lat];
    if (!$id) return saveRecord($pdo, $table, $data);

    $stmt = $pdo->prepare("SELECT * FROM $table WHERE $pk = ?");
    $stmt->execute([$id]);
    $old = $stmt->fetch() ?: throw new Exception('السجل غير موجود');

    $pdo->beginTransaction();
    try {
        saveRecord($pdo, $table, $data, $id, $pk);
        // عند النقل إلى أب آخر: حدّث كل ما يتبع هذا السجل
        if ($location && array_diff_assoc($location, array_intersect_key($old, $location))) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($location)));
            foreach (array_keys(tablesUnder($level)) as $t) {
                $pdo->prepare("UPDATE $t SET $set WHERE $pk = ?")->execute([...array_values($location), $id]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $id;
}

/** الحذف ممنوع ما دام هناك ما يتبع السجل، لأن قاعدة البيانات تحذف التوابع تلقائيًا */
function deleteGeo(PDO $pdo, string $level, int $id): void {
    $used = [];
    foreach (tablesUnder($level) as $table => $label) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE {$level}_id = ?");
        $stmt->execute([$id]);
        if ($n = (int)$stmt->fetchColumn()) $used[] = "$label ($n)";
    }
    if ($used) throw new Exception('لا يمكن الحذف لوجود سجلات تابعة: ' . implode('، ', $used));

    $table = LEVELS[$level]['table'];
    $stmt  = $pdo->prepare("DELETE FROM $table WHERE {$level}_id = ?");
    $stmt->execute([$id]);
    if (!$stmt->rowCount()) throw new Exception('السجل غير موجود');
    logActivity($pdo, 'delete', "$table #$id");
}
