<?php
/**
 * Patients List
 * Hospital Management System
 */
$pageTitle      = 'Patients';
$activePage     = 'patients';
$currentPageTitle = 'Patients';
$breadcrumbs    = [['label' => 'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Patients','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo    = db();
$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 12;
$offset = ($page - 1) * $limit;

// Build query
$where  = "WHERE status = 1";
$params = [];
if ($search !== '') {
    $where   .= " AND (full_name LIKE ? OR patient_number LIKE ? OR phone LIKE ? OR blood_group LIKE ?)";
    $like     = "%$search%";
    $params   = [$like, $like, $like, $like];
}

$totalRows  = $pdo->prepare("SELECT COUNT(*) FROM patients $where");
$totalRows->execute($params);
$total       = (int)$totalRows->fetchColumn();
$totalPages  = ceil($total / $limit);

$stmt = $pdo->prepare("SELECT * FROM patients $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$patients = $stmt->fetchAll();

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type'] === 'error' ? 'error' : 'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-procedures text-primary"></i> Patients</h1>
    <p class="page-subtitle">Manage all patient records — <?= number_format($total) ?> total</p>
  </div>
  <a href="/hospital_management_system/patients/add.php" class="btn btn-primary">
    <i class="fas fa-user-plus"></i> Add Patient
  </a>
</div>

<!-- Search -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" class="search-bar">
      <div class="search-input-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="search" class="form-control" placeholder="Search by name, ID, phone, blood group…" value="<?= htmlspecialchars($search, ENT_QUOTES) ?>">
      </div>
      <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
      <?php if ($search): ?><a href="?" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
      <a href="/hospital_management_system/patients/add.php" class="btn btn-success ms-auto">
        <i class="fas fa-plus"></i> New Patient
      </a>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <h5 class="card-title">Patient Records</h5>
    <span class="badge badge-primary"><?= $total ?> Patients</span>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Patient</th>
            <th>Gender</th>
            <th>Age</th>
            <th>Blood</th>
            <th>Phone</th>
            <th>Registered</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($patients)): ?>
          <tr>
            <td colspan="8">
              <div class="empty-state">
                <i class="fas fa-user-slash"></i>
                <h3><?= $search ? 'No patients match your search' : 'No patients found' ?></h3>
                <p><a href="/hospital_management_system/patients/add.php" class="btn btn-primary mt-3"><i class="fas fa-plus"></i> Add First Patient</a></p>
              </div>
            </td>
          </tr>
          <?php else: ?>
          <?php foreach ($patients as $i => $p): ?>
          <tr>
            <td style="color:var(--text-muted);font-weight:600;"><?= $offset + $i + 1 ?></td>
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
            <td>
              <span class="badge <?= $p['gender'] === 'Male' ? 'badge-info' : ($p['gender'] === 'Female' ? 'badge-warning' : 'badge-secondary') ?>">
                <?= $p['gender'] ?>
              </span>
            </td>
            <td><?= $p['age'] ? $p['age'] . ' yrs' : '—' ?></td>
            <td><span class="badge badge-danger"><?= htmlspecialchars($p['blood_group'], ENT_QUOTES) ?></span></td>
            <td><?= htmlspecialchars($p['phone'] ?? '—', ENT_QUOTES) ?></td>
            <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
            <td>
              <div class="table-actions">
                <a href="view.php?id=<?= $p['id'] ?>" class="action-btn view" title="View"><i class="fas fa-eye"></i></a>
                <a href="edit.php?id=<?= $p['id'] ?>" class="action-btn edit" title="Edit"><i class="fas fa-edit"></i></a>
                <button onclick="deletePatient(<?= $p['id'] ?>, '<?= addslashes($p['full_name']) ?>')" class="action-btn delete" title="Delete"><i class="fas fa-trash"></i></button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="card-footer">
    <div class="pagination">
      <div class="pagination-info">
        Showing <?= $offset + 1 ?>–<?= min($offset + $limit, $total) ?> of <?= $total ?> patients
      </div>
      <div class="pagination-btns">
        <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
        <a href="?search=<?= urlencode($search) ?>&page=<?= $pg ?>" class="page-btn <?= $pg === $page ? 'active' : '' ?>">
          <?= $pg ?>
        </a>
        <?php endfor; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

</div></div></div>

<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function deletePatient(id, name) {
  confirmAction(`Delete patient "${name}"? This cannot be undone.`, function() {
    Loader.show();
    Ajax.post('/hospital_management_system/ajax/patients.php', { action: 'delete', id: id })
      .then(res => {
        Loader.hide();
        if (res.success) { Toast.success('Deleted!', res.message); setTimeout(()=>location.reload(), 1200); }
        else Toast.error('Error', res.message);
      }).catch(()=>{ Loader.hide(); Toast.error('Error', 'Request failed'); });
  });
}
</script>
</body></html>
