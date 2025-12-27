<?php
// complaint_public.php (PLACEHOLDER)
// Demo-friendly token handling so the form always renders.

$demoToken = strtoupper(substr(hash('sha256', 'guesthouse_demo_token'), 0, 32));
$token = $_GET['t'] ?? '';
$roomNumber = $_GET['room'] ?? '';  // Get room number from QR code URL
$tokenNote = '';

if ($token === '') {
    $token = $demoToken;
    $tokenNote = 'Using demo token because none was provided.';
} elseif (strlen($token) < 16) {
    $tokenNote = 'Token looks short; continuing in demo mode.';
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Guesthouse Complaint</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f6f6f6; padding:20px; }
    .card { max-width:640px; background:#fff; padding:20px; border-radius:12px; }
    label { font-weight:600; display:block; margin-top:12px; }
    input, textarea, select {
      width:100%; padding:10px; margin-top:6px;
      border:1px solid #ccc; border-radius:8px;
    }
    button {
      margin-top:16px; padding:10px 14px;
      background:#b91c1c; color:#fff; border:0;
      border-radius:10px; cursor:pointer;
    }
  </style>
  <script>
    // Clear form on page load if it was just submitted
    window.addEventListener('pageshow', function(event) {
      // If page is loaded from cache (back button)
      if (event.persisted || performance.getEntriesByType('navigation')[0].type === 'back_forward') {
        document.getElementById('complaintForm').reset();
      }
    });
    
    // Clear form on successful submission
    window.addEventListener('load', function() {
      if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
      }
    });
  </script>
</head>
<body>

<div class="card">
  <h2>Raise a Complaint</h2>
  <p><b>Room/Stay Token:</b> <?= htmlspecialchars(substr($token,0,8)) ?>...</p>
  <?php if ($tokenNote): ?>
    <p style="color:#9a3412;"><?= htmlspecialchars($tokenNote) ?></p>
  <?php endif; ?>

  <form id="complaintForm" method="POST" action="complaint_submit.php" autocomplete="off">
    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

    <label>Your Name *</label>
    <input type="text" name="guest_name" required autocomplete="off">

    <label>Phone Number (at least one contact required)</label>
    <input type="tel" name="phone" pattern="[0-9]{10}" maxlength="10" 
           placeholder="10-digit phone number" 
           title="Please enter exactly 10 digits">

    <label>Email Address (at least one contact required)</label>
    <input type="email" name="email" 
           placeholder="your.email@example.com" 
           title="Please enter a valid email address">

    <label>Room Number<?= $roomNumber ? ' *' : '' ?></label>
    <input type="text" name="room_no" 
           value="<?= htmlspecialchars($roomNumber) ?>"
           <?= $roomNumber ? 'readonly style="background:#f3f4f6; cursor:not-allowed;"' : '' ?>
           placeholder="<?= $roomNumber ? '' : 'e.g., A-101' ?>">

    <label>Category *</label>
    <select name="category" required>
    <option value="">Select</option>
    <option value="ELECTRICAL">Electrical</option>
    <option value="PLUMBING">Plumbing</option>
    <option value="CLEANLINESS">Cleanliness / Housekeeping</option>
    <option value="FACILITIES">Facilities / Appliances</option>
    <option value="SAFETY">Safety</option>
    <option value="STAFF">Staff</option>
    </select>


    <label>Description *</label>
    <textarea name="description"
          rows="5"
          maxlength="500"
          required
          placeholder="Describe the issue clearly (max 500 characters)"></textarea>


    <button type="submit">Submit Complaint</button>
  </form>
</div>

</body>
</html>
