<?php
// includes/records.php — أدوات مشتركة لصفحات إدخال السجلات

/** ينفّذ العملية ويرد بصيغة JSON ثم ينهي الطلب. ترجع $action رقم السجل. */
function respondJson(callable $action): never {
    header('Content-Type: application/json; charset=utf-8');
    try {
        echo json_encode(['success' => true, 'id' => $action()]);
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

function findRecord(PDO $pdo, string $table, string $pk, int $id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE $pk = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function deleteRecord(PDO $pdo, string $table, string $pk, int $id): void {
    $stmt = $pdo->prepare("DELETE FROM $table WHERE $pk = ?");
    $stmt->execute([$id]);
    if (!$stmt->rowCount()) throw new Exception('السجل غير موجود');
    logActivity($pdo, 'delete', "$table #$id");
}

function parsePhone(string $value, string $label): ?string {
    $value = westernDigits($value);
    if ($value === '') return null;
    if (!preg_match('/^\+?[0-9][0-9 -]{5,18}$/', $value)) throw new Exception("$label غير صحيح");
    return $value;
}
