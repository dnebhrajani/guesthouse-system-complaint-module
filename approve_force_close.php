<?php
// approve_force_close.php
// Handles head officer's approval/denial of force close requests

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
    return $updated;
}

$token = $_GET['token'] ?? '';
$action = $_GET['action'] ?? '';

if ($token === '' || !in_array($action, ['approve', 'deny'])) {
    die("Invalid request parameters.");
}

// Load force close requests
$requestsFile = __DIR__ . '/force_close_requests.json';
$requests = loadJson($requestsFile);

$request = null;
$requestIndex = null;

foreach ($requests as $index => $req) {
    if ($req['token'] === $token && $req['status'] === 'PENDING') {
        $request = $req;
        $requestIndex = $index;
        break;
    }
}

if (!$request) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Invalid Request</title>
        <style>
            body { font-family: Arial; padding: 20px; background: #f6f6f6; }
            .card { max-width: 600px; background: #fff; padding: 20px; border-radius: 12px; margin: 20px auto; }
        </style>
    </head>
    <body>
        <div class="card">
            <h2 style="color: #b91c1c;">Invalid or Expired Request</h2>
            <p>This force close request is either invalid, has already been processed, or has expired.</p>
            <p>Request Token: <?= htmlspecialchars($token) ?></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$complaintId = $request['complaint_id'];
$complaint = $request['complaint_details'];

// Update request status
$requests[$requestIndex]['status'] = strtoupper($action) . 'D';
$requests[$requestIndex]['processed_at'] = date('c');
$requests[$requestIndex]['action'] = $action;
persistJson($requestsFile, $requests);

$success = false;
if ($action === 'approve') {
    // Close the complaint
    $success = markComplaintStatus(__DIR__ . '/complaint_storage.json', $complaintId, 'CLOSED');
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Force Close <?= ucfirst($action) ?>d</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f6f6f6; }
        .card { max-width: 600px; background: #fff; padding: 20px; border-radius: 12px; margin: 20px auto; }
        .success { color: #15803d; font-size: 20px; font-weight: 600; }
        .denied { color: #b91c1c; font-size: 20px; font-weight: 600; }
        .info-box { background: #f0f9ff; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .detail { margin: 10px 0; padding: 10px; background: #f9fafb; border-left: 3px solid #2563eb; }
        .label { font-weight: 600; color: #374151; }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($action === 'approve'): ?>
            <h2 class="success">Force Close Approved</h2>
            <p>The complaint has been <strong>force closed</strong> without guest OTP verification.</p>
        <?php else: ?>
            <h2 class="denied">Force Close Denied</h2>
            <p>The force close request has been <strong>denied</strong>. The complaint remains in its current status.</p>
        <?php endif; ?>
        
        <div class="info-box">
            <h3>Complaint Details</h3>
            
            <div class="detail">
                <span class="label">Complaint ID:</span> #<?= htmlspecialchars($complaintId) ?>
            </div>
            
            <div class="detail">
                <span class="label">Guest Name:</span> <?= htmlspecialchars($complaint['guest_name']) ?>
            </div>
            
            <div class="detail">
                <span class="label">Room Number:</span> <?= htmlspecialchars($complaint['room_no'] ?? 'N/A') ?>
            </div>
            
            <div class="detail">
                <span class="label">Category:</span> <?= htmlspecialchars($complaint['category']) ?>
            </div>
            
            <div class="detail">
                <span class="label">Description:</span><br>
                <?= nl2br(htmlspecialchars($complaint['description'])) ?>
            </div>
            
            <?php if ($action === 'approve'): ?>
                <div class="detail">
                    <span class="label">New Status:</span> <strong style="color: #15803d;">CLOSED</strong>
                </div>
            <?php else: ?>
                <div class="detail">
                    <span class="label">Current Status:</span> <?= htmlspecialchars($complaint['status']) ?>
                </div>
            <?php endif; ?>
            
            <div class="detail">
                <span class="label">Processed At:</span> <?= date('Y-m-d H:i:s') ?> IST
            </div>
        </div>
        
        <?php if ($action === 'approve'): ?>
            <p style="color: #6b7280; font-size: 14px; margin-top: 20px;">
                <strong>Note:</strong> This complaint was closed without guest verification. 
                This action has been logged for audit purposes.
            </p>
        <?php else: ?>
            <p style="color: #6b7280; font-size: 14px; margin-top: 20px;">
                The staff member who requested this force close will need to use the standard 
                OTP verification process to close this complaint.
            </p>
        <?php endif; ?>
        
        <p style="margin-top: 30px; text-align: center;">
            <a href="admin_complaint_list.php" style="display: inline-block; padding: 12px 20px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">
                View Complaints Dashboard
            </a>
        </p>
    </div>
</body>
</html>
