<?php
require_once '../config/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Not authenticated.']); exit; }

$userId  = $_SESSION['user_id'];
$db      = getDB();

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$dob      = !empty($_POST['dob']) ? $_POST['dob'] : null;
$bio      = trim($_POST['bio'] ?? '');
$newPw    = $_POST['new_password'] ?? '';
$confirmPw = $_POST['confirm_password'] ?? '';

if (empty($username) || empty($email)) {
    echo json_encode(['success'=>false,'message'=>'Username and email are required.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success'=>false,'message'=>'Invalid email address.']);
    exit;
}

// Check email uniqueness (exclude current user)
$stmt = $db->prepare('SELECT id FROM users WHERE email=? AND id!=?');
$stmt->bind_param('si', $email, $userId);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['success'=>false,'message'=>'This email is already used by another account.']);
    $stmt->close(); $db->close(); exit;
}
$stmt->close();

// Build update query
if (!empty($newPw)) {
    if (strlen($newPw) < 6) { echo json_encode(['success'=>false,'message'=>'Password must be at least 6 characters.']); exit; }
    if ($newPw !== $confirmPw) { echo json_encode(['success'=>false,'message'=>'Passwords do not match.']); exit; }
    $hashed = password_hash($newPw, PASSWORD_DEFAULT);
    $stmt = $db->prepare('UPDATE users SET username=?, email=?, dob=?, bio=?, password=? WHERE id=?');
    $stmt->bind_param('sssssi', $username, $email, $dob, $bio, $hashed, $userId);
} else {
    $stmt = $db->prepare('UPDATE users SET username=?, email=?, dob=?, bio=? WHERE id=?');
    $stmt->bind_param('ssssi', $username, $email, $dob, $bio, $userId);
}

if ($stmt->execute()) {
    $_SESSION['username'] = $username;
    echo json_encode(['success'=>true,'username'=>$username,'message'=>'Profile updated.']);
} else {
    echo json_encode(['success'=>false,'message'=>'Database error: '.$db->error]);
}
$stmt->close();
$db->close();
?>
