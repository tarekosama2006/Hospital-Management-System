<?php
/**
 * AJAX Handler — Billing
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
        $pdo->prepare("DELETE FROM bills WHERE id=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Bill deleted.']);
        break;

    case 'get_appointments':
        $patientId = (int)($_GET['patient_id'] ?? 0);
        $stmt = $pdo->prepare("
            SELECT id, appointment_number, appointment_date, status
            FROM appointments
            WHERE patient_id=?
            ORDER BY appointment_date DESC LIMIT 20
        ");
        $stmt->execute([$patientId]);
        echo json_encode(['success'=>true,'data'=>$stmt->fetchAll()]);
        break;

    case 'update_payment':
        $id     = (int)($_POST['id']          ?? 0);
        $paid   = (float)($_POST['paid_amount'] ?? 0);
        $method = $_POST['payment_method']    ?? 'Cash';
        $stmt   = $pdo->prepare("SELECT total_amount FROM bills WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $bill   = $stmt->fetch();
        if (!$bill) { echo json_encode(['success'=>false,'message'=>'Bill not found']); exit; }
        $status = ($paid <= 0) ? 'Unpaid' : (($paid >= $bill['total_amount']) ? 'Paid' : 'Partial');
        $pdo->prepare("UPDATE bills SET paid_amount=?,payment_method=?,payment_status=? WHERE id=?")
            ->execute([$paid,$method,$status,$id]);
        echo json_encode(['success'=>true,'message'=>'Payment updated.','status'=>$status]);
        break;

    default:
        echo json_encode(['success'=>false,'message'=>'Unknown action']);
}
