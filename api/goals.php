<?php
require_once '../config/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$db     = getDB();

if ($action === 'add') {
    $title = trim($_POST['goal_title'] ?? '');
    $desc  = trim($_POST['goal_desc'] ?? '');
    $due   = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    if (empty($title)) { echo json_encode(['success'=>false,'message'=>'Goal title required.']); exit; }
    $stmt = $db->prepare('INSERT INTO goals (user_id, goal_title, goal_desc, due_date) VALUES (?,?,?,?)');
    $stmt->bind_param('isss', $userId, $title, $desc, $due);
    echo json_encode(['success' => $stmt->execute(), 'id' => $db->insert_id]);

} elseif ($action === 'update_progress') {
    $id  = intval($_POST['id'] ?? 0);
    $pct = min(100, max(0, intval($_POST['progress'] ?? 0)));
    $stmt = $db->prepare('UPDATE goals SET progress=? WHERE id=? AND user_id=?');
    $stmt->bind_param('iii', $pct, $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} elseif ($action === 'complete') {
    $id = intval($_POST['id'] ?? 0);
    $status = 'completed';
    $progress = 100;
    $stmt = $db->prepare('UPDATE goals SET status=?, progress=? WHERE id=? AND user_id=?');
    $stmt->bind_param('siii', $status, $progress, $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare('DELETE FROM goals WHERE id=? AND user_id=?');
    $stmt->bind_param('ii', $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} else { echo json_encode(['success'=>false,'message'=>'Unknown action.']); }
$db->close();
?>
