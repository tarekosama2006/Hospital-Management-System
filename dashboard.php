<?php
/**
 * Main Dashboard
 * Hospital Management System
 */
$pageTitle      = 'Dashboard';
$activePage     = 'dashboard';
$currentPageTitle = 'Dashboard';
$breadcrumbs    = [['label' => 'Dashboard', 'url' => '#']];

require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$pdo = db();

// ── Stats ──────────────────────────────────────────
$totalPatients    = $pdo->query("SELECT COUNT(*) FROM patients WHERE status = 1")->fetchColumn();
$totalDoctors     = $pdo->query("SELECT COUNT(*) FROM doctors WHERE status = 1")->fetchColumn();
$totalAppointments= $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$totalRevenue     = $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM bills")->fetchColumn();

// Today's appointments
$today = date('Y-m-d');
$stmtToday = $pdo->prepare("
    SELECT a.*, p.full_name AS patient_name, p.phone AS patient_phone,
           d.name AS doctor_name, d.specialization
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN doctors  d ON d.id = a.doctor_id
    WHERE a.appointment_date = ?
    ORDER BY a.appointment_time ASC
    LIMIT 8
");
$stmtToday->execute([$today]);
$todayAppointments = $stmtToday->fetchAll();
$todayCount = count($todayAppointments);

// Recent patients
$recentPatients = $pdo->query("
    SELECT * FROM patients WHERE status = 1
    ORDER BY created_at DESC LIMIT 6
")->fetchAll();

// Monthly revenue for chart (last 7 months)
$revenueData   = [];
$revenueLabels = [];
for ($i = 6; $i >= 0; $i--) {
    $month       = date('Y-m', strtotime("-$i months"));
    $label       = date('M Y', strtotime("-$i months"));
    $stmt        = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM bills WHERE DATE_FORMAT(created_at,'%Y-%m') = ?");
    $stmt->execute([$month]);
    $revenueData[]   = (float)$stmt->fetchColumn();
    $revenueLabels[] = $label;
}

// Appointment status distribution
$apptStatusData = [];
foreach (['Pending','Confirmed','Completed','Cancelled'] as $s) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE status = ?");
    $stmt->execute([$s]);
    $apptStatusData[$s] = (int)$stmt->fetchColumn();
}

// Monthly new patients (last 6 months)
$patientData   = [];
$patientLabels = [];
for ($i = 5; $i >= 0; $i--) {
    $month  = date('Y-m', strtotime("-$i months"));
    $label  = date('M', strtotime("-$i months"));
    $stmt   = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE DATE_FORMAT(created_at,'%Y-%m') = ?");
    $stmt->execute([$month]);
    $patientData[]   = (int)$stmt->fetchColumn();
    $patientLabels[] = $label;
}

// Pending bills
$pendingBills = $pdo->query("SELECT COUNT(*) FROM bills WHERE payment_status != 'Paid'")->fetchColumn();

?>

<div class="main-content">
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="page-content">

<!-- Flash Message -->
<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type'] === 'error' ? 'error' : 'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header">
  <div>
    <h1 class="page-title">Welcome back, <?= explode(' ', currentUserName())[0] ?> 👋</h1>
    <p class="page-subtitle">Here's what's happening at the hospital today — <?= date('l, F j, Y') ?></p>
  </div>
  <a href="/hospital_management_system/appointments/add.php" class="btn btn-primary">
    <i class="fas fa-plus"></i> New Appointment
  </a>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-procedures"></i></div>
    <div class="stat-info">
      <div class="stat-number"><?= number_format($totalPatients) ?></div>
      <div class="stat-label">Total Patients</div>
      <div class="stat-change up"><i class="fas fa-arrow-up"></i> Active records</div>
    </div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-user-md"></i></div>
    <div class="stat-info">
      <div class="stat-number"><?= number_format($totalDoctors) ?></div>
      <div class="stat-label">Total Doctors</div>
      <div class="stat-change up"><i class="fas fa-check-circle"></i> All active</div>
    </div>
  </div>
  <div class="stat-card orange">
    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
    <div class="stat-info">
      <div class="stat-number"><?= number_format($totalAppointments) ?></div>
      <div class="stat-label">Total Appointments</div>
      <div class="stat-change"><i class="fas fa-calendar-day"></i> <?= $todayCount ?> today</div>
    </div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
    <div class="stat-info">
      <div class="stat-number">$<?= number_format($totalRevenue, 0) ?></div>
      <div class="stat-label">Total Revenue</div>
      <div class="stat-change <?= $pendingBills > 0 ? 'down' : 'up' ?>">
        <i class="fas fa-<?= $pendingBills > 0 ? 'exclamation-circle' : 'check-circle' ?>"></i>
        <?= $pendingBills ?> pending bills
      </div>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div class="card mb-5">
  <div class="card-header"><h5 class="card-title"><i class="fas fa-bolt text-warning"></i> Quick Actions</h5></div>
  <div class="card-body">
    <div class="quick-actions">
      <a href="/hospital_management_system/patients/add.php" class="quick-action">
        <i class="fas fa-user-plus text-primary"></i><span>Add Patient</span>
      </a>
      <a href="/hospital_management_system/appointments/add.php" class="quick-action">
        <i class="fas fa-calendar-plus text-success"></i><span>Book Appointment</span>
      </a>
      <a href="/hospital_management_system/doctor/add.php" class="quick-action">
        <i class="fas fa-user-md text-info"></i><span>Add Doctor</span>
      </a>
      <a href="/hospital_management_system/billing/add.php" class="quick-action">
        <i class="fas fa-file-invoice-dollar text-warning"></i><span>Generate Bill</span>
      </a>
      <a href="/hospital_management_system/reports/index.php" class="quick-action">
        <i class="fas fa-chart-bar text-danger"></i><span>View Reports</span>
      </a>
      <a href="/hospital_management_system/settings/index.php" class="quick-action">
        <i class="fas fa-cog" style="color:#8B5CF6;"></i><span>Settings</span>
      </a>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div class="dashboard-grid mb-5">
  <!-- Revenue Chart -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title"><i class="fas fa-chart-line text-primary"></i> Revenue Overview</h5>
      <span class="badge badge-primary">Last 7 Months</span>
    </div>
    <div class="card-body">
      <div class="chart-wrap"><canvas id="revenueChart"></canvas></div>
    </div>
  </div>

  <!-- Appointment Distribution -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title"><i class="fas fa-chart-pie text-success"></i> Appointments</h5>
      <span class="badge badge-success">By Status</span>
    </div>
    <div class="card-body">
      <div class="chart-wrap" style="height:260px;"><canvas id="apptChart"></canvas></div>
    </div>
  </div>
</div>

<!-- Patients Chart + Today's Appointments -->
<div class="dashboard-grid mb-5">
  <!-- New Patients Chart -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title"><i class="fas fa-chart-bar text-warning"></i> New Patients</h5>
      <span class="badge badge-warning">Last 6 Months</span>
    </div>
    <div class="card-body">
      <div class="chart-wrap"><canvas id="patientChart"></canvas></div>
    </div>
  </div>

  <!-- Today's Appointments -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title"><i class="fas fa-calendar-day text-danger"></i> Today's Appointments</h5>
      <span class="badge badge-danger"><?= $todayCount ?> scheduled</span>
    </div>
    <div class="card-body" style="padding:0; max-height:300px; overflow-y:auto;">
      <?php if (empty($todayAppointments)): ?>
        <div class="empty-state">
          <i class="fas fa-calendar-times"></i>
          <h3>No appointments today</h3>
        </div>
      <?php else: ?>
        <div style="padding:8px 0;">
          <?php foreach ($todayAppointments as $appt): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px 16px;border-bottom:1px solid var(--border);">
            <div style="width:44px;height:44px;border-radius:50%;background:var(--primary-light);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="fas fa-user" style="color:var(--primary);"></i>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= htmlspecialchars($appt['patient_name'], ENT_QUOTES) ?>
              </div>
              <div style="font-size:12px;color:var(--text-light);">
                Dr. <?= htmlspecialchars($appt['doctor_name'], ENT_QUOTES) ?> &mdash; <?= date('h:i A', strtotime($appt['appointment_time'])) ?>
              </div>
            </div>
            <span class="badge status-<?= strtolower($appt['status']) ?>"><?= $appt['status'] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="card-footer">
      <a href="/hospital_management_system/appointments/index.php" class="text-primary fw-semibold">View all appointments →</a>
    </div>
  </div>
</div>

<!-- Recent Patients Table -->
<div class="card">
  <div class="card-header">
    <h5 class="card-title"><i class="fas fa-clock text-primary"></i> Recent Patients</h5>
    <a href="/hospital_management_system/patients/index.php" class="btn btn-sm btn-outline-primary">View All</a>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>Patient</th>
            <th>Blood Group</th>
            <th>Phone</th>
            <th>Registered</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentPatients as $p): ?>
          <tr>
            <td>
              <div class="table-avatar">
                <img src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($p['avatar'], ENT_QUOTES) ?>"
                     onerror="this.src='/hospital_management_system/assets/images/default_patient.png'" alt="">
                <div class="ta-info">
                  <div class="ta-name"><?= htmlspecialchars($p['full_name'], ENT_QUOTES) ?></div>
                  <div class="ta-sub"><?= htmlspecialchars($p['patient_number'], ENT_QUOTES) ?></div>
                </div>
              </div>
            </td>
            <td><span class="badge badge-danger"><?= htmlspecialchars($p['blood_group'], ENT_QUOTES) ?></span></td>
            <td><?= htmlspecialchars($p['phone'] ?? '—', ENT_QUOTES) ?></td>
            <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
            <td>
              <div class="table-actions">
                <a href="/hospital_management_system/patients/view.php?id=<?= $p['id'] ?>" class="action-btn view" title="View"><i class="fas fa-eye"></i></a>
                <a href="/hospital_management_system/patients/edit.php?id=<?= $p['id'] ?>" class="action-btn edit" title="Edit"><i class="fas fa-edit"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($recentPatients)): ?>
          <tr><td colspan="5" class="text-center text-muted" style="padding:30px;">No patients found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div><!-- end page-content -->
