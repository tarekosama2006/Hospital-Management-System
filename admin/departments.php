<?php
/**
 * Admin — Departments
 */
$pageTitle   = 'Departments';
$activePage  = 'departments';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Departments','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin(); requireRole(['admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name) {
            $pdo->prepare("INSERT INTO departments (name,description) VALUES (?,?)")->execute([$name,$desc]);
            setFlash('success','Department added!');
        }
    } elseif ($action === 'edit') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $pdo->prepare("UPDATE departments SET name=?,description=? WHERE id=?")->execute([$name,$desc,$id]);
        setFlash('success','Department updated!');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM departments WHERE id=?")->execute([$id]);
        setFlash('success','Department deleted!');
    }
    redirect('/hospital_management_system/admin/departments.php');
}

$departments = $pdo->query("SELECT d.*, COUNT(doc.id) AS doctor_count FROM departments d LEFT JOIN doctors doc ON doc.department_id=d.id GROUP BY d.id ORDER BY d.name")->fetchAll();
?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div><h1 class="page-title"><i class="fas fa-building text-primary"></i> Departments</h1></div>
  <button onclick="Modal.open('addDeptModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add Department</button>
</div>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead><tr><th>#</th><th>Department Name</th><th>Description</th><th>Doctors</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($departments as $i => $d): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($d['name'],ENT_QUOTES) ?></strong></td>
            <td><?= htmlspecialchars($d['description']??'—',ENT_QUOTES) ?></td>
            <td><span class="badge badge-primary"><?= $d['doctor_count'] ?></span></td>
            <td>
              <div class="table-actions">
                <button onclick='openEditDept(<?= htmlspecialchars(json_encode($d),ENT_QUOTES) ?>)' class="action-btn edit"><i class="fas fa-edit"></i></button>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $d['id'] ?>">
                  <button type="submit" class="action-btn delete" onclick="return confirm('Delete this department?')"><i class="fas fa-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addDeptModal">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h5 class="modal-title">Add Department</h5>
      <button class="modal-close" onclick="Modal.close('addDeptModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Name <span class="required">*</span></label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="Modal.close('addDeptModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editDeptModal">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h5 class="modal-title">Edit Department</h5>
      <button class="modal-close" onclick="Modal.close('editDeptModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editDeptId">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Name</label>
          <input type="text" name="name" id="editDeptName" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" id="editDeptDesc" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="Modal.close('editDeptModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function openEditDept(d) {
  document.getElementById('editDeptId').value   = d.id;
  document.getElementById('editDeptName').value = d.name;
  document.getElementById('editDeptDesc').value = d.description || '';
  Modal.open('editDeptModal');
}
</script>
</body></html>
