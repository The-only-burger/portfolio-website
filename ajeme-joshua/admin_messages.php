<?php
// admin_messages.php - local admin viewer (UNPROTECTED). Use only for local testing.
$dbHost = 'localhost';
$dbName = 'ajeme_joshua_db';
$dbUser = 'root';
$dbPass = '';

$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    die("DB connect failed: " . $mysqli->connect_error);
}
$res = $mysqli->query("SELECT id, name, email, message, created_at FROM contacts ORDER BY created_at DESC LIMIT 200");
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Messages (admin)</title>
<link rel="stylesheet" href="home.css">
</head><body>
<div class="container" style="padding:24px;">
  <h1>Contact messages (up to 200)</h1>
  <?php if (!$res || $res->num_rows === 0): ?>
    <p>No messages yet.</p>
  <?php else: ?>
    <table style="width:100%;border-collapse:collapse">
      <thead><tr style="text-align:left"><th>ID</th><th>Name</th><th>Email</th><th>Message</th><th>When</th></tr></thead>
      <tbody>
      <?php while($row = $res->fetch_assoc()): ?>
        <tr style="border-top:1px solid rgba(255,255,255,0.05);">
          <td style="padding:8px 6px;"><?php echo htmlspecialchars($row['id']); ?></td>
          <td style="padding:8px 6px;"><?php echo htmlspecialchars($row['name']); ?></td>
          <td style="padding:8px 6px;"><?php echo htmlspecialchars($row['email']); ?></td>
          <td style="padding:8px 6px; white-space:pre-wrap;"><?php echo htmlspecialchars($row['message']); ?></td>
          <td style="padding:8px 6px;"><?php echo htmlspecialchars($row['created_at']); ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
</body></html>
<?php
$mysqli->close();
