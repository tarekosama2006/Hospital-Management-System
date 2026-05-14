<?php
/**
 * Edit Patient
 */
$pageTitle   = 'Edit Patient';
$activePage  = 'patients';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Patients','url'=>'/hospital_management_system/patients/index.php'],['label'=>'Edit','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$p   = $pdo->prepare("SELECT * FROM patients WHERE id = ? LIMIT 1");
$p->execute([$id]);
$patient = $p->fetch();
if (!$patient) { setFlash('error', 'Patient not found.'); redirect('/hospital_management_system/patients/index.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['full_name','gender','dob','age','phone','email','address','blood_group','medical_history','allergies','emergency_contact_name','emergency_contact_phone'];
    $data   = [];
    foreach ($fields as $f) $data[$f] = trim($_POST[$f] ?? '');

    if (empty($data['full_name'])) $errors[] = 'Full name is required.';
    if (empty($data['phone']))     $errors[] = 'Phone is required.';

    $avatar = $patient['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $ext  = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp'])) {
            $errors[] = 'Invalid image type.';
        } elseif ($_FILES['avatar']['size'] > 2*1024*1024) {
            $errors[] = 'Image too large (max 2MB).';
        } else {
            $newName = 'patient_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], __DIR__ . '/../uploads/patients/' . $newName)) {
                $avatar = $newName;
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE patients SET full_name=?,gender=?,dob=?,age=?,phone=?,email=?,address=?,blood_group=?,
            medical_history=?,allergies=?,emergency_contact_name=?,emergency_contact_phone=?,avatar=?
            WHERE id=?
        ");
        $stmt->execute([
            $data['full_name'],$data['gender'],$data['dob']?:null,(int)$data['age'],
            $data['phone'],$data['email'],$data['address'],$data['blood_group'],
            $data['medical_history'],$data['allergies'],$data['emergency_contact_name'],
            $data['emergency_contact_phone'],$avatar,$id
        ]);
        setFlash('success', 'Patient updated successfully!');
        redirect('/hospital_management_system/patients/index.php');
    }
    // Merge POST into patient for re-display
    foreach ($fields as $f) $patient[$f] = $_POST[$f] ?? $patient[$f];
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-user-edit text-warning"></i> Edit Patient</h1>
    <p class="page-subtitle">Update details for <?= htmlspecialchars($patient['full_name'], ENT_QUOTES) ?></p>
  </div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach ($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e, ENT_QUOTES) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
  <div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;">
    <div class="card">
      <div class="card-header"><h5 class="card-title">Patient Photo</h5></div>
      <div class="card-body text-center">
        <img id="avatarPreview"
             src="/hospital_management_system/uploads/patients/<?= htmlspecialchars($patient['avatar'], ENT_QUOTES) ?>"
             onerror="this.src='/hospital_management_system/assets/images/default_patient.png'"
             style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);margin-bottom:16px;">
        <label class="file-upload-area" style="cursor:pointer;" onclick="document.getElementById('avatarInput').click()">
          <i class="fas fa-camera"></i><p>Change photo</p>
        </label>
        <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;" onchange="previewImage(this,'avatarPreview')">
        <div style="margin-top:12px;padding:10px;background:var(--bg);border-radius:8px;">
          <div style="font-size:11px;color:var(--text-muted);">Patient ID</div>
          <div style="font-weight:700;color:var(--primary);"><?= htmlspecialchars($patient['patient_number'], ENT_QUOTES) ?></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h5 class="card-title">Patient Information</h5></div>
      <div class="card-body">
        <div class="form-grid">
          <div class="form-group span-2">
            <label class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" name="full_name" class="form-control" required value="<?= htmlspecialchars($patient['full_name'], ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-control">
              <?php foreach (['Male','Female','Other'] as $g): ?>
              <option value="<?= $g ?>" <?= $patient['gender']===$g?'selected':'' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($patient['dob'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Age</label>
            <input type="number" name="age" class="form-control" value="<?= (int)$patient['age'] ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Blood Group</label>
            <select name="blood_group" class="form-control">
              <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'] as $bg): ?>
              <option value="<?= $bg ?>" <?= $patient['blood_group']===$bg?'selected':'' ?>><?= $bg ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone <span class="required">*</span></label>
            <input type="tel" name="phone" class="form-control" required value="<?= htmlspecialchars($patient['phone'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($patient['email'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group span-2">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control"><?= htmlspecialchars($patient['address'] ?? '', ENT_QUOTES) ?></textarea>
          </div>
          <div class="form-group span-2">
            <label class="form-label">Medical History</label>
            <textarea name="medical_history" class="form-control" rows="3"><?= htmlspecialchars($patient['medical_history'] ?? '', ENT_QUOTES) ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Allergies</label>
            <input type="text" name="allergies" class="form-control" value="<?= htmlspecialchars($patient['allergies'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Contact Name</label>
            <input type="text" name="emergency_contact_name" class="form-control" value="<?= htmlspecialchars($patient['emergency_contact_name'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Contact Phone</label>
            <input type="tel" name="emergency_contact_phone" class="form-control" value="<?= htmlspecialchars($patient['emergency_contact_phone'] ?? '', ENT_QUOTES) ?>">
          </div>
        </div>
      </div>
      <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Patient</button>
      </div>
    </div>
  </div>
</form>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
