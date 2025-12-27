<?php
// generate_otp.php (PLACEHOLDER)
// Generates OTP, stores hash in JSON, and marks complaint as IN_PROGRESS.

date_default_timezone_set('Asia/Kolkata');

function loadJson($file) {
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function persistJson($file, array $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

function markComplaintStatus($storageFile, $complaintId, $status) {
    $complaints = loadJson($storageFile);
    $updated = false;
    foreach ($complaints as &$c) {
        if ($c['id'] == $complaintId) {
            $c['status'] = $status;
            $c['updated_at'] = date('c');
            $updated = true;
            break;
        }
    }
    if ($updated) {
        persistJson($storageFile, $complaints);
    }
}

$complaintId = $_GET['id'] ?? '';
if ($complaintId === '') {
    die("Missing complaint ID.");
}

// Load complaint details to get contact info
$complaintStorage = __DIR__ . '/complaint_storage.json';
$complaints = loadJson($complaintStorage);
$complaint = null;
foreach ($complaints as $c) {
    if ($c['id'] == $complaintId) {
        $complaint = $c;
        break;
    }
}

if (!$complaint) {
    die("Complaint not found.");
}

$guestPhone = $complaint['phone'] ?? '';
$guestEmail = $complaint['email'] ?? '';
$guestName = $complaint['guest_name'] ?? 'Guest';

if (empty($guestPhone) && empty($guestEmail)) {
    die("No contact information available for this complaint.");
}

// Generate 6-digit OTP
$otp = random_int(100000, 999999);
$otpHash = hash('sha256', $otp);
$expiresAt = time() + (10 * 60); // 10 minutes

$otpStorage = __DIR__ . '/otp_storage.json';
$otpData = loadJson($otpStorage);

$otpData[] = [
    'complaint_id' => $complaintId,
    'otp_hash' => $otpHash,
    'expires_at' => $expiresAt,
    'used' => false,
    'created_at' => time()
];

persistJson($otpStorage, $otpData);

// Mark complaint as in progress for visibility on the dashboard.
markComplaintStatus(__DIR__ . '/complaint_storage.json', $complaintId, 'IN_PROGRESS');
?>
<!DOCTYPE html>
<html>
<head>
  <title>OTP Generated</title>
  <style>
    body { font-family:Arial; padding:20px; }
    .info-box { background:#f0f9ff; padding:15px; border-radius:8px; margin:15px 0; }
    .btn { 
      display:inline-block; padding:12px 20px; background:#2563eb; color:#fff; 
      text-decoration:none; border-radius:8px; font-weight:600; margin-top:10px;
    }
    .btn:hover { background:#1d4ed8; }
    .contact-info { margin:10px 0; font-size:14px; }
  </style>
</head>
<body>
  <h2>OTP Generated</h2>
  <div class="info-box">
    <p><b>Complaint ID:</b> <?= htmlspecialchars($complaintId) ?></p>
    <p><b>Guest:</b> <?= htmlspecialchars($guestName) ?></p>
    <div class="contact-info">
      <p><b>Contact Information:</b></p>
      <?php if ($guestPhone): ?>
        <p>  Phone: <?= htmlspecialchars($guestPhone) ?></p>
      <?php endif; ?>
      <?php if ($guestEmail): ?>
        <p>  Email: <?= htmlspecialchars($guestEmail) ?></p>
      <?php endif; ?>
    </div>
  </div>
  
  <p>OTP has been generated and is valid for 10 minutes.</p>
  <p>Click the button below to send the OTP to the guest's registered contact information.</p>

  <form method="POST" action="send_otp.php">
    <input type="hidden" name="complaint_id" value="<?= htmlspecialchars($complaintId) ?>">
    <input type="hidden" name="otp" value="<?= htmlspecialchars($otp) ?>">
    <button type="submit" class="btn"> Share this OTP with the guest to confirm closure</button>
  </form>
  
  <p style="margin-top:20px;">
    <a href="admin_complaint_list.php">← Back to Complaints</a>
  </p>
</body>
</html>
