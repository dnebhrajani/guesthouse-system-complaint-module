<?php
// complaint_submit.php (PLACEHOLDER)
// Accepts complaint submissions and stores them in JSON for demo.

date_default_timezone_set('Asia/Kolkata');
session_start();

function loadComplaints($storageFile) {
    if (!file_exists($storageFile)) {
        return [];
    }
    $data = json_decode(file_get_contents($storageFile), true);
    return is_array($data) ? $data : [];
}

function persistComplaints($storageFile, array $data) {
    file_put_contents($storageFile, json_encode($data, JSON_PRETTY_PRINT));
}

function validatePhone($phone) {
    // Must be exactly 10 digits
    return preg_match('/^[0-9]{10}$/', $phone);
}

function validateEmail($email) {
    // Standard email validation
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Handle GET request - display success message after redirect
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['success'])) {
    $complaintId = isset($_SESSION['last_complaint_id']) ? $_SESSION['last_complaint_id'] : 'N/A';
    unset($_SESSION['last_complaint_id']); // Clear after displaying
    ?>
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="utf-8">
      <title>Complaint Submitted</title>
    </head>
    <body style="font-family:Arial;padding:20px;">
      <h2>Complaint Submitted</h2>
      <p>Your complaint has been registered.</p>
      <p><b>Complaint ID:</b> <?= htmlspecialchars($complaintId) ?></p>
      <p>Please keep this ID for reference.</p>
      <p><a href="complaint_public.php">Submit another complaint</a></p>
    </body>
    </html>
    <?php
    exit;
}

// Handle POST request - process form submission
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: complaint_public.php');
    exit;
}

$token = $_POST['token'] ?? '';
$name = trim($_POST['guest_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$room = trim($_POST['room_no'] ?? '');
$category = $_POST['category'] ?? '';
$description = trim($_POST['description'] ?? '');

$errors = [];

// Required field validation
if ($token === '') $errors[] = "Token is required.";
if ($name === '') $errors[] = "Name is required.";
if ($category === '') $errors[] = "Category is required.";
if ($description === '') $errors[] = "Description is required.";

// At least one contact method required
if ($phone === '' && $email === '') {
    $errors[] = "Either phone number or email is required.";
}

// Phone validation (if provided)
if ($phone !== '' && !validatePhone($phone)) {
    $errors[] = "Phone number must be exactly 10 digits.";
}

// Email validation (if provided)
if ($email !== '' && !validateEmail($email)) {
    $errors[] = "Invalid email format.";
}

if (!empty($errors)) {
    die("Validation errors: <br>" . implode('<br>', $errors));
}

$storageFile = __DIR__ . '/complaint_storage.json';
$data = loadComplaints($storageFile);

$nextId = count($data) > 0 ? max(array_column($data, 'id')) + 1 : 1;

$data[] = [
    'id' => $nextId,
    'public_token' => $token,
    'guest_name' => $name,
    'phone' => $phone,
    'email' => $email,
    'room_no' => $room,
    'category' => $category,
    'description' => $description,
    'status' => 'OPEN',
    'created_at' => date('c'),
    'updated_at' => date('c')
];

persistComplaints($storageFile, $data);

// Store complaint ID in session and redirect (POST-Redirect-GET pattern)
$_SESSION['last_complaint_id'] = $nextId;
header('Location: complaint_submit.php?success=1');
exit;
