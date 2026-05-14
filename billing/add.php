<?php
/**
 * Generate Bill
 */
$pageTitle   = 'Generate Bill';
$activePage  = 'billing';
$breadcrumbs = [['label'=>'Dashboard','url'=>'/hospital_management_system/dashboard.php'],['label'=>'Billing','url'=>'/hospital_management_system/billing/index.php'],['label'=>'New Bill','url'=>'#']];

require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

$pdo      = db();
$patients = $pdo->query("SELECT id,full_name,patient_number FROM patients WHERE status=1 ORDER BY full_name")->fetchAll();
$errors   = [];
$prePatient = (int)($_GET['patient_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patientId   = (int)($_POST['patient_id']      ?? 0);
    $apptId      = (int)($_POST['appointment_id']  ?? 0) ?: null;
    $consultFee  = (float)($_POST['consultation_fee'] ?? 0);
    $medFee      = (float)($_POST['medicine_fee']     ?? 0);
    $roomFee     = (float)($_POST['room_fee']         ?? 0);
    $testFee     = (float)($_POST['test_fee']         ?? 0);
    $otherFee    = (float)($_POST['other_fee']        ?? 0);
    $discount    = (float)($_POST['discount']         ?? 0);
    $tax         = (float)($_POST['tax']              ?? 0);
    $paidAmount  = (float)($_POST['paid_amount']      ?? 0);
    $payMethod   = $_POST['payment_method']  ?? 'Cash';
    $notes       = trim($_POST['notes']      ?? '');

    if (!$patientId) $errors[] = 'Please select a patient.';

    if (empty($errors)) {
        $subtotal    = $consultFee + $medFee + $roomFee + $testFee + $otherFee;
        $total       = $subtotal - $discount + $tax;
        $payStatus   = ($paidAmount <= 0) ? 'Unpaid' : (($paidAmount >= $total) ? 'Paid' : 'Partial');
        $billNum     = generateNumber('BILL', 'bills', 'bill_number');

        $stmt = $pdo->prepare("INSERT INTO bills
            (bill_number,patient_id,appointment_id,consultation_fee,medicine_fee,room_fee,test_fee,other_fee,
             discount,tax,total_amount,paid_amount,payment_method,payment_status,notes,created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$billNum,$patientId,$apptId,$consultFee,$medFee,$roomFee,$testFee,$otherFee,
                        $discount,$tax,$total,$paidAmount,$payMethod,$payStatus,$notes,currentUserId()]);
        $newId = $pdo->lastInsertId();
        setFlash('success', "Bill $billNum generated successfully!");
        redirect("/hospital_management_system/billing/invoice.php?id=$newId");
    }
}

?>

<div class="main-content">
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<div class="page-content">
<div class="page-header">
  <div>
    <h1 class="page-title"><i class="fas fa-file-invoice-dollar text-primary"></i> Generate Bill</h1>
    <p class="page-subtitle">Create a new patient invoice</p>
  </div>
  <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if (!empty($errors)): ?>
<div style="background:var(--danger-light);border:1px solid #FCA5A5;border-radius:8px;padding:14px 18px;margin-bottom:20px;">
  <?php foreach($errors as $e): ?><div style="color:var(--danger);font-size:13px;"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" id="billForm">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
  <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;align-items:start;">
    <!-- Left: Fee Details -->
    <div>
      <div class="card mb-4">
        <div class="card-header"><h5 class="card-title"><i class="fas fa-user text-primary"></i> Patient Selection</h5></div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">Patient <span class="required">*</span></label>
              <select name="patient_id" class="form-control" required id="patientSel" onchange="loadAppointments(this.value)">
                <option value="">— Select Patient —</option>
                <?php foreach ($patients as $pat): ?>
                <option value="<?= $pat['id'] ?>" <?= (($_POST['patient_id']??$prePatient)==$pat['id'])?'selected':'' ?>>
                  <?= htmlspecialchars($pat['full_name'].' ('.$pat['patient_number'].')',ENT_QUOTES) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Related Appointment</label>
              <select name="appointment_id" class="form-control" id="apptSel">
                <option value="">— None / Select Patient First —</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h5 class="card-title"><i class="fas fa-list text-success"></i> Fee Breakdown</h5></div>
        <div class="card-body">
          <div class="form-grid">
            <?php
            $feeFields = [
              ['consultation_fee', 'Consultation Fee', 0],
              ['medicine_fee',     'Medicine Fee',     0],
              ['room_fee',         'Room / Bed Fee',   0],
              ['test_fee',         'Lab / Test Fee',   0],
              ['other_fee',        'Other Charges',    0],
              ['discount',         'Discount (−)',     0],
              ['tax',              'Tax / VAT (+)',     0],
            ];
            foreach ($feeFields as [$name, $label, $default]): ?>
            <div class="form-group">
              <label class="form-label"><?= $label ?></label>
              <div style="position:relative;">
                <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--text-muted);">$</span>
                <input type="number" name="<?= $name ?>" id="<?= $name ?>" class="form-control fee-input"
                       style="padding-left:24px;" min="0" step="0.01" value="<?= htmlspecialchars($_POST[$name]??$default,ENT_QUOTES) ?>"
                       oninput="calcTotal()">
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Summary -->
    <div>
      <div class="card" style="position:sticky;top:80px;">
        <div class="card-header"><h5 class="card-title"><i class="fas fa-calculator text-warning"></i> Bill Summary</h5></div>
        <div class="card-body">
          <div id="billSummary" style="font-size:14px;">
            <?php
            $rows = [
              'Consultation Fee' => 'consultation_fee',
              'Medicine Fee'     => 'medicine_fee',
              'Room Fee'         => 'room_fee',
              'Test Fee'         => 'test_fee',
              'Other Charges'    => 'other_fee',
            ];
            foreach ($rows as $lbl => $field): ?>
            <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);">
              <span style="color:var(--text-light);"><?= $lbl ?></span>
              <span id="s_<?= $field ?>">$0.00</span>
            </div>
            <?php endforeach; ?>
            <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);">
              <span style="color:var(--danger);">Discount (−)</span><span id="s_discount" style="color:var(--danger);">$0.00</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);">
              <span style="color:var(--warning);">Tax (+)</span><span id="s_tax" style="color:var(--warning);">$0.00</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:12px 0;font-size:18px;font-weight:800;border-top:2px solid var(--border);margin-top:4px;">
              <span>TOTAL</span><span id="s_total" style="color:var(--primary);">$0.00</span>
            </div>
          </div>

          <div class="form-group mt-3">
            <label class="form-label">Amount Paid ($)</label>
            <div style="position:relative;">
              <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--text-muted);">$</span>
              <input type="number" name="paid_amount" id="paid_amount" class="form-control"
                     style="padding-left:24px;" min="0" step="0.01" value="<?= htmlspecialchars($_POST['paid_amount']??0,ENT_QUOTES) ?>"
                     oninput="calcTotal()">
            </div>
          </div>
          <div style="display:flex;justify-content:space-between;padding:8px 0;font-weight:700;">
            <span style="color:var(--danger);">Amount Due</span>
            <span id="s_due" style="color:var(--danger);">$0.00</span>
          </div>
          <div id="payStatusBadge" style="text-align:center;margin:10px 0;"></div>

          <div class="form-group">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" class="form-control">
              <?php foreach(['Cash','Card','Insurance','Online','Other'] as $m): ?>
              <option value="<?= $m ?>" <?= ($_POST['payment_method']??'Cash')===$m?'selected':'' ?>><?= $m ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes…"><?= htmlspecialchars($_POST['notes']??'',ENT_QUOTES) ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary w-100 btn-lg">
            <i class="fas fa-file-invoice"></i> Generate Invoice
          </button>
        </div>
      </div>
    </div>
  </div>
