<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$today  = date('Y-m-d');
$db     = getDB();

if ($action === 'add') {
    $name = trim($_POST['habit_name'] ?? '');
    if (empty($name)) { echo json_encode(['success' => false, 'message' => 'Habit name required.']); exit; }
    $stmt = $db->prepare('INSERT INTO habits (user_id, habit_name, completed, habit_date) VALUES (?,?,0,?)');
    $stmt->bind_param('iss', $userId, $name, $today);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
    } else {
        echo json_encode(['success' => false, 'message' => 'DB error.']);
    }

} elseif ($action === 'toggle') {
    $id        = intval($_POST['id'] ?? 0);
    $completed = intval($_POST['completed'] ?? 0);
    $stmt = $db->prepare('UPDATE habits SET completed = ? WHERE id = ? AND user_id = ?');
    $stmt->bind_param('iii', $completed, $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare('DELETE FROM habits WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} else {
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
$db->close();
?>
