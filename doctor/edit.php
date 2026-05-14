<?php
/**
 * Edit Doctor
 */
$pageTitle   = 'Edit Doctor';
$activePage  = 'doctors';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Doctors','url'=>'/hospital_management_system/doctor/index.php'],['label'=>'Edit','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin(); requireRole(['admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE id=? LIMIT 1");
$stmt->execute([$id]);
$doctor = $stmt->fetch();
if (!$doctor) { setFlash('error','Doctor not found.'); redirect('/hospital_management_system/doctor/index.php'); }
$depts  = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name']            ?? '');
    $spec       = trim($_POST['specialization']  ?? '');
    $deptId     = (int)($_POST['department_id']  ?? 0);
    $phone      = trim($_POST['phone']           ?? '');
    $email      = trim($_POST['email']           ?? '');
    $availDays  = implode(',', $_POST['available_days'] ?? []);
    $availFrom  = $_POST['available_from']       ?? '';
    $availTo    = $_POST['available_to']         ?? '';
    $fee        = (float)($_POST['consultation_fees'] ?? 0);
    $qual       = trim($_POST['qualification']   ?? '');
    $exp        = (int)($_POST['experience_years']    ?? 0);
    $bio        = trim($_POST['bio']             ?? '');

    if (empty($name)) $errors[] = 'Name is required.';
    if (empty($spec)) $errors[] = 'Specialization is required.';

    $avatar = $doctor['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext,['jpg','jpeg','png','webp'])) $errors[]='Invalid image.';
        elseif ($_FILES['avatar']['size']>2*1024*1024) $errors[]='Image too large.';
        else {
            $n='doctor_'.time().'.'.$ext;
            if(move_uploaded_file($_FILES['avatar']['tmp_name'],__DIR__.'/../uploads/patients/'.$n)) $avatar=$n;
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE doctors SET department_id=?,name=?,specialization=?,phone=?,email=?,
            available_days=?,available_from=?,available_to=?,consultation_fees=?,qualification=?,experience_years=?,bio=?,avatar=? WHERE id=?");
        $upd->execute([$deptId?:null,$name,$spec,$phone,$email,$availDays,$availFrom?:null,$availTo?:null,
                       $fee,$qual,$exp,$bio,$avatar,$id]);
        setFlash('success','Doctor updated successfully!');
        redirect('/hospital_management_system/doctor/index.php');
    }
    // Merge
    $doctor = array_merge($doctor, ['name'=>$name,'specialization'=>$spec,'department_id'=>$deptId,'phone'=>$phone,
        'email'=>$email,'available_days'=>$availDays,'available_from'=>$availFrom,'available_to'=>$availTo,
        'consultation_fees'=>$fee,'qualification'=>$qual,'experience_years'=>$exp,'bio'=>$bio]);
}

$currentDays = array_filter(explode(',', $doctor['available_days'] ?? ''));
?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div><h1 class="page-title"><i class="fas fa-user-edit text-warning"></i> Edit Doctor</h1></div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<?php if(!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
  <div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;">
    <div class="card">
      <div class="card-header"><h5 class="card-title">Photo</h5></div>
      <div class="card-body text-center">
        <img id="avatarPreview"
             src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($doctor['avatar']??'default_doctor.png',ENT_QUOTES) ?>"
             onerror="this.src='/hospital_management_system/assets/images/default_doctor.png'"
             style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);margin-bottom:16px;">
        <label class="file-upload-area" style="cursor:pointer;" onclick="document.getElementById('avatarInput').click()">
          <i class="fas fa-camera"></i><p>Change photo</p>
        </label>
        <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;" onchange="previewImage(this,'avatarPreview')">
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h5 class="card-title">Doctor Information</h5></div>
      <div class="card-body">
        <div class="form-grid">
          <div class="form-group span-2">
            <label class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($doctor['name'],ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Specialization <span class="required">*</span></label>
            <input type="text" name="specialization" class="form-control" required value="<?= htmlspecialchars($doctor['specialization'],ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-control">
              <option value="">— Select —</option>
              <?php foreach($depts as $dept): ?>
              <option value="<?= $dept['id'] ?>" <?= $doctor['department_id']==$dept['id']?'selected':'' ?>><?= htmlspecialchars($dept['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($doctor['phone']??'',ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($doctor['email']??'',ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Qualification</label>
            <input type="text" name="qualification" class="form-control" value="<?= htmlspecialchars($doctor['qualification']??'',ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Experience (Years)</label>
            <input type="number" name="experience_years" class="form-control" min="0" value="<?= (int)$doctor['experience_years'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Consultation Fee ($)</label>
            <input type="number" name="consultation_fees" class="form-control" min="0" step="0.01" value="<?= number_format($doctor['consultation_fees']??0,2) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Available From</label>
            <input type="time" name="available_from" class="form-control" value="<?= htmlspecialchars($doctor['available_from']??'09:00',ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Available To</label>
            <input type="time" name="available_to" class="form-control" value="<?= htmlspecialchars($doctor['available_to']??'17:00',ENT_QUOTES) ?>">
          </div>
          <div class="form-group span-2">
            <label class="form-label">Available Days</label>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day): ?>
              <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;background:var(--bg);padding:6px 12px;border-radius:20px;border:1.5px solid var(--border);">
                <input type="checkbox" name="available_days[]" value="<?= $day ?>" <?= in_array($day,$currentDays)?'checked':'' ?>> <?= $day ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="form-group span-2">
            <label class="form-label">Bio</label>
            <textarea name="bio" class="form-control" rows="3"><?= htmlspecialchars($doctor['bio']??'',ENT_QUOTES) ?></textarea>
          </div>
        </div>
      </div>
      <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Doctor</button>
      </div>
    </div>
  </div>
</form>
</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