</form>
</div></div></div>
<script src="/hospital_management_system/assets/js/main.js"></script>
<script>
function calcTotal() {
  const fields = ['consultation_fee','medicine_fee','room_fee','test_fee','other_fee'];
  let subtotal = 0;
  fields.forEach(f => {
    const v = parseFloat(document.getElementById(f)?.value) || 0;
    document.getElementById('s_'+f).textContent = '$'+v.toFixed(2);
    subtotal += v;
  });
  const discount  = parseFloat(document.getElementById('discount')?.value)    || 0;
  const tax       = parseFloat(document.getElementById('tax')?.value)          || 0;
  const paid      = parseFloat(document.getElementById('paid_amount')?.value)  || 0;
  const total     = subtotal - discount + tax;
  const due       = Math.max(total - paid, 0);

  document.getElementById('s_discount').textContent = '$'+discount.toFixed(2);
  document.getElementById('s_tax').textContent      = '$'+tax.toFixed(2);
  document.getElementById('s_total').textContent    = '$'+total.toFixed(2);
  document.getElementById('s_due').textContent      = '$'+due.toFixed(2);

  const badge = document.getElementById('payStatusBadge');
  if (paid <= 0)       badge.innerHTML = '<span class="badge pay-unpaid" style="font-size:13px;padding:6px 16px;">Unpaid</span>';
  else if (paid >= total) badge.innerHTML = '<span class="badge pay-paid" style="font-size:13px;padding:6px 16px;">Fully Paid</span>';
  else                 badge.innerHTML = '<span class="badge pay-partial" style="font-size:13px;padding:6px 16px;">Partial Payment</span>';
}

function loadAppointments(patientId) {
  const sel = document.getElementById('apptSel');
  sel.innerHTML = '<option value="">Loading…</option>';
  if (!patientId) { sel.innerHTML = '<option value="">— None —</option>'; return; }
  Ajax.get('/hospital_management_system/ajax/billing.php', { action: 'get_appointments', patient_id: patientId })
    .then(res => {
      sel.innerHTML = '<option value="">— None —</option>';
      (res.data || []).forEach(a => {
        const opt = document.createElement('option');
        opt.value = a.id;
        opt.textContent = `${a.appointment_number} — ${a.appointment_date} (${a.status})`;
        sel.appendChild(opt);
      });
    });
}

// Init
document.addEventListener('DOMContentLoaded', () => {
  calcTotal();
  const pSel = document.getElementById('patientSel');
  if (pSel.value) loadAppointments(pSel.value);
});
</script>
</body></html>
