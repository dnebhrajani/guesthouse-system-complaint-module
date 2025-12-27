<?php
// verify_otp.php (PLACEHOLDER)
// Verifies OTP and marks complaint as CLOSED for the demo.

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
$storageFile = __DIR__ . '/otp_storage.json';

if ($complaintId === '') {
    die("Missing complaint ID.");
}

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredOtp = $_POST['otp'] ?? '';
    if ($enteredOtp === '') {
        $error = "OTP is required.";
    } else {
        $data = loadJson($storageFile);

        foreach ($data as &$row) {
            if ($row['complaint_id'] == $complaintId &&
                !$row['used'] &&
                $row['expires_at'] >= time() &&
                hash('sha256', $enteredOtp) === $row['otp_hash']) {

                $row['used'] = true;
                $success = true;
                break;
            }
        }

        persistJson($storageFile, $data);

        if ($success) {
            markComplaintStatus(__DIR__ . '/complaint_storage.json', $complaintId, 'CLOSED');
        } else {
            $error = "Invalid or expired OTP.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Verify OTP</title>
</head>
<body style="font-family:Arial;padding:20px;">
  <h2>Verify OTP</h2>

  <?php if ($success): ?>
    <h3 style="color:green;">Complaint Closed Successfully</h3>
    <p>Complaint ID <?= $complaintId ?> has been closed.</p>
  <?php else: ?>
    <?php if ($error): ?>
      <p style="color:red;"><?= $error ?></p>
    <?php endif; ?>

    <form method="POST">
      <label>Enter OTP:</label><br><br>
      <input type="text" name="otp" maxlength="6" required>
      <br><br>
      <button type="submit">Verify & Close</button>
    </form>
  <?php endif; ?>
</body>
</html>
