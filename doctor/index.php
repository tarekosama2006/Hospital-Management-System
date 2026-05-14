<?php
/**
 * Doctors List
 */
$pageTitle   = 'Doctors';
$activePage  = 'doctors';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Doctors','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo    = db();
$search = trim($_GET['search'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$limit  = 10; $offset = ($page-1)*$limit;

$where  = "WHERE d.status = 1";
$params = [];
if ($search) {
    $where  .= " AND (d.name LIKE ? OR d.specialization LIKE ? OR d.phone LIKE ?)";
    $like    = "%$search%";
    $params  = [$like,$like,$like];
}
$total      = $pdo->prepare("SELECT COUNT(*) FROM doctors d $where");
$total->execute($params);
$totalCount = $total->fetchColumn();
$totalPages = ceil($totalCount/$limit);

$stmt = $pdo->prepare("
    SELECT d.*, dep.name AS department_name
    FROM doctors d
    LEFT JOIN departments dep ON dep.id = d.department_id
    $where ORDER BY d.created_at DESC LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$doctors = $stmt->fetchAll();

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-user-md text-primary"></i> Doctors</h1>
    <p class="page-subtitle">Manage all doctors — <?= $totalCount ?> registered</p>
  </div>
  <?php if (hasRole('admin')): ?>
  <a href="add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Doctor</a>
  <?php endif; ?>
</div>

<!-- Search -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" class="search-bar">
      <div class="search-input-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="search" class="form-control" placeholder="Search by name, specialization, phone…" value="<?= htmlspecialchars($search, ENT_QUOTES) ?>">
      </div>
      <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
      <?php if ($search): ?><a href="?" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
    </form>
  </div>
</div>

<!-- Doctors Grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;margin-bottom:20px;">
  <?php if (empty($doctors)): ?>
  <div class="card" style="grid-column:1/-1;">
    <div class="card-body"><div class="empty-state"><i class="fas fa-user-md"></i><h3>No doctors found</h3></div></div>
  </div>
  <?php else: ?>
  <?php foreach ($doctors as $d): ?>
  <div class="card" style="overflow:hidden;transition:transform .2s,box-shadow .2s;" onmouseenter="this.style.transform='translateY(-4px)';this.style.boxShadow='var(--shadow-lg)'" onmouseleave="this.style.transform='';this.style.boxShadow=''">
    <div style="background:linear-gradient(135deg,var(--primary),#1D4ED8);height:80px;position:relative;">
      <img src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($d['avatar']??'default_doctor.png', ENT_QUOTES) ?>"
           onerror="this.src='/hospital_management_system/assets/images/default_doctor.png'"
           style="width:70px;height:70px;border-radius:50%;border:3px solid #fff;position:absolute;bottom:-35px;left:50%;transform:translateX(-50%);object-fit:cover;">
    </div>
    <div class="card-body" style="padding-top:44px;text-align:center;">
      <div style="font-weight:700;font-size:15px;"><?= htmlspecialchars($d['name'], ENT_QUOTES) ?></div>
      <div style="font-size:12.5px;color:var(--primary);font-weight:600;margin:4px 0;"><?= htmlspecialchars($d['specialization'], ENT_QUOTES) ?></div>
      <?php if ($d['department_name']): ?>
      <span class="badge badge-secondary" style="margin-bottom:8px;"><?= htmlspecialchars($d['department_name'], ENT_QUOTES) ?></span>
      <?php endif; ?>
      <div style="display:flex;flex-direction:column;gap:6px;text-align:left;margin-top:10px;font-size:12.5px;">
        <?php if ($d['phone']): ?>
        <div style="display:flex;align-items:center;gap:8px;"><i class="fas fa-phone" style="color:var(--success);width:14px;"></i> <?= htmlspecialchars($d['phone'], ENT_QUOTES) ?></div>
        <?php endif; ?>
        <?php if ($d['email']): ?>
        <div style="display:flex;align-items:center;gap:8px;"><i class="fas fa-envelope" style="color:var(--primary);width:14px;"></i> <?= htmlspecialchars($d['email'], ENT_QUOTES) ?></div>
        <?php endif; ?>
        <?php if ($d['consultation_fees']): ?>
        <div style="display:flex;align-items:center;gap:8px;"><i class="fas fa-dollar-sign" style="color:var(--warning);width:14px;"></i> $<?= number_format($d['consultation_fees'], 2) ?> / visit</div>
        <?php endif; ?>
        <?php if ($d['available_days']): ?>
        <div style="display:flex;align-items:center;gap:8px;"><i class="fas fa-calendar" style="color:var(--info);width:14px;"></i> <?= htmlspecialchars($d['available_days'], ENT_QUOTES) ?></div>
        <?php endif; ?>
      </div>
    </div>
    <div class="card-footer" style="display:flex;gap:8px;justify-content:center;">
      <a href="view.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> View</a>
      <?php if (hasRole('admin')): ?>
      <a href="edit.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
      <button onclick="deleteDoctor(<?= $d['id'] ?>, '<?= addslashes($d['name']) ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="pagination">
  <div class="pagination-info">Showing <?= $offset+1 ?>–<?= min($offset+$limit,$totalCount) ?> of <?= $totalCount ?></div>
  <div class="pagination-btns">
    <?php for ($pg=1;$pg<=$totalPages;$pg++): ?>
    <a href="?search=<?= urlencode($search) ?>&page=<?= $pg ?>" class="page-btn <?= $pg===$page?'active':'' ?>"><?= $pg ?></a>
    <?php endfor; ?>
  </div>
</div>
<?php endif; ?>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function deleteDoctor(id, name) {
  confirmAction(`Delete Dr. "${name}"? This cannot be undone.`, function() {
    Loader.show();
    Ajax.post('/hospital_management_system/ajax/doctors.php', { action: 'delete', id: id })
      .then(res => {
        Loader.hide();
        if (res.success) { Toast.success('Deleted!', res.message); setTimeout(()=>location.reload(),1200); }
        else Toast.error('Error', res.message);
      }).catch(()=>{ Loader.hide(); Toast.error('Error','Request failed'); });
  });
}
</script>
</body></html>
