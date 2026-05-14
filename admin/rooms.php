<?php
/**
 * Admin — Rooms
 */
$pageTitle   = 'Rooms';
$activePage  = 'rooms';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Rooms','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin(); requireRole(['admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $num    = trim($_POST['room_number'] ?? '');
        $type   = $_POST['room_type']   ?? 'General';
        $floor  = (int)($_POST['floor'] ?? 1);
        $cap    = (int)($_POST['capacity'] ?? 1);
        $rate   = (float)($_POST['daily_rate'] ?? 0);
        $status = $_POST['status'] ?? 'Available';

        if ($action === 'add') {
            $pdo->prepare("INSERT INTO rooms (room_number,room_type,floor,capacity,daily_rate,status) VALUES (?,?,?,?,?,?)")
                ->execute([$num,$type,$floor,$cap,$rate,$status]);
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE rooms SET room_number=?,room_type=?,floor=?,capacity=?,daily_rate=?,status=? WHERE id=?")
                ->execute([$num,$type,$floor,$cap,$rate,$status,$id]);
        }
        setFlash('success',$action==='add'?'Room added!':'Room updated!');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM rooms WHERE id=?")->execute([$id]);
        setFlash('success','Room deleted!');
    }
    redirect('/hospital_management_system/admin/rooms.php');
}

$rooms = $pdo->query("SELECT * FROM rooms ORDER BY room_number")->fetchAll();
?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<?php $flash = getFlash(); if ($flash): ?>
<script>document.addEventListener('DOMContentLoaded',()=>Toast.<?= $flash['type']==='error'?'error':'success' ?>('<?= addslashes($flash['message']) ?>'));</script>
<?php endif; ?>

<div class="page-header">
  <div><h1 class="page-title"><i class="fas fa-bed text-primary"></i> Rooms & Wards</h1></div>
  <button onclick="Modal.open('addRoomModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add Room</button>
</div>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
  <?php
  $avail = array_filter($rooms, fn($r) => $r['status']==='Available');
  $occ   = array_filter($rooms, fn($r) => $r['status']==='Occupied');
  $maint = array_filter($rooms, fn($r) => $r['status']==='Maintenance');
  ?>
  <div class="stat-card green"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-info"><div class="stat-number"><?= count($avail) ?></div><div class="stat-label">Available</div></div></div>
  <div class="stat-card red"><div class="stat-icon"><i class="fas fa-bed"></i></div><div class="stat-info"><div class="stat-number"><?= count($occ) ?></div><div class="stat-label">Occupied</div></div></div>
  <div class="stat-card orange"><div class="stat-icon"><i class="fas fa-tools"></i></div><div class="stat-info"><div class="stat-number"><?= count($maint) ?></div><div class="stat-label">Maintenance</div></div></div>
</div>

<div class="card">
  <div class="card-body" style="padding:0;">
    <div class="table-container">
      <table>
        <thead><tr><th>#</th><th>Room No.</th><th>Type</th><th>Floor</th><th>Capacity</th><th>Daily Rate</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($rooms as $i => $r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($r['room_number'],ENT_QUOTES) ?></strong></td>
            <td><span class="badge badge-info"><?= $r['room_type'] ?></span></td>
            <td>Floor <?= $r['floor'] ?></td>
            <td><?= $r['capacity'] ?> bed(s)</td>
            <td>$<?= number_format($r['daily_rate'],2) ?>/day</td>
            <td>
              <span class="badge <?= $r['status']==='Available'?'badge-success':($r['status']==='Occupied'?'badge-danger':'badge-warning') ?>">
                <?= $r['status'] ?>
              </span>
            </td>
            <td>
              <div class="table-actions">
                <button onclick='openEditRoom(<?= htmlspecialchars(json_encode($r),ENT_QUOTES) ?>)' class="action-btn edit"><i class="fas fa-edit"></i></button>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">
                  <button type="submit" class="action-btn delete" onclick="return confirm('Delete room?')"><i class="fas fa-trash"></i></button>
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

<!-- Add Room Modal -->
<div class="modal-overlay" id="addRoomModal">
  <div class="modal">
    <div class="modal-header">
      <h5 class="modal-title">Add Room</h5>
      <button class="modal-close" onclick="Modal.close('addRoomModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Room Number</label><input type="text" name="room_number" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Type</label><select name="room_type" class="form-control"><?php foreach(['General','Private','ICU','Emergency','Operation'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label class="form-label">Floor</label><input type="number" name="floor" class="form-control" min="1" value="1"></div>
          <div class="form-group"><label class="form-label">Capacity</label><input type="number" name="capacity" class="form-control" min="1" value="1"></div>
          <div class="form-group"><label class="form-label">Daily Rate ($)</label><input type="number" name="daily_rate" class="form-control" min="0" step="0.01" value="0"></div>
          <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><option>Available</option><option>Occupied</option><option>Maintenance</option></select></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="Modal.close('addRoomModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Room</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Room Modal -->
<div class="modal-overlay" id="editRoomModal">
  <div class="modal">
    <div class="modal-header">
      <h5 class="modal-title">Edit Room</h5>
      <button class="modal-close" onclick="Modal.close('editRoomModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editRoomId">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Room Number</label><input type="text" name="room_number" id="editRoomNum" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Type</label><select name="room_type" id="editRoomType" class="form-control"><?php foreach(['General','Private','ICU','Emergency','Operation'] as $t): ?><option value="<?= $t ?>"><?= $t ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label class="form-label">Floor</label><input type="number" name="floor" id="editRoomFloor" class="form-control" min="1"></div>
          <div class="form-group"><label class="form-label">Capacity</label><input type="number" name="capacity" id="editRoomCap" class="form-control" min="1"></div>
          <div class="form-group"><label class="form-label">Daily Rate ($)</label><input type="number" name="daily_rate" id="editRoomRate" class="form-control" min="0" step="0.01"></div>
          <div class="form-group"><label class="form-label">Status</label><select name="status" id="editRoomStatus" class="form-control"><option>Available</option><option>Occupied</option><option>Maintenance</option></select></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="Modal.close('editRoomModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  </div>
</div>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function openEditRoom(r) {
  document.getElementById('editRoomId').value     = r.id;
  document.getElementById('editRoomNum').value    = r.room_number;
  document.getElementById('editRoomType').value   = r.room_type;
  document.getElementById('editRoomFloor').value  = r.floor;
  document.getElementById('editRoomCap').value    = r.capacity;
  document.getElementById('editRoomRate').value   = r.daily_rate;
  document.getElementById('editRoomStatus').value = r.status;
  Modal.open('editRoomModal');
}
</script>
</body></html>
