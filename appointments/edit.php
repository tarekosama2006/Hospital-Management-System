<?php
/**
 * Edit Appointment
 */
$pageTitle   = 'Edit Appointment';
$activePage  = 'appointments';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Appointments','url'=>'/hospital_management_system/appointments/index.php'],['label'=>'Edit','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM appointments WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$appt = $stmt->fetch();
if (!$appt) { setFlash('error','Appointment not found.'); redirect('/hospital_management_system/appointments/index.php'); }

$patients = $pdo->query("SELECT id,full_name,patient_number FROM patients WHERE status=1 ORDER BY full_name")->fetchAll();
$doctors  = $pdo->query("SELECT id,name,specialization FROM doctors WHERE status=1 ORDER BY name")->fetchAll();
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $doctorId  = (int)($_POST['doctor_id']  ?? 0);
    $apptDate  = $_POST['appointment_date'] ?? '';
    $apptTime  = $_POST['appointment_time'] ?? '';
    $reason    = trim($_POST['reason'] ?? '');
    $notes     = trim($_POST['notes']  ?? '');
    $status    = $_POST['status'] ?? 'Pending';

    if (!$patientId) $errors[] = 'Please select a patient.';
    if (!$doctorId)  $errors[] = 'Please select a doctor.';
    if (!$apptDate)  $errors[] = 'Date is required.';
    if (!$apptTime)  $errors[] = 'Time is required.';

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE appointments SET patient_id=?,doctor_id=?,appointment_date=?,appointment_time=?,reason=?,notes=?,status=? WHERE id=?");
        $upd->execute([$patientId,$doctorId,$apptDate,$apptTime,$reason,$notes,$status,$id]);
        setFlash('success','Appointment updated successfully!');
        redirect('/hospital_management_system/appointments/index.php');
    }
    $appt = array_merge($appt,['patient_id'=>$patientId,'doctor_id'=>$doctorId,'appointment_date'=>$apptDate,
        'appointment_time'=>$apptTime,'reason'=>$reason,'notes'=>$notes,'status'=>$status]);
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-calendar-alt text-warning"></i> Edit Appointment</h1>
    <p class="page-subtitle"><?= htmlspecialchars($appt['appointment_number'],ENT_QUOTES) ?></p>
  </div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="max-width:800px;margin:0 auto;">
  <div class="card-header"><h5 class="card-title"><i class="fas fa-edit text-warning"></i> Update Appointment</h5></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Patient <span class="required">*</span></label>
          <select name="patient_id" class="form-control" required>
            <option value="">— Select Patient —</option>
            <?php foreach ($patients as $pat): ?>
            <option value="<?= $pat['id'] ?>" <?= $appt['patient_id']==$pat['id']?'selected':'' ?>>
              <?= htmlspecialchars($pat['full_name'].' ('.$pat['patient_number'].')',ENT_QUOTES) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Doctor <span class="required">*</span></label>
          <select name="doctor_id" class="form-control" required>
            <option value="">— Select Doctor —</option>
            <?php foreach ($doctors as $doc): ?>
            <option value="<?= $doc['id'] ?>" <?= $appt['doctor_id']==$doc['id']?'selected':'' ?>>
              Dr. <?= htmlspecialchars($doc['name'].' — '.$doc['specialization'],ENT_QUOTES) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Date <span class="required">*</span></label>
          <input type="date" name="appointment_date" class="form-control" required value="<?= htmlspecialchars($appt['appointment_date'],ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Time <span class="required">*</span></label>
          <input type="time" name="appointment_time" class="form-control" required value="<?= htmlspecialchars($appt['appointment_time'],ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <?php foreach(['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $appt['status']===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Reason</label>
          <input type="text" name="reason" class="form-control" value="<?= htmlspecialchars($appt['reason']??'',ENT_QUOTES) ?>">
        </div>
        <div class="form-group span-2">
          <label class="form-label">Notes</label>
          <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($appt['notes']??'',ENT_QUOTES) ?></textarea>
        </div>
      </div>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
      <a href="index.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Appointment</button>
    </div>
  </form>
</div>
</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
