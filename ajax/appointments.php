<?php
/**
 * AJAX Handler — Appointments
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) { echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$pdo    = db();

switch ($action) {
    case 'update_status':
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $valid  = ['Pending','Confirmed','Completed','Cancelled'];
        if (!$id || !in_array($status,$valid)) { echo json_encode(['success'=>false,'message'=>'Invalid data']); exit; }
        $pdo->prepare("UPDATE appointments SET status=? WHERE id=?")->execute([$status,$id]);
        echo json_encode(['success'=>true,'message'=>"Status updated to $status"]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM appointments WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Appointment deleted.']);
        break;

    case 'get_today':
        $today = date('Y-m-d');
        $stmt  = $pdo->prepare("
            SELECT a.*,p.full_name AS patient_name,d.name AS doctor_name
            FROM appointments a
            JOIN patients p ON p.id=a.patient_id
            JOIN doctors d ON d.id=a.doctor_id
            WHERE a.appointment_date=?
            ORDER BY a.appointment_time
        ");
        $stmt->execute([$today]);
        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    default:
        echo json_encode(['success'=>false,'message'=>'Unknown action']);
}
