<?php
/**
 * Help Desk Aziendale - API Categorie
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/classes/Category.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorizzato']);
    exit;
}

$categoryModel = new Category();

$departmentId = isset($_GET['department_id']) && $_GET['department_id'] !== '' ? intval($_GET['department_id']) : null;

$categories = $categoryModel->getAll(true, $departmentId);

// Formatta output
$output = [];
foreach ($categories as $c) {
    $output[] = [
        'id' => $c['id'],
        'name' => $c['name'],
        'description' => $c['description'],
        'color' => $c['color'],
        'department_id' => $c['department_id']
    ];
}

echo json_encode($output);
