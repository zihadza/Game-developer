<?php
require '../config/db.php';
require '../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$itemId = (int)($_POST['item_id'] ?? 0);
if (!$itemId) { echo json_encode(['ok' => false, 'error' => 'invalid item']); exit; }

$stmt = $pdo->prepare("SELECT subject_id FROM items WHERE id = ?");
$stmt->execute([$itemId]);
$item = $stmt->fetch();
if (!$item) { echo json_encode(['ok' => false, 'error' => 'not found']); exit; }

$sid = $_SESSION['visitor_id'];

$stmt = $pdo->prepare("SELECT id FROM progress WHERE item_id = ? AND session_id = ?");
$stmt->execute([$itemId, $sid]);
$existing = $stmt->fetch();

if ($existing) {
    $pdo->prepare("DELETE FROM progress WHERE id = ?")->execute([$existing['id']]);
    $done = false;
} else {
    $pdo->prepare("INSERT INTO progress (session_id, item_id) VALUES (?, ?)")
        ->execute([$sid, $itemId]);
    $done = true;
}

// subject-level progress
$stmt = $pdo->prepare("
  SELECT COUNT(i.id) AS total,
         SUM(CASE WHEN p.id IS NOT NULL THEN 1 ELSE 0 END) AS done
  FROM items i
  LEFT JOIN progress p ON p.item_id = i.id AND p.session_id = ?
  WHERE i.subject_id = ?
");
$stmt->execute([$sid, $item['subject_id']]);
$r = $stmt->fetch();
$total = (int)$r['total'];
$doneCount = (int)($r['done'] ?? 0);
$pct = $total ? round($doneCount / $total * 100) : 0;

echo json_encode([
    'ok' => true,
    'done' => $done,
    'subject_done' => $doneCount,
    'subject_total' => $total,
    'subject_pct' => $pct,
]);

