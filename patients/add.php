<?php
/**
 * Add Patient
 * Hospital Management System
 */
$pageTitle    = 'Add Patient';
$activePage   = 'patients';
$breadcrumbs  = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Patients','url'=>'/hospital_management_system/patients/index.php'],['label'=>'Add Patient','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName      = trim($_POST['full_name']    ?? '');
    $gender        = $_POST['gender']            ?? 'Male';
    $dob           = $_POST['dob']               ?? '';
    $age           = (int)($_POST['age']         ?? 0);
    $phone         = trim($_POST['phone']        ?? '');
    $email         = trim($_POST['email']        ?? '');
    $address       = trim($_POST['address']      ?? '');
    $bloodGroup    = $_POST['blood_group']       ?? 'Unknown';
    $medHistory    = trim($_POST['medical_history'] ?? '');
    $allergies     = trim($_POST['allergies']    ?? '');
    $emergName     = trim($_POST['emergency_contact_name']  ?? '');
    $emergPhone    = trim($_POST['emergency_contact_phone'] ?? '');

    if (empty($fullName)) $errors[] = 'Full name is required.';
    if (empty($phone))    $errors[] = 'Phone number is required.';

    // Handle avatar upload
    $avatar = 'default_patient.png';
    if (!empty($_FILES['avatar']['name'])) {
        $ext  = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Only JPG, PNG, WEBP images allowed.';
        } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image size must be under 2MB.';
        } else {
            $newName = 'patient_' . time() . '.' . $ext;
            $dest    = __DIR__ . '/../uploads/patients/' . $newName;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $avatar = $newName;
            }
        }
    }

    if (empty($errors)) {
        $pdo    = db();
        $patNum = generateNumber('PAT', 'patients', 'patient_number');
        $stmt   = $pdo->prepare("
            INSERT INTO patients
              (patient_number, full_name, gender, dob, age, phone, email, address, blood_group,
               medical_history, allergies, emergency_contact_name, emergency_contact_phone, avatar)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([$patNum, $fullName, $gender, $dob ?: null, $age ?: null, $phone, $email,
                        $address, $bloodGroup, $medHistory, $allergies, $emergName, $emergPhone, $avatar]);
        setFlash('success', "Patient $fullName added successfully!");
        redirect('/hospital_management_system/patients/index.php');
    }
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">

<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-user-plus text-primary"></i> Add New Patient</h1>
    <p class="page-subtitle">Fill in the details to register a new patient</p>
  </div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach ($errors as $e): ?>
  <div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e, ENT_QUOTES) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="addPatientForm">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

  <div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;">
    <!-- Avatar -->
    <div class="card">
      <div class="card-header"><h5 class="card-title">Patient Photo</h5></div>
      <div class="card-body text-center">
        <img id="avatarPreview" src="/hospital_management_system/assets/images/default_patient.png"
             style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);margin-bottom:16px;">
        <label class="file-upload-area" style="cursor:pointer;" onclick="document.getElementById('avatarInput').click()">
          <i class="fas fa-camera"></i>
          <p>Click to upload photo</p>
          <small style="color:var(--text-muted);">JPG, PNG, WEBP — max 2MB</small>
        </label>
        <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;"
               onchange="previewImage(this,'avatarPreview')">
      </div>
    </div>

    <!-- Form -->
    <div class="card">
      <div class="card-header"><h5 class="card-title">Patient Information</h5></div>
      <div class="card-body">
        <div class="form-grid">
          <div class="form-group span-2">
            <label class="form-label">Full Name <span class="required">*</span></label>
            <input type="text" name="full_name" class="form-control" required placeholder="John Doe"
                   value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Gender <span class="required">*</span></label>
            <select name="gender" class="form-control" required>
              <option value="Male"   <?= ($_POST['gender']??'Male')==='Male'  ?'selected':'' ?>>Male</option>
              <option value="Female" <?= ($_POST['gender']??'')==='Female'    ?'selected':'' ?>>Female</option>
              <option value="Other"  <?= ($_POST['gender']??'')==='Other'     ?'selected':'' ?>>Other</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($_POST['dob'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Age (years)</label>
            <input type="number" name="age" class="form-control" min="0" max="150" placeholder="30"
                   value="<?= htmlspecialchars($_POST['age'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Blood Group</label>
            <select name="blood_group" class="form-control">
              <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-','Unknown'] as $bg): ?>
              <option value="<?= $bg ?>" <?= ($_POST['blood_group']??'Unknown')===$bg?'selected':'' ?>><?= $bg ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Phone <span class="required">*</span></label>
            <input type="tel" name="phone" class="form-control" required placeholder="+1 (555) 000-0000"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" placeholder="patient@email.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group span-2">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" placeholder="Street, City, State, ZIP"><?= htmlspecialchars($_POST['address'] ?? '', ENT_QUOTES) ?></textarea>
          </div>
          <div class="form-group span-2">
            <label class="form-label">Medical History</label>
            <textarea name="medical_history" class="form-control" rows="3" placeholder="Past conditions, surgeries, chronic illnesses…"><?= htmlspecialchars($_POST['medical_history'] ?? '', ENT_QUOTES) ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Allergies</label>
            <input type="text" name="allergies" class="form-control" placeholder="Penicillin, Pollen…"
                   value="<?= htmlspecialchars($_POST['allergies'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Contact Name</label>
            <input type="text" name="emergency_contact_name" class="form-control" placeholder="Jane Doe"
                   value="<?= htmlspecialchars($_POST['emergency_contact_name'] ?? '', ENT_QUOTES) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Emergency Contact Phone</label>
            <input type="tel" name="emergency_contact_phone" class="form-control" placeholder="+1 (555) 000-0001"
                   value="<?= htmlspecialchars($_POST['emergency_contact_phone'] ?? '', ENT_QUOTES) ?>">
          </div>
        </div>
      </div>
      <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
        <a href="index.php" class="btn btn-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Patient</button>
      </div>
    </div>
  </div>
</form>

</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
</body></html>
