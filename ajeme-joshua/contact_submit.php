<?php
// contact_submit.php
// Safe server endpoint to accept POSTs (form-encoded or JSON) and insert into MySQL.
// Drops a small debug log to contact_debug.log for troubleshooting.

// ----- CONFIG: edit if your MySQL user or DB differ -----
$dbHost = 'localhost';    // try 'localhost' first
$dbName = 'ajeme_joshua_db';
$dbUser = 'root';
$dbPass = '';             // XAMPP default is empty; change if you've set one
$maxMessageLength = 8000;
$logFile = __DIR__ . '/contact_debug.log';

// ----- helpers -----
function jsonResponse($ok, $message, $extra = []) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}
function logLine($msg, $file) {
    @file_put_contents($file, "[".date('Y-m-d H:i:s')."] ".$msg.PHP_EOL, FILE_APPEND);
}

// ----- Accept only POST -----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    jsonResponse(false, 'Method not allowed. Use POST.');
}

// ----- read input (form-encoded OR JSON) -----
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = [];
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true) ?: [];
} else {
    $input = $_POST;
}

// sanitize/trim
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$message = trim($input['message'] ?? '');

// simple logging for debug
logLine("Received POST: name=" . substr($name,0,120) . " email=" . substr($email,0,120), $logFile);

// validation
if ($name === '' || $email === '' || $message === '') {
    http_response_code(400);
    logLine("Validation failed: empty field", $logFile);
    jsonResponse(false, 'Please fill all required fields.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    logLine("Validation failed: invalid email: $email", $logFile);
    jsonResponse(false, 'Invalid email address.');
}
if (mb_strlen($message) > $maxMessageLength) {
    http_response_code(400);
    logLine("Validation failed: message too long", $logFile);
    jsonResponse(false, 'Message too long.');
}

// insert into DB
$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    http_response_code(500);
    $err = "DB connect failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}";
    logLine($err, $logFile);
    jsonResponse(false, 'Database connection failed.');
}
$mysqli->set_charset('utf8mb4');

$stmt = $mysqli->prepare("INSERT INTO contacts (name, email, message) VALUES (?, ?, ?)");
if (!$stmt) {
    http_response_code(500);
    $err = "Prepare failed: " . $mysqli->error;
    logLine($err, $logFile);
    jsonResponse(false, 'Database prepare failed.');
}
$stmt->bind_param('sss', $name, $email, $message);
$exec = $stmt->execute();
if (!$exec) {
    http_response_code(500);
    $err = "Execute failed: " . $stmt->error;
    logLine($err, $logFile);
    $stmt->close();
    $mysqli->close();
    jsonResponse(false, 'Database insert failed.');
}

$stmt->close();
$mysqli->close();

logLine("Insert OK for email={$email}", $logFile);
jsonResponse(true, 'Message received. Thank you!');
