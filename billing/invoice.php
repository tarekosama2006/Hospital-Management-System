<?php
/**
 * Invoice / Print Page
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, p.full_name, p.patient_number, p.phone AS p_phone, p.address AS p_address, p.blood_group,
           s.hospital_name, s.hospital_email, s.hospital_phone, s.hospital_address, s.currency
    FROM bills b
    JOIN patients p ON p.id=b.patient_id
    CROSS JOIN settings s
    WHERE b.id=?
    LIMIT 1
");
$stmt->execute([$id]);
$bill = $stmt->fetch();
if (!$bill) { header('Location:/hospital_management_system/billing/index.php'); exit; }

$settings = ['hospital_name'=>$bill['hospital_name'],'hospital_email'=>$bill['hospital_email'],'hospital_phone'=>$bill['hospital_phone'],'hospital_address'=>$bill['hospital_address']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Invoice <?= htmlspecialchars($bill['bill_number'],ENT_QUOTES) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', sans-serif; background: #f5f5f5; color: #333; font-size: 14px; }
    .invoice-wrap { max-width: 800px; margin: 20px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
    .invoice-header { background: linear-gradient(135deg,#1E3A5F,#2563EB); color: #fff; padding: 32px 40px; }
    .invoice-header h1 { font-size: 28px; font-weight: 800; margin-bottom: 4px; }
    .invoice-header p  { font-size: 13px; opacity: .8; }
    .invoice-meta { display: flex; justify-content: space-between; align-items: flex-start; }
    .invoice-meta .meta-right { text-align: right; }
    .invoice-body { padding: 32px 40px; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
    .info-box { background: #f8fafc; border-radius: 8px; padding: 16px 18px; }
    .info-box h4 { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #64748b; margin-bottom: 10px; }
    .info-box p  { font-size: 13px; color: #334155; line-height: 1.7; }
    .info-box .name { font-size: 16px; font-weight: 700; margin-bottom: 4px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
    thead th { background: #1E3A5F; color: #fff; padding: 12px 16px; text-align: left; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
    tbody td { padding: 12px 16px; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:nth-child(even) { background: #f8fafc; }
    .totals-table { width: 280px; margin-left: auto; }
    .totals-table td { padding: 8px 12px; font-size: 13px; }
    .totals-table .grand-total td { background: #1E3A5F; color: #fff; font-size: 16px; font-weight: 800; border-radius: 4px; }
    .status-badge { display: inline-block; padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
    .status-paid    { background: #D1FAE5; color: #059669; }
    .status-unpaid  { background: #FEE2E2; color: #DC2626; }
    .status-partial { background: #FEF3C7; color: #D97706; }
    .invoice-footer { background: #f8fafc; border-top: 2px solid #e2e8f0; padding: 20px 40px; text-align: center; font-size: 12px; color: #64748b; }
    .print-actions { position: fixed; bottom: 24px; right: 24px; display: flex; gap: 10px; }
    .print-btn { padding: 12px 20px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; border: none; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,0,0,.2); }
    .btn-print { background: #2563EB; color: #fff; }
    .btn-back  { background: #fff; color: #334155; border: 1.5px solid #e2e8f0; }
    @media print {
      .print-actions { display: none; }
      body { background: #fff; }
      .invoice-wrap { box-shadow: none; margin: 0; border-radius: 0; }
    }
  </style>
</head>
<body>

<div class="invoice-wrap">
  <!-- Header -->
  <div class="invoice-header">
    <div class="invoice-meta">
      <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
          <div style="width:48px;height:48px;background:rgba(255,255,255,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:22px;"><i class="fas fa-hospital-alt"></i></div>
          <div>
            <h1><?= htmlspecialchars($bill['hospital_name'],ENT_QUOTES) ?></h1>
            <p><?= htmlspecialchars($bill['hospital_address']??'',ENT_QUOTES) ?></p>
          </div>
        </div>
        <p><i class="fas fa-phone"></i> <?= htmlspecialchars($bill['hospital_phone']??'',ENT_QUOTES) ?>
           &nbsp;|&nbsp; <i class="fas fa-envelope"></i> <?= htmlspecialchars($bill['hospital_email']??'',ENT_QUOTES) ?></p>
      </div>
      <div class="meta-right">
        <div style="font-size:32px;font-weight:800;letter-spacing:1px;opacity:.9;">INVOICE</div>
        <div style="font-size:16px;font-weight:700;margin:6px 0;"><?= htmlspecialchars($bill['bill_number'],ENT_QUOTES) ?></div>
        <div style="font-size:12px;opacity:.8;">Date: <?= date('F j, Y',strtotime($bill['created_at'])) ?></div>
        <div style="margin-top:10px;">
          <span class="status-badge status-<?= strtolower($bill['payment_status']) ?>"><?= $bill['payment_status'] ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- Body -->
  <div class="invoice-body">
    <!-- Info Grid -->
    <div class="info-grid">
      <div class="info-box">
        <h4><i class="fas fa-user"></i> &nbsp;Bill To</h4>
        <p class="name"><?= htmlspecialchars($bill['full_name'],ENT_QUOTES) ?></p>
        <p>Patient ID: <?= htmlspecialchars($bill['patient_number'],ENT_QUOTES) ?></p>
        <?php if ($bill['p_phone']): ?><p>Phone: <?= htmlspecialchars($bill['p_phone'],ENT_QUOTES) ?></p><?php endif; ?>
        <?php if ($bill['p_address']): ?><p><?= htmlspecialchars($bill['p_address'],ENT_QUOTES) ?></p><?php endif; ?>
        <p>Blood Group: <strong><?= htmlspecialchars($bill['blood_group'],ENT_QUOTES) ?></strong></p>
      </div>
      <div class="info-box">
        <h4><i class="fas fa-info-circle"></i> &nbsp;Invoice Details</h4>
        <p>Invoice No: <strong><?= htmlspecialchars($bill['bill_number'],ENT_QUOTES) ?></strong></p>
        <p>Issue Date: <strong><?= date('F j, Y',strtotime($bill['created_at'])) ?></strong></p>
        <p>Payment Method: <strong><?= htmlspecialchars($bill['payment_method']??'Cash',ENT_QUOTES) ?></strong></p>
        <p>Status: <span class="status-badge status-<?= strtolower($bill['payment_status']) ?>"><?= $bill['payment_status'] ?></span></p>
      </div>
    </div>

    <!-- Fee Table -->
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Description</th>
          <th style="text-align:right;">Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $lineItems = [
          [1,'Consultation Fee',            $bill['consultation_fee']],
          [2,'Medicine / Pharmacy Fee',     $bill['medicine_fee']],
          [3,'Room / Accommodation Fee',    $bill['room_fee']],
          [4,'Laboratory / Test Fee',       $bill['test_fee']],
          [5,'Other Charges',               $bill['other_fee']],
        ];
        foreach ($lineItems as [$n,$desc,$amt]):
          if ($amt <= 0) continue;
        ?>
        <tr>
          <td><?= $n ?></td>
          <td><?= $desc ?></td>
          <td style="text-align:right;font-weight:600;">$<?= number_format($amt,2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Totals -->
    <table class="totals-table">
      <tbody>
        <?php
        $subtotal = $bill['consultation_fee']+$bill['medicine_fee']+$bill['room_fee']+$bill['test_fee']+$bill['other_fee'];
        ?>
        <tr><td>Subtotal:</td><td style="text-align:right;">$<?= number_format($subtotal,2) ?></td></tr>
        <?php if ($bill['discount'] > 0): ?>
        <tr><td style="color:#dc2626;">Discount:</td><td style="text-align:right;color:#dc2626;">−$<?= number_format($bill['discount'],2) ?></td></tr>
        <?php endif; ?>
        <?php if ($bill['tax'] > 0): ?>
        <tr><td style="color:#d97706;">Tax / VAT:</td><td style="text-align:right;color:#d97706;">+$<?= number_format($bill['tax'],2) ?></td></tr>
        <?php endif; ?>
        <tr class="grand-total">
          <td><strong>TOTAL</strong></td>
          <td style="text-align:right;"><strong>$<?= number_format($bill['total_amount'],2) ?></strong></td>
        </tr>
        <tr><td style="color:#059669;">Amount Paid:</td><td style="text-align:right;color:#059669;">$<?= number_format($bill['paid_amount'],2) ?></td></tr>
        <tr style="font-weight:700;">
          <td style="color:#dc2626;">Balance Due:</td>
          <td style="text-align:right;color:#dc2626;">$<?= number_format($bill['due_amount'],2) ?></td>
        </tr>
      </tbody>
    </table>

    <?php if ($bill['notes']): ?>
    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:14px 16px;margin-top:20px;">
      <strong style="font-size:12px;text-transform:uppercase;letter-spacing:.5px;color:#92400e;">Notes:</strong>
      <p style="font-size:13px;color:#334155;margin-top:6px;"><?= nl2br(htmlspecialchars($bill['notes'],ENT_QUOTES)) ?></p>
    </div>
    <?php endif; ?>
  </div>

  <div class="invoice-footer">
    <p>Thank you for choosing <?= htmlspecialchars($bill['hospital_name'],ENT_QUOTES) ?></p>
    <p style="margin-top:4px;">If you have any questions, contact us at <?= htmlspecialchars($bill['hospital_email']??'',ENT_QUOTES) ?></p>
  </div>
</div>

<!-- Print Actions -->
<div class="print-actions no-print">
  <button class="print-btn btn-back" onclick="window.close()"><i class="fas fa-arrow-left"></i> Back</button>
  <button class="print-btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print Invoice</button>
</div>

</body>
</html>
