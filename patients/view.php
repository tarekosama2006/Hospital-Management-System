<?php
/**
 * View Patient Profile
 */
$pageTitle   = 'Patient Profile';
$activePage  = 'patients';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Patients','url'=>'/hospital_management_system/patients/index.php'],['label'=>'Profile','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$patient = $stmt->fetch();
if (!$patient) { setFlash('error','Patient not found.'); redirect('/hospital_management_system/patients/index.php'); }

// Appointments
$appts = $pdo->prepare("
    SELECT a.*, d.name AS doctor_name, d.specialization
    FROM appointments a JOIN doctors d ON d.id = a.doctor_id
    WHERE a.patient_id = ? ORDER BY a.appointment_date DESC LIMIT 10
");
$appts->execute([$id]);
$appointments = $appts->fetchAll();

// Bills
$bills = $pdo->prepare("SELECT * FROM bills WHERE patient_id = ? ORDER BY created_at DESC LIMIT 10");
$bills->execute([$id]);
$billList = $bills->fetchAll();

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-user-circle text-primary"></i> Patient Profile</h1>
    <p class="page-subtitle">Detailed view for <?= htmlspecialchars($patient['full_name'], ENT_QUOTES) ?></p>
  </div>
  <div style="display:flex;gap:10px;">
    <a href="edit.php?id=<?= $id ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit</a>
    <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;align-items:start;">
  <!-- Profile Card -->
  <div class="card">
    <div class="card-body profile-card">
      <img class="profile-img"
           src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($patient['avatar'], ENT_QUOTES) ?>"
           onerror="this.src='/hospital_management_system/assets/images/default_patient.png'" alt="">
      <div class="profile-name"><?= htmlspecialchars($patient['full_name'], ENT_QUOTES) ?></div>
      <div class="profile-role"><?= htmlspecialchars($patient['patient_number'], ENT_QUOTES) ?></div>

      <div style="display:flex;gap:8px;justify-content:center;margin:12px 0;">
        <span class="badge badge-info"><?= $patient['gender'] ?></span>
        <span class="badge badge-danger"><?= $patient['blood_group'] ?></span>
        <?php if ($patient['age']): ?><span class="badge badge-secondary"><?= $patient['age'] ?> yrs</span><?php endif; ?>
      </div>

      <div style="text-align:left;margin-top:16px;">
        <?php
        $details = [
          ['fas fa-phone', $patient['phone'] ?? '—'],
          ['fas fa-envelope', $patient['email'] ?? '—'],
          ['fas fa-map-marker-alt', $patient['address'] ? substr($patient['address'],0,50).'…' : '—'],
          ['fas fa-calendar', $patient['dob'] ? date('M d, Y', strtotime($patient['dob'])) : '—'],
        ];
        foreach ($details as [$icon, $val]): ?>
        <div style="display:flex;align-items:flex-start;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px;">
          <i class="<?= $icon ?>" style="color:var(--primary);width:16px;margin-top:2px;"></i>
          <span><?= htmlspecialchars($val, ENT_QUOTES) ?></span>
        </div>
        <?php endforeach; ?>
      </div>

      <?php if ($patient['emergency_contact_name']): ?>
      <div style="margin-top:14px;background:var(--danger-light);border-radius:8px;padding:10px 12px;text-align:left;">
        <div style="font-size:11px;font-weight:700;color:var(--danger);margin-bottom:4px;text-transform:uppercase;">Emergency Contact</div>
        <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($patient['emergency_contact_name'], ENT_QUOTES) ?></div>
        <div style="font-size:12px;color:var(--text-light);"><?= htmlspecialchars($patient['emergency_contact_phone'] ?? '', ENT_QUOTES) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Right Column -->
  <div style="display:flex;flex-direction:column;gap:20px;">
    <!-- Medical Info -->
    <div class="card">
      <div class="card-header"><h5 class="card-title"><i class="fas fa-notes-medical text-primary"></i> Medical Information</h5></div>
      <div class="card-body">
        <div class="form-grid">
          <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:6px;">Medical History</div>
            <p style="font-size:13.5px;"><?= nl2br(htmlspecialchars($patient['medical_history'] ?? 'None reported', ENT_QUOTES)) ?></p>
          </div>
          <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:6px;">Allergies</div>
            <p style="font-size:13.5px;"><?= htmlspecialchars($patient['allergies'] ?? 'None reported', ENT_QUOTES) ?></p>
          </div>
        </div>
      </div>
    </div>

    <!-- Appointments -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title"><i class="fas fa-calendar-check text-success"></i> Appointments</h5>
        <a href="/hospital_management_system/appointments/add.php?patient_id=<?= $id ?>" class="btn btn-sm btn-success"><i class="fas fa-plus"></i> Book</a>
      </div>
      <div class="card-body" style="padding:0;">
        <div class="table-container">
          <table>
            <thead><tr><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
            <tbody>
              <?php if (empty($appointments)): ?>
              <tr><td colspan="4" class="text-center text-muted" style="padding:20px;">No appointments</td></tr>
              <?php else: ?>
              <?php foreach ($appointments as $a): ?>
              <tr>
                <td>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($a['doctor_name'], ENT_QUOTES) ?></div>
                  <div style="font-size:11.5px;color:var(--text-light);"><?= htmlspecialchars($a['specialization'], ENT_QUOTES) ?></div>
                </td>
                <td><?= date('M d, Y', strtotime($a['appointment_date'])) ?></td>
                <td><?= date('h:i A', strtotime($a['appointment_time'])) ?></td>
                <td><span class="badge status-<?= strtolower($a['status']) ?>"><?= $a['status'] ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Bills -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title"><i class="fas fa-file-invoice-dollar text-warning"></i> Billing History</h5>
        <a href="/hospital_management_system/billing/add.php?patient_id=<?= $id ?>" class="btn btn-sm btn-warning"><i class="fas fa-plus"></i> New Bill</a>
      </div>
      <div class="card-body" style="padding:0;">
        <div class="table-container">
          <table>
            <thead><tr><th>Bill #</th><th>Date</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
            <tbody>
              <?php if (empty($billList)): ?>
              <tr><td colspan="5" class="text-center text-muted" style="padding:20px;">No bills</td></tr>
              <?php else: ?>
              <?php foreach ($billList as $b): ?>
              <tr>
                <td><strong><?= htmlspecialchars($b['bill_number'], ENT_QUOTES) ?></strong></td>
                <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
                <td>$<?= number_format($b['total_amount'], 2) ?></td>
                <td>$<?= number_format($b['paid_amount'], 2) ?></td>
                <td><span class="badge pay-<?= strtolower($b['payment_status']) ?>"><?= $b['payment_status'] ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
