<?php
// request_force_close.php
// Admin requests force close approval from head officer

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$config = require __DIR__ . '/config.php';

function loadJson($file) {
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function persistJson($file, array $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

function sendEmailWithPHPMailer($to, $subject, $body, $config) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = $config['email']['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['email']['smtp_username'];
        $mail->Password = $config['email']['smtp_password'];
        $mail->SMTPSecure = $config['email']['smtp_secure'];
        $mail->Port = $config['email']['smtp_port'];
        $mail->setFrom($config['email']['from_email'], $config['email']['from_name']);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email send failed: {$mail->ErrorInfo}");
        return false;
    }
}

$complaintId = $_GET['id'] ?? '';
if ($complaintId === '') {
    die("Missing complaint ID.");
}

// Load complaint details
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

if ($complaint['status'] === 'CLOSED') {
    die("Complaint is already closed.");
}

// Generate unique request token
$requestToken = bin2hex(random_bytes(16));

// Store force close request
$requestsFile = __DIR__ . '/force_close_requests.json';
$requests = loadJson($requestsFile);

$requests[] = [
    'token' => $requestToken,
    'complaint_id' => $complaintId,
    'requested_at' => date('c'),
    'status' => 'PENDING',
    'complaint_details' => $complaint
];

persistJson($requestsFile, $requests);

// Prepare email content
$guestName = htmlspecialchars($complaint['guest_name']);
$roomNo = htmlspecialchars($complaint['room_no'] ?? 'N/A');
$category = htmlspecialchars($complaint['category']);
$description = nl2br(htmlspecialchars($complaint['description']));
$phone = htmlspecialchars($complaint['phone'] ?? 'N/A');
$email = htmlspecialchars($complaint['email'] ?? 'N/A');
$status = htmlspecialchars($complaint['status']);
$createdAt = htmlspecialchars($complaint['created_at']);

// Base URL - adjust this based on your server
$baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
$approveUrl = $baseUrl . '/approve_force_close.php?token=' . $requestToken . '&action=approve';
$denyUrl = $baseUrl . '/approve_force_close.php?token=' . $requestToken . '&action=deny';

$emailSubject = "Force Close Request - Complaint #{$complaintId}";
$emailBody = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #b91c1c; color: white; padding: 15px; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 20px; border: 1px solid #e5e7eb; }
        .detail-row { margin: 10px 0; padding: 10px; background: white; border-left: 3px solid #2563eb; }
        .detail-label { font-weight: 600; color: #374151; }
        .button-container { text-align: center; margin: 30px 0; }
        .button { display: inline-block; padding: 12px 30px; margin: 0 10px; text-decoration: none; border-radius: 8px; font-weight: 600; }
        .approve-btn { background: #15803d; color: white; }
        .deny-btn { background: #b91c1c; color: white; }
        .footer { margin-top: 20px; padding: 15px; background: #f3f4f6; border-radius: 0 0 8px 8px; font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>Force Close Request - Approval Required</h2>
        </div>
        
        <div class='content'>
            <p><strong>A staff member has requested to force close the following complaint without guest OTP verification:</strong></p>
            
            <div class='detail-row'>
                <span class='detail-label'>Complaint ID:</span> #{$complaintId}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Guest Name:</span> {$guestName}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Room Number:</span> {$roomNo}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Contact:</span><br>
                Phone: {$phone}<br>
                Email: {$email}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Category:</span> {$category}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Description:</span><br>
                {$description}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Current Status:</span> {$status}
            </div>
            
            <div class='detail-row'>
                <span class='detail-label'>Created At:</span> {$createdAt}
            </div>
            
            <div class='button-container'>
                <a href='{$approveUrl}' class='button approve-btn'>APPROVE FORCE CLOSE</a>
                <a href='{$denyUrl}' class='button deny-btn'>DENY REQUEST</a>
            </div>
            
            <p style='margin-top: 20px; color: #6b7280; font-size: 13px;'>
                <strong>Note:</strong> Approving will close this complaint without guest OTP verification. 
                This should only be used in exceptional cases.
            </p>
        </div>
        
        <div class='footer'>
            This is an automated message from the Guesthouse Complaint Management System.<br>
            Request Token: {$requestToken}
        </div>
    </div>
</body>
</html>
";

$emailSent = false;
$headOfficerEmail = $config['head_officer_email'];

if ($config['demo_mode']) {
    // Log email for demo
    $logFile = __DIR__ . '/email_log.txt';
    $logEntry = "\n=== Force Close Request Email (Demo Mode) at " . date('Y-m-d H:i:s') . " ===\n";
    $logEntry .= "To: {$headOfficerEmail}\n";
    $logEntry .= "Subject: {$emailSubject}\n";
    $logEntry .= "Approve URL: {$approveUrl}\n";
    $logEntry .= "Deny URL: {$denyUrl}\n";
    $logEntry .= "================================\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    $emailSent = true;
} else {
    $emailSent = sendEmailWithPHPMailer($headOfficerEmail, $emailSubject, $emailBody, $config);
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Force Close Request Sent</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f6f6f6; }
        .card { max-width: 600px; background: #fff; padding: 20px; border-radius: 12px; margin: 20px auto; }
        .success { color: #15803d; font-size: 18px; font-weight: 600; }
        .info-box { background: #fef3c7; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #f59e0b; }
        .btn { display: inline-block; padding: 12px 20px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600; margin-top: 10px; }
        .btn:hover { background: #1d4ed8; }
        .detail { margin: 10px 0; padding: 10px; background: #f0f9ff; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="card">
        <?php if ($emailSent): ?>
            <h2 class="success">Force Close Request Sent</h2>
            
            <div class="info-box">
                <strong>Awaiting Head Officer Approval</strong><br>
                An email has been sent to the head officer with complaint details and approval options.
            </div>
            
            <div class="detail">
                <strong>Complaint ID:</strong> <?= htmlspecialchars($complaintId) ?>
            </div>
            
            <div class="detail">
                <strong>Guest:</strong> <?= $guestName ?>
            </div>
            
            <div class="detail">
                <strong>Sent to:</strong> <?= htmlspecialchars($headOfficerEmail) ?>
            </div>
            
            <?php if ($config['demo_mode']): ?>
                <div style="background: #d1fae5; padding: 10px; border-radius: 6px; margin: 15px 0; font-size: 13px;">
                    <strong>Demo Mode:</strong> Email logged to <code>email_log.txt</code>. 
                    Check the log file to see the approval/denial links that would be sent to the head officer.
                </div>
            <?php endif; ?>
            
            <p style="margin-top: 20px; color: #6b7280; font-size: 14px;">
                The complaint will remain in its current status until the head officer responds.
            </p>
            
        <?php else: ?>
            <h2 style="color: #b91c1c;">Failed to Send Request</h2>
            <p>There was an error sending the force close request email. Please try again or contact IT support.</p>
        <?php endif; ?>
        
        <p style="margin-top: 20px;">
            <a href="admin_complaint_list.php">← Back to Complaints List</a>
        </p>
    </div>
</body>
</html>
