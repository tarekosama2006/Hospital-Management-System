<?php
/**
 * AJAX Handler — Doctors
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
        if (!hasRole('admin')) { echo json_encode(['success'=>false,'message'=>'Access denied']); exit; }
        $pdo->prepare("UPDATE doctors SET status=0 WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Doctor removed successfully.']);
        break;

    case 'get_by_department':
        $deptId = (int)($_GET['department_id'] ?? 0);
        $stmt   = $pdo->prepare("SELECT id,name,specialization,consultation_fees FROM doctors WHERE status=1 AND department_id=? ORDER BY name");
        $stmt->execute([$deptId]);
        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    case 'get_fee':
        $id   = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT consultation_fees FROM doctors WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $row  = $stmt->fetch();
        echo json_encode(['success'=>true,'fee'=>$row['consultation_fees'] ?? 0]);
        break;

    default:
        echo json_encode(['success'=>false,'message'=>'Unknown action']);
}
