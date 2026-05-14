<?php
/**
 * Add Doctor
 */
$pageTitle   = 'Add Doctor';
$activePage  = 'doctors';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Doctors','url'=>'/hospital_management_system/doctor/index.php'],['label'=>'Add','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin(); requireRole(['admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo  = db();
$depts= $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name          = trim($_POST['name']             ?? '');
    $spec          = trim($_POST['specialization']   ?? '');
    $deptId        = (int)($_POST['department_id']   ?? 0);
    $phone         = trim($_POST['phone']            ?? '');
    $email         = trim($_POST['email']            ?? '');
    $availDays     = implode(',', $_POST['available_days'] ?? []);
    $availFrom     = $_POST['available_from']        ?? '';
    $availTo       = $_POST['available_to']          ?? '';
    $fee           = (float)($_POST['consultation_fees'] ?? 0);
    $qual          = trim($_POST['qualification']    ?? '');
    $exp           = (int)($_POST['experience_years']?? 0);
    $bio           = trim($_POST['bio']              ?? '');

    if (empty($name)) $errors[] = 'Doctor name is required.';
    if (empty($spec)) $errors[] = 'Specialization is required.';

    $avatar = 'default_doctor.png';
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) { $errors[] = 'Invalid image type.'; }
        elseif ($_FILES['avatar']['size'] > 2*1024*1024) { $errors[] = 'Image too large.'; }
        else {
            $newName = 'doctor_'.time().'.'.$ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], __DIR__.'/../uploads/patients/'.$newName))
                $avatar = $newName;
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO doctors (department_id,name,specialization,phone,email,available_days,
            available_from,available_to,consultation_fees,qualification,experience_years,bio,avatar)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([$deptId?:null,$name,$spec,$phone,$email,$availDays,
                        $availFrom?:null,$availTo?:null,$fee,$qual,$exp,$bio,$avatar]);
        setFlash('success', "Dr. $name added successfully!");
        redirect('/hospital_management_system/doctor/index.php');
    }
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-user-md text-primary"></i> Add New Doctor</h1>
    <p class="page-subtitle">Register a new doctor to the system</p>
  </div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
  <div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;">
    <!-- Photo -->
    <div class="card">
      <div class="card-header"><h5 class="card-title">Doctor Photo</h5></div>
      <div class="card-body text-center">
        <img id="avatarPreview" src="/hospital_management_system/assets/images/default_doctor.png"
             style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);margin-bottom:16px;">
        <label class="file-upload-area" style="cursor:pointer;" onclick="document.getElementById('avatarInput').click()">
          <i class="fas fa-camera"></i><p>Upload photo</p>
        </label>
        <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;" onchange="previewImage(this,'avatarPreview')">
      </div>
    </div>
    <!-- Info -->
    <div class="card">
      <div class="card-header"><h5 class="card-title">Doctor Information</h5></div>
      <div class="card-body">
        <div class="form-grid">
          <div class="form-group span-2">
            <label class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" required placeholder="Dr. John Smith"
                   value="<?= htmlspecialchars($_POST['name']??'', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Specialization <span class="required">*</span></label>
            <input type="text" name="specialization" class="form-control" required placeholder="Cardiologist"
                   value="<?= htmlspecialchars($_POST['specialization']??'', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-control">
              <option value="">— Select Department —</option>
              <?php foreach($depts as $dept): ?>
              <option value="<?= $dept['id'] ?>" <?= ($_POST['department_id']??'')==$dept['id']?'selected':'' ?>><?= htmlspecialchars($dept['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" placeholder="+1 (555) 000-0000"
                   value="<?= htmlspecialchars($_POST['phone']??'', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="doctor@hospital.com"
                   value="<?= htmlspecialchars($_POST['email']??'', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Qualification</label>
            <input type="text" name="qualification" class="form-control" placeholder="MBBS, MD"
                   value="<?= htmlspecialchars($_POST['qualification']??'', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Experience (Years)</label>
            <input type="number" name="experience_years" class="form-control" min="0" placeholder="5"
                   value="<?= (int)($_POST['experience_years']??0) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Consultation Fees ($)</label>
            <input type="number" name="consultation_fees" class="form-control" min="0" step="0.01" placeholder="150.00"
                   value="<?= htmlspecialchars($_POST['consultation_fees']??'', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Available From</label>
            <input type="time" name="available_from" class="form-control"
                   value="<?= htmlspecialchars($_POST['available_from']??'09:00', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Available To</label>
            <input type="time" name="available_to" class="form-control"
                   value="<?= htmlspecialchars($_POST['available_to']??'17:00', ENT_QUOTES) ?>">
          </div>
          <div class="form-group span-2">
            <label class="form-label">Available Days</label>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <?php
              $days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
              $postDays = $_POST['available_days'] ?? [];
              foreach ($days as $day): ?>
              <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;background:var(--bg);padding:6px 12px;border-radius:20px;border:1.5px solid var(--border);">
                <input type="checkbox" name="available_days[]" value="<?= $day ?>" <?= in_array($day,$postDays)?'checked':'' ?>> <?= $day ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="form-group span-2">
            <label class="form-label">Bio / Notes</label>
            <textarea name="bio" class="form-control" rows="3" placeholder="Brief description about the doctor…"><?= htmlspecialchars($_POST['bio']??'', ENT_QUOTES) ?></textarea>
          </div>
        </div>
      </div>
      <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Doctor</button>
      </div>
    </div>
  </div>
</form>
</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