</div><!-- end main-content -->
</div><!-- end wrapper -->

<!-- Chart.js -->
<script>
const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';

// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueGradient = revenueCtx.createLinearGradient(0,0,0,280);
revenueGradient.addColorStop(0, 'rgba(37,99,235,.3)');
revenueGradient.addColorStop(1, 'rgba(37,99,235,.0)');

new Chart(revenueCtx, {
  type: 'line',
  data: {
    labels: <?= json_encode($revenueLabels) ?>,
    datasets: [{
      label: 'Revenue ($)',
      data: <?= json_encode($revenueData) ?>,
      borderColor: '#2563EB',
      backgroundColor: revenueGradient,
      borderWidth: 2.5,
      fill: true,
      tension: .4,
      pointBackgroundColor: '#2563EB',
      pointRadius: 4,
      pointHoverRadius: 6,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,.12)' }, ticks: { callback: v => '$'+v.toLocaleString() } },
      x: { grid: { display: false } }
    }
  }
});

// Appointment Doughnut
new Chart(document.getElementById('apptChart').getContext('2d'), {
  type: 'doughnut',
  data: {
    labels: ['Pending','Confirmed','Completed','Cancelled'],
    datasets: [{
      data: [<?= $apptStatusData['Pending'] ?>, <?= $apptStatusData['Confirmed'] ?>, <?= $apptStatusData['Completed'] ?>, <?= $apptStatusData['Cancelled'] ?>],
      backgroundColor: ['#F59E0B','#3B82F6','#10B981','#EF4444'],
      borderWidth: 0,
      hoverOffset: 6,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
      legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } }
    }
  }
});

// Patient Bar
new Chart(document.getElementById('patientChart').getContext('2d'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($patientLabels) ?>,
    datasets: [{
      label: 'New Patients',
      data: <?= json_encode($patientData) ?>,
      backgroundColor: 'rgba(16,185,129,.75)',
      borderRadius: 6,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,.12)' }, ticks: { stepSize: 1 } },
      x: { grid: { display: false } }
    }
  }
});
</script>

<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
