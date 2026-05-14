<?php
/**
 * Billing List
 */
$pageTitle   = 'Billing';
$activePage  = 'billing';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Billing','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo    = db();
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1,(int)($_GET['page'] ?? 1));
$limit  = 12; $offset = ($page-1)*$limit;

$where  = "WHERE 1=1";
$params = [];
if ($search) { $where .= " AND (p.full_name LIKE ? OR b.bill_number LIKE ?)"; $like="%$search%"; $params[]=$like;$params[]=$like; }
if ($status) { $where .= " AND b.payment_status=?"; $params[]=$status; }

$countQ = $pdo->prepare("SELECT COUNT(*) FROM bills b JOIN patients p ON p.id=b.patient_id $where");
$countQ->execute($params);
$total = $countQ->fetchColumn();
$totalPages = ceil($total/$limit);

$stmt = $pdo->prepare("
    SELECT b.*, p.full_name AS patient_name, p.avatar AS patient_avatar, p.patient_number
    FROM bills b JOIN patients p ON p.id=b.patient_id
    $where ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$bills = $stmt->fetchAll();

$totalRevenue = $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM bills")->fetchColumn();
$totalDue     = $pdo->query("SELECT COALESCE(SUM(total_amount-paid_amount),0) FROM bills WHERE payment_status!='Paid'")->fetchColumn();

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-file-invoice-dollar text-primary"></i> Billing</h1>
    <p class="page-subtitle">Manage patient bills and payments</p>
  </div>
  <a href="add.php" class="btn btn-primary"><i class="fas fa-plus"></i> Generate Bill</a>
</div>

<!-- Revenue Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
  <div class="stat-card green">
    <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
    <div class="stat-info">
      <div class="stat-number">$<?= number_format($totalRevenue,0) ?></div>
      <div class="stat-label">Total Collected</div>
    </div>
  </div>
  <div class="stat-card red">
    <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
    <div class="stat-info">
      <div class="stat-number">$<?= number_format($totalDue,0) ?></div>
      <div class="stat-label">Total Pending</div>
    </div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon"><i class="fas fa-file-invoice"></i></div>
    <div class="stat-info">
      <div class="stat-number"><?= number_format($total) ?></div>
      <div class="stat-label">Total Bills</div>
    </div>
  </div>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" class="search-bar">
      <div class="search-input-wrap">
        <i class="fas fa-search"></i>
        <input type="text" name="search" class="form-control" placeholder="Search patient, bill number…" value="<?= htmlspecialchars($search,ENT_QUOTES) ?>">
      </div>
      <select name="status" class="form-control" style="width:auto;min-width:130px;">
        <option value="">All Status</option>
        <option value="Unpaid"  <?= $status==='Unpaid' ?'selected':'' ?>>Unpaid</option>
        <option value="Partial" <?= $status==='Partial'?'selected':'' ?>>Partial</option>
        <option value="Paid"    <?= $status==='Paid'   ?'selected':'' ?>>Paid</option>
      </select>
      <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
      <a href="?" class="btn btn-secondary"><i class="fas fa-times"></i> Clear</a>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="card-header">
    <h5 class="card-title">Bills & Invoices</h5>
    <span class="badge badge-primary"><?= $total ?> Records</span>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Bill No.</th>
            <th>Patient</th>
            <th>Consult Fee</th>
            <th>Other Fees</th>
            <th>Total</th>
            <th>Paid</th>
            <th>Due</th>
            <th>Payment Method</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bills)): ?>
          <tr><td colspan="11"><div class="empty-state"><i class="fas fa-file-invoice"></i><h3>No bills found</h3></div></td></tr>
          <?php else: ?>
          <?php foreach ($bills as $i => $b): ?>
          <tr>
            <td style="color:var(--text-muted);"><?= $offset+$i+1 ?></td>
            <td><strong style="color:var(--primary);"><?= htmlspecialchars($b['bill_number'],ENT_QUOTES) ?></strong></td>
            <td>
              <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($b['patient_name'],ENT_QUOTES) ?></div>
              <div style="font-size:11.5px;color:var(--text-light);"><?= htmlspecialchars($b['patient_number'],ENT_QUOTES) ?></div>
            </td>
            <td>$<?= number_format($b['consultation_fee'],2) ?></td>
            <td>$<?= number_format($b['medicine_fee']+$b['room_fee']+$b['test_fee']+$b['other_fee'],2) ?></td>
            <td><strong>$<?= number_format($b['total_amount'],2) ?></strong></td>
            <td style="color:var(--success);">$<?= number_format($b['paid_amount'],2) ?></td>
            <td style="color:var(--danger);">$<?= number_format($b['due_amount'],2) ?></td>
            <td><span class="badge badge-secondary"><?= htmlspecialchars($b['payment_method']??'Cash',ENT_QUOTES) ?></span></td>
            <td><span class="badge pay-<?= strtolower($b['payment_status']) ?>"><?= $b['payment_status'] ?></span></td>
            <td>
              <div class="table-actions">
                <a href="view.php?id=<?= $b['id'] ?>" class="action-btn view" title="View Invoice"><i class="fas fa-eye"></i></a>
                <a href="edit.php?id=<?= $b['id'] ?>" class="action-btn edit" title="Edit"><i class="fas fa-edit"></i></a>
                <a href="invoice.php?id=<?= $b['id'] ?>" class="action-btn print" title="Print Invoice" target="_blank"><i class="fas fa-print"></i></a>
                <button onclick="deleteBill(<?= $b['id'] ?>, '<?= addslashes($b['bill_number']) ?>')" class="action-btn delete" title="Delete"><i class="fas fa-trash"></i></button>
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
        <a href="?search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&page=<?= $pg ?>" class="page-btn <?= $pg===$page?'active':'' ?>"><?= $pg ?></a>
        <?php endfor; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function deleteBill(id, num) {
  confirmAction(`Delete bill #${num}? This cannot be undone.`, function() {
    Loader.show();
    Ajax.post('/hospital_management_system/ajax/billing.php', { action: 'delete', id })
      .then(res => { Loader.hide(); if (res.success) { Toast.success('Deleted!', res.message); setTimeout(()=>location.reload(),1200); } else Toast.error('Error', res.message); });
  });
}
</script>
</body></html>
