<?php
/**
 * Doctor Profile
 */
$pageTitle   = 'Doctor Profile';
$activePage  = 'doctors';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Doctors','url'=>'/hospital_management_system/doctor/index.php'],['label'=>'Profile','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT d.*,dep.name AS department_name FROM doctors d LEFT JOIN departments dep ON dep.id=d.department_id WHERE d.id=? LIMIT 1");
$stmt->execute([$id]);
$doctor = $stmt->fetch();
if (!$doctor) { setFlash('error','Doctor not found.'); redirect('/hospital_management_system/doctor/index.php'); }

// Upcoming appointments
$appts = $pdo->prepare("
    SELECT a.*,p.full_name AS patient_name FROM appointments a
    JOIN patients p ON p.id=a.patient_id
    WHERE a.doctor_id=? ORDER BY a.appointment_date DESC LIMIT 10
");
$appts->execute([$id]);
$appointments = $appts->fetchAll();

$totalAppts = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=?");
$totalAppts->execute([$id]);
$apptCount = $totalAppts->fetchColumn();

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-user-md text-primary"></i> Doctor Profile</h1>
    <p class="page-subtitle"><?= htmlspecialchars($doctor['name'], ENT_QUOTES) ?></p>
  </div>
  <div style="display:flex;gap:10px;">
    <?php if (hasRole('admin')): ?>
    <a href="edit.php?id=<?= $id ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
    <?php endif; ?>
    <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;align-items:start;">
  <!-- Profile -->
  <div class="card">
    <div style="background:linear-gradient(135deg,#2563EB,#1E40AF);padding:30px 20px;text-align:center;border-radius:var(--radius) var(--radius) 0 0;">
      <img src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($doctor['avatar']??'default_doctor.png',ENT_QUOTES) ?>"
           onerror="this.src='/hospital_management_system/assets/images/default_doctor.png'"
           style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid #fff;margin-bottom:12px;">
      <div style="color:#fff;font-size:18px;font-weight:700;"><?= htmlspecialchars($doctor['name'],ENT_QUOTES) ?></div>
      <div style="color:rgba(255,255,255,.8);font-size:13px;"><?= htmlspecialchars($doctor['specialization'],ENT_QUOTES) ?></div>
      <?php if ($doctor['department_name']): ?>
      <div style="margin-top:8px;"><span style="background:rgba(255,255,255,.2);color:#fff;padding:3px 12px;border-radius:20px;font-size:11.5px;"><?= htmlspecialchars($doctor['department_name'],ENT_QUOTES) ?></span></div>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <!-- Stats -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">
        <div style="background:var(--bg);border-radius:8px;padding:12px;text-align:center;">
          <div style="font-size:22px;font-weight:800;color:var(--primary);"><?= $apptCount ?></div>
          <div style="font-size:11px;color:var(--text-muted);">Total Appointments</div>
        </div>
        <div style="background:var(--bg);border-radius:8px;padding:12px;text-align:center;">
          <div style="font-size:22px;font-weight:800;color:var(--success);"><?= $doctor['experience_years'] ?? 0 ?></div>
          <div style="font-size:11px;color:var(--text-muted);">Years Exp.</div>
        </div>
      </div>
      <!-- Contact -->
      <?php
      $info = [
        ['fas fa-phone','Phone', $doctor['phone'] ?? '—'],
        ['fas fa-envelope','Email', $doctor['email'] ?? '—'],
        ['fas fa-graduation-cap','Qualification', $doctor['qualification'] ?? '—'],
        ['fas fa-dollar-sign','Consult Fee', '$'.number_format($doctor['consultation_fees']??0,2)],
        ['fas fa-calendar','Available Days', $doctor['available_days'] ?? '—'],
        ['fas fa-clock','Hours', ($doctor['available_from']&&$doctor['available_to'])
          ? date('h:i A',strtotime($doctor['available_from'])).'-'.date('h:i A',strtotime($doctor['available_to']))
          : '—'],
      ];
      foreach ($info as [$icon,$label,$val]): ?>
      <div style="display:flex;align-items:flex-start;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px;">
        <i class="<?= $icon ?>" style="color:var(--primary);width:16px;margin-top:2px;"></i>
        <div><div style="font-size:10.5px;color:var(--text-muted);text-transform:uppercase;font-weight:700;"><?= $label ?></div>
        <div><?= htmlspecialchars($val,ENT_QUOTES) ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($doctor['bio']): ?>
    <div class="card-footer">
      <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">About</div>
      <p style="font-size:13px;"><?= nl2br(htmlspecialchars($doctor['bio'],ENT_QUOTES)) ?></p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Appointments -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title"><i class="fas fa-calendar-check text-success"></i> Appointments</h5>
      <a href="/hospital_management_system/appointments/add.php?doctor_id=<?= $id ?>" class="btn btn-sm btn-success"><i class="fas fa-plus"></i> Book</a>
    </div>
    <div class="card-body" style="padding:0;">
      <div class="table-container">
        <table>
          <thead><tr><th>Patient</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($appointments)): ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:30px;">No appointments yet</td></tr>
            <?php else: ?>
            <?php foreach($appointments as $a): ?>
            <tr>
              <td><strong><?= htmlspecialchars($a['patient_name'],ENT_QUOTES) ?></strong></td>
              <td><?= date('M d, Y',strtotime($a['appointment_date'])) ?></td>
              <td><?= date('h:i A',strtotime($a['appointment_time'])) ?></td>
              <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($a['reason']??'—',ENT_QUOTES) ?></td>
              <td><span class="badge status-<?= strtolower($a['status']) ?>"><?= $a['status'] ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card-footer"><a href="/hospital_management_system/appointments/index.php?doctor_id=<?= $id ?>" class="text-primary fw-semibold">View all →</a></div>
  </div>
</div>
</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
