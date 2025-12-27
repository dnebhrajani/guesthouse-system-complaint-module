<?php
// send_otp.php
// Sends OTP to guest via email and/or SMS

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load configuration
$config = require __DIR__ . '/config.php';

function loadJson($file) {
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function sendEmailWithPHPMailer($to, $subject, $body, $config) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $config['email']['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['email']['smtp_username'];
        $mail->Password = $config['email']['smtp_password'];
        $mail->SMTPSecure = $config['email']['smtp_secure'];
        $mail->Port = $config['email']['smtp_port'];
        
        // Recipients
        $mail->setFrom($config['email']['from_email'], $config['email']['from_name']);
        $mail->addAddress($to);
        $mail->addReplyTo($config['email']['reply_to']);
        
        // Content
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email send failed: {$mail->ErrorInfo}");
        return false;
    }
}

function sendSMS_MSG91($phone, $message, $config) {
    $authKey = $config['sms']['msg91']['auth_key'];
    $senderId = $config['sms']['msg91']['sender_id'];
    $route = $config['sms']['msg91']['route'];
    
    // MSG91 API endpoint
    $url = "https://api.msg91.com/api/sendhttp.php";
    
    $postData = [
        'authkey' => $authKey,
        'mobiles' => $phone,
        'message' => $message,
        'sender' => $senderId,
        'route' => $route
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode == 200;
}

function sendSMS_Twilio($phone, $message, $config) {
    $accountSid = $config['sms']['twilio']['account_sid'];
    $authToken = $config['sms']['twilio']['auth_token'];
    $fromNumber = $config['sms']['twilio']['from_number'];
    
    $url = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json";
    
    $postData = [
        'From' => $fromNumber,
        'To' => $phone,
        'Body' => $message
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, "{$accountSid}:{$authToken}");
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode == 200 || $httpCode == 201;
}

function sendSMS_TextLocal($phone, $message, $config) {
    $apiKey = $config['sms']['textlocal']['api_key'];
    $sender = $config['sms']['textlocal']['sender'];
    
    $url = "https://api.textlocal.in/send/";
    
    $postData = [
        'apikey' => $apiKey,
        'numbers' => $phone,
        'message' => $message,
        'sender' => $sender
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode == 200;
}

$complaintId = $_POST['complaint_id'] ?? '';
$otp = $_POST['otp'] ?? '';

if ($complaintId === '' || $otp === '') {
    die("Missing required parameters.");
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

$guestName = $complaint['guest_name'] ?? 'Guest';
$guestPhone = $complaint['phone'] ?? '';
$guestEmail = $complaint['email'] ?? '';
$roomNo = $complaint['room_no'] ?? 'N/A';

$emailSent = false;
$smsSent = false;
$errors = [];

// Send Email
if (!empty($guestEmail) && $config['email']['enabled']) {
    $subject = "Guesthouse Complaint Resolution - OTP for Closure";
    $message = "Dear {$guestName},\n\n";
    $message .= "Your complaint (ID: {$complaintId}) for Room {$roomNo} has been resolved.\n\n";
    $message .= "To confirm the closure of your complaint, please use the following OTP:\n\n";
    $message .= "OTP: {$otp}\n\n";
    $message .= "This OTP is valid for 10 minutes.\n\n";
    $message .= "Thank you for your patience.\n\n";
    $message .= "Guesthouse Management";
    
    if ($config['demo_mode']) {
        // Log email for demo purposes
        $logFile = __DIR__ . '/email_log.txt';
        $logEntry = "\n=== Email (Demo Mode) at " . date('Y-m-d H:i:s') . " ===\n";
        $logEntry .= "To: {$guestEmail}\n";
        $logEntry .= "Subject: {$subject}\n";
        $logEntry .= "Message:\n{$message}\n";
        $logEntry .= "================================\n";
        file_put_contents($logFile, $logEntry, FILE_APPEND);
        $emailSent = true;
    } else {
        // Actually send email
        $emailSent = sendEmailWithPHPMailer($guestEmail, $subject, $message, $config);
        if (!$emailSent) {
            $errors[] = "Failed to send email to {$guestEmail}";
        }
    }
}

// Send SMS
if (!empty($guestPhone) && $config['sms']['enabled']) {
    $smsMessage = "Your Guesthouse complaint (ID: {$complaintId}) has been resolved. ";
    $smsMessage .= "OTP for closure: {$otp}. Valid for 10 minutes.";
    
    if ($config['demo_mode']) {
        // Log SMS for demo purposes
        $smsLogFile = __DIR__ . '/sms_log.txt';
        $smsLogEntry = "\n=== SMS (Demo Mode) at " . date('Y-m-d H:i:s') . " ===\n";
        $smsLogEntry .= "To: {$guestPhone}\n";
        $smsLogEntry .= "Message: {$smsMessage}\n";
        $smsLogEntry .= "================================\n";
        file_put_contents($smsLogFile, $smsLogEntry, FILE_APPEND);
        $smsSent = true;
    } else {
        // Actually send SMS based on provider
        $provider = $config['sms']['provider'];
        
        switch ($provider) {
            case 'msg91':
                $smsSent = sendSMS_MSG91($guestPhone, $smsMessage, $config);
                break;
            case 'twilio':
                $smsSent = sendSMS_Twilio($guestPhone, $smsMessage, $config);
                break;
            case 'textlocal':
                $smsSent = sendSMS_TextLocal($guestPhone, $smsMessage, $config);
                break;
            default:
                $errors[] = "Unknown SMS provider: {$provider}";
        }
        
        if (!$smsSent) {
            $errors[] = "Failed to send SMS to {$guestPhone}";
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>OTP Sent</title>
  <style>
    body { font-family:Arial; padding:20px; background:#f6f6f6; }
    .card { max-width:600px; background:#fff; padding:20px; border-radius:12px; margin:20px auto; }
    .success { color:#15803d; font-size:18px; font-weight:600; }
    .info-box { background:#f0f9ff; padding:15px; border-radius:8px; margin:15px 0; }
    .btn { 
      display:inline-block; padding:12px 20px; background:#2563eb; color:#fff; 
      text-decoration:none; border-radius:8px; font-weight:600; margin-top:10px;
    }
    .btn:hover { background:#1d4ed8; }
    .sent-to { margin:10px 0; padding:10px; background:#f0fdf4; border-left:4px solid #15803d; }
    .demo-note { background:#fef3c7; padding:10px; border-radius:6px; margin:15px 0; font-size:13px; }
  </style>
</head>
<body>
  <div class="card">
    <h2 class="success">OTP Sent Successfully</h2>
    
    <div class="info-box">
      <p><b>Complaint ID:</b> <?= htmlspecialchars($complaintId) ?></p>
      <p><b>Guest:</b> <?= htmlspecialchars($guestName) ?></p>
      <p><b>Room:</b> <?= htmlspecialchars($roomNo) ?></p>
    </div>
    
    <p>The OTP has been sent to the guest via:</p>
    
    <div class="sent-to">
      <?php if ($emailSent && $guestEmail): ?>
        <p><b>Email:</b> <?= htmlspecialchars($guestEmail) ?></p>
      <?php endif; ?>
      
      <?php if ($smsSent && $guestPhone): ?>
        <p> <b>SMS:</b> <?= htmlspecialchars($guestPhone) ?></p>
      <?php endif; ?>
    </div>
    
    <?php if (!empty($errors)): ?>
      <div style="background:#fee; padding:10px; border-radius:6px; margin:15px 0; color:#b91c1c;">
        <b>Some issues occurred:</b>
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    
    <?php if ($config['demo_mode']): ?>
      <div class="demo-note">
        <b> Demo Mode Active:</b> Emails and SMS are being logged to 
        <code>email_log.txt</code> and <code>sms_log.txt</code> files instead of being actually sent.
        To enable actual sending, edit <code>config.php</code> and set <code>'demo_mode' => false</code>.
      </div>
    <?php else: ?>
      <div style="background:#d1fae5; padding:10px; border-radius:6px; margin:15px 0; font-size:13px;">
        <b>Production Mode:</b> Emails and SMS are being sent via configured services.
      </div>
    <?php endif; ?>
    
    <p> The OTP is valid for <b>10 minutes</b>.</p>
    <p>The guest can now verify the OTP to confirm complaint closure.</p>
    
    <a href="verify_otp.php?id=<?= htmlspecialchars($complaintId) ?>" class="btn">
      Go to OTP Verification Page
    </a>
    
    <p style="margin-top:20px;">
      <a href="admin_complaint_list.php">← Back to Complaints List</a>
    </p>
  </div>
</body>
</html>
