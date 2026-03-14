<?php
require_once '../config/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$today  = date('Y-m-d');
$db     = getDB();

if ($action === 'add') {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (empty($title) || empty($content)) { echo json_encode(['success'=>false,'message'=>'Title and content required.']); exit; }
    $stmt = $db->prepare('INSERT INTO notes (user_id, title, content, note_date) VALUES (?,?,?,?)');
    $stmt->bind_param('isss', $userId, $title, $content, $today);
    echo json_encode(['success' => $stmt->execute(), 'id' => $db->insert_id]);

} elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare('DELETE FROM notes WHERE id=? AND user_id=?');
    $stmt->bind_param('ii', $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} else { echo json_encode(['success'=>false,'message'=>'Unknown action.']); }
$db->close();
?>
