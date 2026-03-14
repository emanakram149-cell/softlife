<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false]); exit; }

$userId = $_SESSION['user_id'];
$mood   = trim($_POST['mood'] ?? '');
$note   = trim($_POST['note'] ?? '');
$today  = date('Y-m-d');
$db     = getDB();

if (empty($mood)) { echo json_encode(['success'=>false,'message'=>'Mood required.']); exit; }

// Upsert mood for today
$stmt = $db->prepare('SELECT id FROM moods WHERE user_id=? AND mood_date=?');
$stmt->bind_param('is', $userId, $today);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();

if ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $stmt = $db->prepare('UPDATE moods SET mood=?, note=? WHERE id=?');
    $stmt->bind_param('ssi', $mood, $note, $row['id']);
    echo json_encode(['success' => $stmt->execute()]);
} else {
    $stmt = $db->prepare('INSERT INTO moods (user_id, mood, note, mood_date) VALUES (?,?,?,?)');
    $stmt->bind_param('isss', $userId, $mood, $note, $today);
    echo json_encode(['success' => $stmt->execute()]);
}
$db->close();
?>
