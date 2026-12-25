<?php
// includes/db.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // غيّر إلى مستخدم قاعدتك
define('DB_PASS', '');            // غيّر إلى كلمة مرورك
define('DB_NAME', 'school_system');

$pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

// دالة مساعدة: جلب خيارات للـ Select
function getOptions(PDO $pdo, string $table, string $idCol, string $nameCol, array $where = []): array {
    $sql = "SELECT $idCol, $nameCol FROM $table";
    $params = [];
    if ($where) {
        $conditions = array_map(fn($k) => "$k = :$k", array_keys($where));
        $sql .= " WHERE " . implode(' AND ', $conditions);
        $params = $where;
    }
    $sql .= " ORDER BY $nameCol";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// دالة إدراج/تحديث عامة
function saveRecord(PDO $pdo, string $table, array $data, ?int $id = null, string $idCol = 'id'): int|bool {
    if ($id) {
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $sql = "UPDATE $table SET $sets WHERE $idCol = :__id";
        $data['__id'] = $id;
        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute($data);
        logActivity($pdo, 'update', "$table #$id");
        return $ok;
    } else {
        $cols = implode(', ', array_keys($data));
        $vals = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));
        $sql = "INSERT INTO $table ($cols) VALUES ($vals)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($data);
        $newId = (int)$pdo->lastInsertId();
        logActivity($pdo, 'create', "$table #$newId"); // معرّفة في auth.php
        return $newId;
    }
}
