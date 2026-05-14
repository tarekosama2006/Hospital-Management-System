<?php
/**
 * Book Appointment
 */
$pageTitle   = 'Book Appointment';
$activePage  = 'appointments';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Appointments','url'=>'/hospital_management_system/appointments/index.php'],['label'=>'Book','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo      = db();
$patients = $pdo->query("SELECT id, full_name, patient_number FROM patients WHERE status=1 ORDER BY full_name")->fetchAll();
$doctors  = $pdo->query("SELECT id, name, specialization FROM doctors WHERE status=1 ORDER BY name")->fetchAll();
$errors   = [];

// Pre-fill from query params
$prePatient = (int)($_GET['patient_id'] ?? 0);
$preDoctor  = (int)($_GET['doctor_id']  ?? 0);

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
    if (!$apptDate)  $errors[] = 'Appointment date is required.';
    if (!$apptTime)  $errors[] = 'Appointment time is required.';

    if (empty($errors)) {
        $apptNum = generateNumber('APT', 'appointments', 'appointment_number');
        $stmt = $pdo->prepare("INSERT INTO appointments (appointment_number,patient_id,doctor_id,appointment_date,appointment_time,reason,notes,status,created_by) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$apptNum,$patientId,$doctorId,$apptDate,$apptTime,$reason,$notes,$status,currentUserId()]);
        setFlash('success', "Appointment $apptNum booked successfully!");
        redirect('/hospital_management_system/appointments/index.php');
    }
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-calendar-plus text-primary"></i> Book Appointment</h1>
    <p class="page-subtitle">Schedule a new patient appointment</p>
  </div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card" style="max-width:800px;margin:0 auto;">
  <div class="card-header"><h5 class="card-title"><i class="fas fa-calendar text-primary"></i> Appointment Details</h5></div>
  <div class="card-body">
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Patient <span class="required">*</span></label>
          <select name="patient_id" class="form-control" required id="patientSelect">
            <option value="">— Select Patient —</option>
            <?php foreach ($patients as $pat): ?>
            <option value="<?= $pat['id'] ?>" <?= (($_POST['patient_id']??$prePatient)==$pat['id'])?'selected':'' ?>>
              <?= htmlspecialchars($pat['full_name'].' ('.$pat['patient_number'].')',ENT_QUOTES) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Doctor <span class="required">*</span></label>
          <select name="doctor_id" class="form-control" required id="doctorSelect" onchange="updateFee(this)">
            <option value="">— Select Doctor —</option>
            <?php foreach ($doctors as $doc): ?>
            <option value="<?= $doc['id'] ?>"
                    data-fee="<?= $pdo->prepare('SELECT consultation_fees FROM doctors WHERE id=?') ? '' : '' ?>"
                    <?= (($_POST['doctor_id']??$preDoctor)==$doc['id'])?'selected':'' ?>>
              Dr. <?= htmlspecialchars($doc['name'].' — '.$doc['specialization'],ENT_QUOTES) ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Date <span class="required">*</span></label>
          <input type="date" name="appointment_date" class="form-control" required
                 min="<?= date('Y-m-d') ?>"
                 value="<?= htmlspecialchars($_POST['appointment_date']??date('Y-m-d'),ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Time <span class="required">*</span></label>
          <input type="time" name="appointment_time" class="form-control" required
                 value="<?= htmlspecialchars($_POST['appointment_time']??'09:00',ENT_QUOTES) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" class="form-control">
            <?php foreach(['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= ($_POST['status']??'Pending')===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Reason for Visit</label>
          <input type="text" name="reason" class="form-control" placeholder="General checkup, fever…"
                 value="<?= htmlspecialchars($_POST['reason']??'',ENT_QUOTES) ?>">
        </div>
        <div class="form-group span-2">
          <label class="form-label">Additional Notes</label>
          <textarea name="notes" class="form-control" rows="3" placeholder="Any special instructions or notes…"><?= htmlspecialchars($_POST['notes']??'',ENT_QUOTES) ?></textarea>
        </div>
      </div>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
      <a href="index.php" class="btn btn-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary"><i class="fas fa-calendar-check"></i> Book Appointment</button>
    </div>
  </form>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
