<?php
/**
 * Reports Module
 */

$pageTitle   = 'Reports';
$activePage  = 'reports';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Reports','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin(); requireRole(['admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';


$pdo = db();

// Date range filter
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$type = $_GET['type'] ?? 'patients';

// ── Data based on type ──────────────────────────────────
switch ($type) {
    case 'doctors':
        $stmt = $pdo->prepare("
            SELECT d.name, d.specialization, d.phone, d.email,
                   COUNT(a.id) AS total_appointments,
                   SUM(CASE WHEN a.status='Completed' THEN 1 ELSE 0 END) AS completed,
                   dep.name AS department
            FROM doctors d
            LEFT JOIN appointments a ON a.doctor_id=d.id AND a.appointment_date BETWEEN ? AND ?
            LEFT JOIN departments dep ON dep.id=d.department_id
            WHERE d.status=1
            GROUP BY d.id ORDER BY total_appointments DESC
        ");
        $stmt->execute([$from, $to]);
        $data = $stmt->fetchAll();
        break;

    case 'appointments':
        $stmt = $pdo->prepare("
            SELECT a.appointment_number, p.full_name AS patient, d.name AS doctor,
                   a.appointment_date, a.appointment_time, a.status, a.reason
            FROM appointments a
            JOIN patients p ON p.id=a.patient_id
            JOIN doctors  d ON d.id=a.doctor_id
            WHERE a.appointment_date BETWEEN ? AND ?
            ORDER BY a.appointment_date DESC
        ");
        $stmt->execute([$from, $to]);
        $data = $stmt->fetchAll();
        break;

    case 'revenue':
        $stmt = $pdo->prepare("
            SELECT b.bill_number, p.full_name AS patient, b.total_amount,
                   b.paid_amount, b.due_amount, b.payment_status, b.payment_method,
                   DATE(b.created_at) AS bill_date
            FROM bills b JOIN patients p ON p.id=b.patient_id
            WHERE DATE(b.created_at) BETWEEN ? AND ?
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$from, $to]);
        $data = $stmt->fetchAll();
        $totalRev  = array_sum(array_column($data,'paid_amount'));
        $totalDue  = array_sum(array_column($data,'due_amount'));
        break;

    default: // patients
        $stmt = $pdo->prepare("
            SELECT p.patient_number, p.full_name, p.gender, p.age, p.blood_group, p.phone,
                   COUNT(a.id) AS appointments,
                   DATE(p.created_at) AS registered
            FROM patients p
            LEFT JOIN appointments a ON a.patient_id=p.id
            WHERE p.status=1 AND DATE(p.created_at) BETWEEN ? AND ?
            GROUP BY p.id ORDER BY p.created_at DESC
        ");
        $stmt->execute([$from, $to]);
        $data = $stmt->fetchAll();
        break;
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-chart-bar text-primary"></i> Reports</h1>
    <p class="page-subtitle">Generate and export reports</p>
  </div>
  <button onclick="window.print()" class="btn btn-success no-print"><i class="fas fa-print"></i> Print Report</button>
</div>

<!-- Filters -->
<div class="card mb-4 no-print">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" class="search-bar">
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <label style="font-weight:600;font-size:13px;">Report Type:</label>
        <?php foreach(['patients'=>'Patients','doctors'=>'Doctors','appointments'=>'Appointments','revenue'=>'Revenue'] as $val=>$lbl): ?>
        <label style="display:flex;align-items:center;gap:5px;font-size:13px;cursor:pointer;background:var(--bg);padding:7px 14px;border-radius:20px;border:1.5px solid <?= $type===$val?'var(--primary)':'var(--border)' ?>;color:<?= $type===$val?'var(--primary)':'var(--text)' ?>;">
          <input type="radio" name="type" value="<?= $val ?>" <?= $type===$val?'checked':'' ?> style="display:none;" onchange="this.form.submit()">
          <?= $lbl ?>
        </label>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;">
        <label style="font-weight:600;font-size:13px;">Date Range:</label>
        <input type="date" name="from" class="form-control" style="width:auto;" value="<?= $from ?>">
        <span>to</span>
        <input type="date" name="to" class="form-control" style="width:auto;" value="<?= $to ?>">
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Generate</button>
        <a href="?type=<?= $type ?>" class="btn btn-secondary"><i class="fas fa-redo"></i> Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Report Output -->
<div class="card">
  <div class="card-header">
    <h5 class="card-title">
      <i class="fas fa-table text-primary"></i>
      <?= ucfirst($type) ?> Report — <?= date('M d, Y', strtotime($from)) ?> to <?= date('M d, Y', strtotime($to)) ?>
    </h5>
    <span class="badge badge-primary"><?= count($data) ?> records</span>
  </div>

  <?php if ($type === 'revenue' && !empty($data)): ?>
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;padding:16px 20px;border-bottom:1px solid var(--border);">
    <div style="background:var(--success-light);border-radius:8px;padding:14px;text-align:center;">
      <div style="font-size:20px;font-weight:800;color:var(--success);">$<?= number_format($totalRev,2) ?></div>
      <div style="font-size:12px;color:var(--text-muted);">Total Collected</div>
    </div>
    <div style="background:var(--danger-light);border-radius:8px;padding:14px;text-align:center;">
      <div style="font-size:20px;font-weight:800;color:var(--danger);">$<?= number_format($totalDue,2) ?></div>
      <div style="font-size:12px;color:var(--text-muted);">Total Due</div>
    </div>
    <div style="background:var(--primary-light);border-radius:8px;padding:14px;text-align:center;">
      <div style="font-size:20px;font-weight:800;color:var(--primary);"><?= count($data) ?></div>
      <div style="font-size:12px;color:var(--text-muted);">Total Bills</div>
    </div>
  </div>
  <?php endif; ?>

  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <?php if (empty($data)): ?>
        <div class="empty-state"><i class="fas fa-search"></i><h3>No data found for this period</h3></div>
      <?php elseif ($type === 'patients'): ?>
      <table>
        <thead><tr><th>#</th><th>Patient ID</th><th>Name</th><th>Gender</th><th>Age</th><th>Blood Group</th><th>Phone</th><th>Appointments</th><th>Registered</th></tr></thead>
        <tbody>
          <?php foreach ($data as $i => $r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($r['patient_number'],ENT_QUOTES) ?></td>
            <td><strong><?= htmlspecialchars($r['full_name'],ENT_QUOTES) ?></strong></td>
            <td><?= $r['gender'] ?></td>
            <td><?= $r['age'] ? $r['age'].' yrs' : '—' ?></td>
            <td><span class="badge badge-danger"><?= $r['blood_group'] ?></span></td>
            <td><?= htmlspecialchars($r['phone']??'—',ENT_QUOTES) ?></td>
            <td><?= $r['appointments'] ?></td>
            <td><?= date('M d, Y', strtotime($r['registered'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <?php elseif ($type === 'doctors'): ?>
      <table>
        <thead><tr><th>#</th><th>Name</th><th>Specialization</th><th>Department</th><th>Phone</th><th>Total Appts</th><th>Completed</th></tr></thead>
        <tbody>
          <?php foreach ($data as $i => $r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($r['name'],ENT_QUOTES) ?></strong></td>
            <td><?= htmlspecialchars($r['specialization'],ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($r['department']??'—',ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($r['phone']??'—',ENT_QUOTES) ?></td>
            <td><?= $r['total_appointments'] ?></td>
            <td><span class="badge badge-success"><?= $r['completed'] ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <?php elseif ($type === 'appointments'): ?>
      <table>
        <thead><tr><th>#</th><th>Appt. No.</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Reason</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($data as $i => $r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($r['appointment_number'],ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($r['patient'],ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($r['doctor'],ENT_QUOTES) ?></td>
            <td><?= date('M d, Y', strtotime($r['appointment_date'])) ?></td>
            <td><?= date('h:i A', strtotime($r['appointment_time'])) ?></td>
            <td><?= htmlspecialchars($r['reason']??'—',ENT_QUOTES) ?></td>
            <td><span class="badge status-<?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <?php elseif ($type === 'revenue'): ?>
      <table>
        <thead><tr><th>#</th><th>Bill No.</th><th>Patient</th><th>Date</th><th>Total</th><th>Paid</th><th>Due</th><th>Method</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($data as $i => $r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($r['bill_number'],ENT_QUOTES) ?></td>
            <td><?= htmlspecialchars($r['patient'],ENT_QUOTES) ?></td>
            <td><?= date('M d, Y', strtotime($r['bill_date'])) ?></td>
            <td>$<?= number_format($r['total_amount'],2) ?></td>
            <td style="color:var(--success);">$<?= number_format($r['paid_amount'],2) ?></td>
            <td style="color:var(--danger);">$<?= number_format($r['due_amount'],2) ?></td>
            <td><?= htmlspecialchars($r['payment_method']??'Cash',ENT_QUOTES) ?></td>
            <td><span class="badge pay-<?= strtolower($r['payment_status']) ?>"><?= $r['payment_status'] ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
