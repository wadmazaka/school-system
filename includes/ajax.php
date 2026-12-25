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
