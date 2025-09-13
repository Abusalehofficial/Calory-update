<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/FoodEntry.php';
require_once __DIR__ . '/../services/FoodEstimator.php';
require_once __DIR__ . '/../services/AiClient.php';

header('Content-Type: application/json; charset=utf-8');
start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$uid     = (int)$_SESSION['uid'];
$in      = json_decode(file_get_contents('php://input'), true) ?: [];
$item    = trim((string)($in['item'] ?? ''));
$qtyText = trim((string)($in['quantity'] ?? ($in['quantity_g'] ?? '')));
$desc    = trim((string)($in['description'] ?? ''));

$grams = (float)($in['grams'] ?? 0);
if ($grams <= 0 && $qtyText !== '') { $grams = FoodEstimator::estimateGrams($item, $qtyText); }
if ($item === '' || $grams <= 0) { echo json_encode(['error'=>'invalid_input']); exit; }

$tot = FoodEstimator::estimateTotals($item, $grams);

// Get current time in Asia/Kolkata timezone (config timezone)
$userTz = new DateTimeZone('Asia/Kolkata');
$now = new DateTime('now', $userTz);
$entryDate = $now->format('Y-m-d');
$createdAt = $now->format('Y-m-d H:i:s');

$sql = "INSERT INTO food_entries
        (user_id, item, grams, quantity_text, description, calories, protein_g, carbs_g, fats_g, sugar_g, entry_date, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = DB::conn()->prepare($sql);
$stmt->execute([
    $uid, $item, $grams, $qtyText ?: null, $desc ?: null,
    $tot['calories'], $tot['protein_g'], $tot['carbs_g'], $tot['fats_g'], $tot['sugar_g'],
    $entryDate, $createdAt
]);

echo json_encode(['ok'=>true,'saved'=>[
    'item'=>$item, 'grams'=>$grams, 'quantity_text'=>$qtyText, 'description'=>$desc,
    'calories'=>$tot['calories'], 'protein_g'=>$tot['protein_g'], 'carbs_g'=>$tot['carbs_g'], 
    'fats_g'=>$tot['fats_g'], 'sugar_g'=>$tot['sugar_g'],
    'entry_date'=>$entryDate, 'entry_time'=>$now->format('H:i:s')
]], JSON_UNESCAPED_UNICODE);