<?php
require_once '../config/db.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$today  = date('Y-m-d');
$db     = getDB();

if ($action === 'add') {
    $name = trim($_POST['activity_name'] ?? '');
    $dur  = intval($_POST['duration'] ?? 0);
    if (empty($name)) { echo json_encode(['success'=>false,'message'=>'Activity name required.']); exit; }
    $stmt = $db->prepare('INSERT INTO activities (user_id, activity_name, duration, activity_date) VALUES (?,?,?,?)');
    $stmt->bind_param('isis', $userId, $name, $dur, $today);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'id'=>$stmt->insert_id]);
    } else { echo json_encode(['success'=>false]); }

} elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare('DELETE FROM activities WHERE id=? AND user_id=?');
    $stmt->bind_param('ii', $id, $userId);
    echo json_encode(['success' => $stmt->execute()]);

} else { echo json_encode(['success'=>false,'message'=>'Unknown action.']); }
$db->close();
?>
