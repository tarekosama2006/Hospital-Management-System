<?php
/**
 * Appointments List
 */
$pageTitle   = 'Appointments';
$activePage  = 'appointments';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Appointments','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo    = db();
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$date   = $_GET['date']   ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 12; $offset = ($page-1)*$limit;

$where  = "WHERE 1=1";
$params = [];
if ($search) { $where .= " AND (p.full_name LIKE ? OR d.name LIKE ? OR a.appointment_number LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like;$params[]=$like; }
if ($status) { $where .= " AND a.status = ?"; $params[] = $status; }
if ($date)   { $where .= " AND a.appointment_date = ?"; $params[] = $date; }

$countQ = $pdo->prepare("SELECT COUNT(*) FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id $where");
$countQ->execute($params);
$total      = $countQ->fetchColumn();
$totalPages = ceil($total/$limit);

$stmt = $pdo->prepare("
    SELECT a.*, p.full_name AS patient_name, p.phone AS patient_phone, p.avatar AS patient_avatar,
           d.name AS doctor_name, d.specialization
    FROM appointments a
    JOIN patients p ON p.id=a.patient_id
    JOIN doctors  d ON d.id=a.doctor_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Counts per status
$statusCounts = [];
foreach (['Pending','Confirmed','Completed','Cancelled'] as $s) {
    $q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE status=?");
    $q->execute([$s]);
    $statusCounts[$s] = $q->fetchColumn();
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-calendar-check text-primary"></i> Appointments</h1>
    <p class="page-subtitle">Manage all appointments — <?= number_format($total) ?> total</p>
  </div>
  <a href="add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Book Appointment</a>
</div>

<!-- Status Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
  <?php
  $statusCards = [
    ['Pending','orange','fas fa-clock'],
    ['Confirmed','blue','fas fa-check-circle'],
    ['Completed','green','fas fa-check-double'],
    ['Cancelled','red','fas fa-times-circle'],
  ];
  foreach ($statusCards as [$s,$color,$icon]): ?>
  <a href="?status=<?= $s ?>" style="text-decoration:none;">
    <div class="stat-card <?= $color ?>" style="cursor:pointer;<?= $status===$s?'border:2px solid var(--primary);':'' ?>">
      <div class="stat-icon"><i class="<?= $icon ?>"></i></div>
      <div class="stat-info">
        <div class="stat-number"><?= $statusCounts[$s] ?></div>
        <div class="stat-label"><?= $s ?></div>
      </div>
    </div>
  </a>
  <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" class="search-bar">
      <div class="search-input-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="search" class="form-control" placeholder="Search patient, doctor, appointment #…" value="<?= htmlspecialchars($search,ENT_QUOTES) ?>">
      </div>
      <select name="status" class="form-control" style="width:auto;min-width:140px;">
        <option value="">All Statuses</option>
        <?php foreach(['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date" class="form-control" style="width:auto;" value="<?= htmlspecialchars($date,ENT_QUOTES) ?>">
      <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
      <a href="?" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <h5 class="card-title">Appointment Records</h5>
    <span class="badge badge-primary"><?= $total ?> Records</span>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Appt. No.</th>
            <th>Patient</th>
            <th>Doctor</th>
            <th>Date & Time</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($appointments)): ?>
          <tr><td colspan="8"><div class="empty-state"><i class="fas fa-calendar-times"></i><h3>No appointments found</h3></div></td></tr>
          <?php else: ?>
          <?php foreach ($appointments as $i => $a): ?>
          <tr>
            <td style="color:var(--text-muted);"><?= $offset+$i+1 ?></td>
            <td><strong style="color:var(--primary);"><?= htmlspecialchars($a['appointment_number'],ENT_QUOTES) ?></strong></td>
            <td>
              <div class="table-avatar">
                <img src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($a['patient_avatar']??'default_patient.png',ENT_QUOTES) ?>"
                     onerror="this.src='/hospital_management_system/assets/images/default_patient.png'" alt="">
                <div class="ta-info">
                  <div class="ta-name"><?= htmlspecialchars($a['patient_name'],ENT_QUOTES) ?></div>
                  <div class="ta-sub"><?= htmlspecialchars($a['patient_phone']??'',ENT_QUOTES) ?></div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600;font-size:13px;">Dr. <?= htmlspecialchars($a['doctor_name'],ENT_QUOTES) ?></div>
              <div style="font-size:11.5px;color:var(--text-light);"><?= htmlspecialchars($a['specialization'],ENT_QUOTES) ?></div>
            </td>
            <td>
              <div style="font-weight:600;"><?= date('M d, Y',strtotime($a['appointment_date'])) ?></div>
              <div style="font-size:12px;color:var(--text-light);"><?= date('h:i A',strtotime($a['appointment_time'])) ?></div>
            </td>
            <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($a['reason']??'',ENT_QUOTES) ?>">
              <?= htmlspecialchars($a['reason'] ?? '—',ENT_QUOTES) ?>
            </td>
            <td>
              <select class="form-control" style="padding:4px 8px;font-size:12px;width:auto;" onchange="updateStatus(<?= $a['id'] ?>, this.value)">
                <?php foreach(['Pending','Confirmed','Completed','Cancelled'] as $s): ?>
                <option value="<?= $s ?>" <?= $a['status']===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <div class="table-actions">
                <a href="edit.php?id=<?= $a['id'] ?>" class="action-btn edit" title="Edit"><i class="fas fa-edit"></i></a>
                <button onclick="deleteAppt(<?= $a['id'] ?>, '<?= addslashes($a['appointment_number']) ?>')" class="action-btn delete" title="Cancel"><i class="fas fa-trash"></i></button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($totalPages > 1): ?>
  <div class="card-footer">
    <div class="pagination">
      <div class="pagination-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit,$total) ?> of <?= $total ?></div>
      <div class="pagination-btns">
        <?php for($pg=1;$pg<=$totalPages;$pg++): ?>
        <a href="?search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&date=<?= urlencode($date) ?>&page=<?= $pg ?>" class="page-btn <?= $pg===$page?'active':'' ?>"><?= $pg ?></a>
        <?php endfor; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function updateStatus(id, status) {
  Ajax.post('/hospital_management_system/ajax/appointments.php', { action: 'update_status', id, status })
    .then(res => {
      if (res.success) Toast.success('Updated!', 'Status changed to ' + status);
      else Toast.error('Error', res.message);
    });
}
function deleteAppt(id, num) {
  confirmAction(`Delete appointment #${num}? This cannot be undone.`, function() {
    Loader.show();
    Ajax.post('/hospital_management_system/ajax/appointments.php', { action: 'delete', id })
      .then(res => { Loader.hide(); if (res.success) { Toast.success('Deleted!', res.message); setTimeout(()=>location.reload(),1200); } else Toast.error('Error', res.message); });
  });
}
</script>
</body></html>
