<?php
// includes/ajax.php
// معالج AJAX لتحميل القوائم المتسلسلة (الولاية → المحلية → الوحدة → الحي → المربع)
header('Content-Type: application/json; charset=utf-8');
require_once 'auth.php';
requireLogin();

$action = $_GET['action'] ?? '';

try {
    switch ($action) {

        case 'get_localities':
            $state_id = (int)($_GET['state_id'] ?? 0);
            if (!$state_id) throw new Exception('state_id مطلوب');
            $rows = getOptions($pdo, 'localities', 'locality_id', 'locality_name', ['state_id' => $state_id]);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'get_units':
            $locality_id = (int)($_GET['locality_id'] ?? 0);
            if (!$locality_id) throw new Exception('locality_id مطلوب');
            $rows = getOptions($pdo, 'admin_units', 'unit_id', 'unit_name', ['locality_id' => $locality_id]);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'get_neighborhoods':
            $unit_id = (int)($_GET['unit_id'] ?? 0);
            if (!$unit_id) throw new Exception('unit_id مطلوب');
            $rows = getOptions($pdo, 'neighborhoods', 'neighborhood_id', 'neighborhood_name', ['unit_id' => $unit_id]);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'get_blocks':
            $neighborhood_id = (int)($_GET['neighborhood_id'] ?? 0);
            if (!$neighborhood_id) throw new Exception('neighborhood_id مطلوب');
            $rows = getOptions($pdo, 'blocks', 'block_id', 'block_name', ['neighborhood_id' => $neighborhood_id]);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'get_streets':
            $block_id = (int)($_GET['block_id'] ?? 0);
            if (!$block_id) throw new Exception('block_id مطلوب');
            $rows = getOptions($pdo, 'streets', 'street_id', 'street_name', ['block_id' => $block_id]);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'search_schools':
            $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
            $stmt = $pdo->prepare('SELECT s.school_id AS id, s.school_name AS name, l.locality_name AS locality, u.unit_name AS unit
                FROM schools s JOIN localities l ON l.locality_id = s.locality_id JOIN admin_units u ON u.unit_id = s.unit_id
                WHERE s.school_name LIKE :a OR l.locality_name LIKE :b OR u.unit_name LIKE :c ORDER BY s.school_name LIMIT 50');
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $stmt->execute(['a' => $like, 'b' => $like, 'c' => $like]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'get_schools':
            $unit_id = (int)($_GET['unit_id'] ?? 0);
            $rows = $unit_id
                ? getOptions($pdo, 'schools', 'school_id', 'school_name', ['unit_id' => $unit_id])
                : getOptions($pdo, 'schools', 'school_id', 'school_name');
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        default:
            throw new Exception('action غير معروف');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
