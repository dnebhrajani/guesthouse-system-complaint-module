<?php
// admin_complaint_list.php (PLACEHOLDER ADMIN DASHBOARD)

date_default_timezone_set('Asia/Kolkata');
$storageFile = __DIR__ . '/complaint_storage.json';

function loadComplaints($storageFile) {
    if (!file_exists($storageFile)) {
        // Seed with demo data so the UI is never empty.
        $seed = [
            [
                'id' => 1,
                'public_token' => strtoupper(substr(hash('sha256', 'guesthouse_demo_token'), 0, 32)),
                'guest_name' => 'Demo Guest',
                'phone' => '1234567890',
                'email' => 'demo@example.com',
                'room_no' => 'A-101',
                'category' => 'CLEANLINESS',
                'description' => 'Demo complaint about housekeeping.',
                'status' => 'OPEN',
                'created_at' => date('c', time() - 3600),
                'updated_at' => date('c', time() - 3600),
            ],
            [
                'id' => 2,
                'public_token' => strtoupper(substr(hash('sha256', 'guesthouse_demo_token'), 0, 32)),
                'guest_name' => 'Another Guest',
                'phone' => '5551234567',
                'email' => '',
                'room_no' => 'B-202',
                'category' => 'FACILITIES',
                'description' => 'Demo complaint about AC not working.',
                'status' => 'IN_PROGRESS',
                'created_at' => date('c', time() - 7200),
                'updated_at' => date('c', time() - 1800),
            ],
        ];
        file_put_contents($storageFile, json_encode($seed, JSON_PRETTY_PRINT));
        return $seed;
    }

    $complaints = json_decode(file_get_contents($storageFile), true);
    return is_array($complaints) ? $complaints : [];
}

function persistComplaints($storageFile, array $data) {
    file_put_contents($storageFile, json_encode($data, JSON_PRETTY_PRINT));
}

$complaints = loadComplaints($storageFile);

// Handle simple status transitions for demo buttons
$action = $_GET['action'] ?? '';
$actionId = isset($_GET['id']) ? (int) $_GET['id'] : null;
$redirectNeeded = false;

if ($action && $actionId) {
    foreach ($complaints as &$c) {
        if ($c['id'] === $actionId) {
            if ($action === 'progress') {
                $c['status'] = 'IN_PROGRESS';
            } elseif ($action === 'close') {
                $c['status'] = 'CLOSED';
            }
            $c['updated_at'] = date('c');
            $redirectNeeded = true;
            break;
        }
    }
    unset($c);

    if ($redirectNeeded) {
        persistComplaints($storageFile, $complaints);
        header("Location: admin_complaint_list.php");
        exit;
    }
}

// Optional status filter
$filterStatus = $_GET['status'] ?? '';
if ($filterStatus !== '') {
    $complaints = array_values(array_filter($complaints, function($c) use ($filterStatus) {
        return strtoupper($c['status']) === strtoupper($filterStatus);
    }));
}

// Sort newest first
usort($complaints, function($a, $b) {
    return strcmp($b['created_at'], $a['created_at']);
});
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin – Complaints Dashboard</title>
  <style>
    body { font-family: Arial, sans-serif; background:#f5f5f5; padding:20px; }
    h2 { margin-bottom: 8px; }
    .filters a { margin-right: 10px; text-decoration:none; }
    table { width:100%; background:#fff; border-collapse:collapse; margin-top:12px; }
    th, td { padding:10px; border-bottom:1px solid #ddd; vertical-align:top; }
    th { background:#fafafa; text-align:left; }
    .status { font-weight:600; }
    .OPEN { color:#b91c1c; }
    .IN_PROGRESS { color:#b45309; }
    .CLOSED { color:#15803d; }
    .btn {
      padding:6px 10px; border-radius:8px; text-decoration:none;
      background:#2563eb; color:#fff; font-size:13px;
    }
    .btn.warn { background:#b45309; }
    .btn.danger { background:#b91c1c; }
  </style>
</head>
<body>

<h2>Guesthouse Complaints</h2>

<div class="filters">
  Filter:
  <a href="admin_complaint_list.php">All</a>
  <a href="?status=OPEN">Open</a>
  <a href="?status=IN_PROGRESS">In Progress</a>
  <a href="?status=CLOSED">Closed</a>
</div>

<table>
  <thead>
    <tr>
      <th>ID</th>
      <th>Room</th>
      <th>Guest</th>
      <th>Category</th>
      <th>Description</th>
      <th>Status</th>
      <th>Updated</th>
      <th>Created</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if (count($complaints) === 0): ?>
      <tr><td colspan="7">No complaints found.</td></tr>
    <?php else: ?>
      <?php foreach ($complaints as $c): ?>
        <tr>
          <td><?= $c['id'] ?></td>
          <td><?= htmlspecialchars($c['room_no']) ?></td>
          <td>
            <?= htmlspecialchars($c['guest_name']) ?><br>
            <small>
              <?php 
                // Handle both old 'contact' field and new 'phone'/'email' fields
                if (isset($c['phone']) || isset($c['email'])) {
                  $contactParts = [];
                  if (!empty($c['phone'])) {
                    $contactParts[] = 'Phone: ' . htmlspecialchars($c['phone']);
                  }
                  if (!empty($c['email'])) {
                    $contactParts[] = 'Email: ' . htmlspecialchars($c['email']);
                  }
                  echo implode('<br>', $contactParts);
                } elseif (isset($c['contact']) && $c['contact'] !== '') {
                  // Fallback for old data structure
                  echo htmlspecialchars($c['contact']);
                } else {
                  echo '<em>No contact info</em>';
                }
              ?>
            </small>
          </td>
          <td><?= htmlspecialchars($c['category']) ?></td>
          <td><?= nl2br(htmlspecialchars($c['description'])) ?></td>
          <td class="status <?= $c['status'] ?>">
            <?= $c['status'] ?>
          </td>
          <td><?= $c['updated_at'] ?? $c['created_at'] ?></td>
          <td><?= $c['created_at'] ?></td>
          <td>
            <?php if ($c['status'] !== 'CLOSED'): ?>
              <a class="btn warn" href="?action=progress&id=<?= $c['id'] ?>">Mark In Progress</a><br><br>
              <a class="btn" href="generate_otp.php?id=<?= $c['id'] ?>">Generate OTP</a><br><br>
              <a class="btn danger" href="request_force_close.php?id=<?= $c['id'] ?>">Request Force Close</a>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>

</body>
</html>
