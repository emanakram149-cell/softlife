<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$gender   = $_POST['gender'] ?? '';
$dob      = $_POST['dob'] ?? null;
$captcha  = intval($_POST['captcha'] ?? -1);

// Validate captcha
if (!isset($_SESSION['captcha_answer']) || $captcha !== $_SESSION['captcha_answer']) {
    echo json_encode(['success' => false, 'message' => 'Captcha answer is incorrect.']);
    exit;
}
unset($_SESSION['captcha_answer']);

// Basic validation
if (empty($username) || empty($email) || empty($password) || empty($gender)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}
if ($password !== $confirm) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
    exit;
}
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}
if (!in_array($gender, ['male', 'female'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid gender value.']);
    exit;
}

$db = getDB();

// Check duplicate email
$stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'This email is already registered.']);
    $stmt->close(); $db->close(); exit;
}
$stmt->close();

// Hash password & insert
$hashed = password_hash($password, PASSWORD_DEFAULT);
$dobVal = (!empty($dob)) ? $dob : null;
$stmt = $db->prepare('INSERT INTO users (username, email, password, gender, dob) VALUES (?,?,?,?,?)');
$stmt->bind_param('sssss', $username, $email, $hashed, $gender, $dobVal);

if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    $_SESSION['user_id']  = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['gender']   = $gender;
    echo json_encode(['success' => true, 'message' => 'Account created successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $db->error]);
}

$stmt->close();
$db->close();
?>
