<?php
/**
 * AJAX Handler — Patients
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) { echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pdo    = db();

switch ($action) {
    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }
        // Soft delete
        $stmt = $pdo->prepare("UPDATE patients SET status=0 WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Patient deleted successfully.']);
        break;

    case 'search':
        $q     = '%'.trim($_GET['q'] ?? '').'%';
        $limit = (int)($_GET['limit'] ?? 10);
        $stmt  = $pdo->prepare("SELECT id,full_name,patient_number,phone,blood_group FROM patients WHERE status=1 AND (full_name LIKE ? OR patient_number LIKE ?) LIMIT ?");
        $stmt->execute([$q,$q,$limit]);
        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    default:
        echo json_encode(['success'=>false,'message'=>'Unknown action']);
}
