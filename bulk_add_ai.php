<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../services/FoodEstimator.php';

header('Content-Type: application/json; charset=utf-8');
start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$uid = (int)$_SESSION['uid'];
$in  = json_decode(file_get_contents('php://input'), true) ?: [];
$line = trim((string)($in['line'] ?? ''));

if ($line === '') { echo json_encode(['error'=>'empty']); exit; }

$items = FoodEstimator::parseBulkLine($line);

// Get current time in Asia/Kolkata timezone (config timezone)
$userTz = new DateTimeZone('Asia/Kolkata');
$now = new DateTime('now', $userTz);
$entryDate = $now->format('Y-m-d');
$createdAt = $now->format('Y-m-d H:i:s');

$pdo = DB::conn();
$ins = $pdo->prepare("
  INSERT INTO food_entries (user_id, item, grams, quantity_text, calories, protein_g, carbs_g, fats_g, sugar_g, entry_date, created_at)
  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$saved = [];
foreach ($items as $it) {
    $item = trim((string)($it['item'] ?? ''));
    $grams = (float)($it['grams'] ?? 0);
    $qtytxt = trim((string)($it['qty_text'] ?? ''));

    if ($item === '') continue;
    if ($grams <= 0) $grams = 100.0;

    $tot = FoodEstimator::estimateTotals($item, $grams);
    $ins->execute([
        $uid, $item, $grams, $qtytxt ?: null,
        $tot['calories'], $tot['protein_g'], $tot['carbs_g'], $tot['fats_g'], $tot['sugar_g'],
        $entryDate, $createdAt
    ]);

    $saved[] = [
        'item'=>$item, 'grams'=>$grams, 'quantity_text'=>$qtytxt,
        'calories'=>$tot['calories'], 'protein_g'=>$tot['protein_g'], 'carbs_g'=>$tot['carbs_g'], 
        'fats_g'=>$tot['fats_g'], 'sugar_g'=>$tot['sugar_g'],
        'entry_date'=>$entryDate, 'entry_time'=>$now->format('H:i:s')
    ];
}

echo json_encode(['ok'=>true, 'count'=>count($saved), 'items'=>$saved], JSON_UNESCAPED_UNICODE);