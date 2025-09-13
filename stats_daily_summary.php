<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/CalorieService.php';

header('Content-Type: application/json; charset=utf-8');
start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$uid = (int)$_SESSION['uid'];
$user = User::byId($uid);
if (!$user) { echo json_encode(['error'=>'no_user']); exit; }

// Get user's daily burn (TDEE)
$age = (int)($user['age'] ?? 25);
$hcm = (float)($user['height_cm'] ?? 170);
$wkg = (float)($user['weight_kg'] ?? 70);
$gen = (string)($user['gender'] ?? 'male');
$activity = (float)($user['activity_factor'] ?? 1.375);

$bmr = CalorieService::bmr($wkg, $hcm, $age, $gen);
$dailyBurn = CalorieService::tdee($bmr, $activity); // Total daily burn

$page = max(1, (int)($_GET['page'] ?? 1));
$per = min(100, max(5, (int)($_GET['per_page'] ?? 20)));
$date_from = $_GET['from'] ?? '';
$date_to = $_GET['to'] ?? '';
$q = trim((string)($_GET['q'] ?? ''));

// Build WHERE clause for date filtering
$where = "user_id = ?";
$params = [$uid];

if($date_from && $date_to) {
    $userTz = new DateTimeZone('Asia/Kolkata');
    $startLocal = new DateTime($date_from . ' 00:00:00', $userTz);
    $endLocal = new DateTime($date_to . ' 23:59:59', $userTz);
    
    $where .= " AND created_at BETWEEN ? AND ?";
    $params[] = $startLocal->format('Y-m-d H:i:s');
    $params[] = $endLocal->format('Y-m-d H:i:s');
}
elseif($date_from) {
    $userTz = new DateTimeZone('Asia/Kolkata');
    $startLocal = new DateTime($date_from . ' 00:00:00', $userTz);
    $where .= " AND created_at >= ?";
    $params[] = $startLocal->format('Y-m-d H:i:s');
}
elseif($date_to) {
    $userTz = new DateTimeZone('Asia/Kolkata');
    $endLocal = new DateTime($date_to . ' 23:59:59', $userTz);
    $where .= " AND created_at <= ?";
    $params[] = $endLocal->format('Y-m-d H:i:s');
}

// Search functionality removed as per requirement

$offset = ($page - 1) * $per;

// Get daily summaries with pagination
$sql = "
    SELECT 
        DATE(created_at) as entry_date,
        COALESCE(SUM(calories), 0) as total_calories,
        COALESCE(SUM(protein_g), 0) as total_protein,
        COALESCE(SUM(carbs_g), 0) as total_carbs,
        COALESCE(SUM(fats_g), 0) as total_fats,
        COALESCE(SUM(sugar_g), 0) as total_sugar,
        COALESCE(SUM(grams), 0) as total_grams,
        COUNT(*) as entry_count
    FROM food_entries
    WHERE $where
    GROUP BY DATE(created_at)
    ORDER BY entry_date DESC
    LIMIT ? OFFSET ?
";

$pdo = DB::conn();
$st = $pdo->prepare($sql);
$idx = 1;
foreach($params as $p) { $st->bindValue($idx++, $p); }
$st->bindValue($idx++, $per, PDO::PARAM_INT);
$st->bindValue($idx++, $offset, PDO::PARAM_INT);
$st->execute();
$dailySummaries = $st->fetchAll();

// Get total count for pagination
$countSql = "
    SELECT COUNT(DISTINCT DATE(created_at)) as total
    FROM food_entries
    WHERE $where
";
$countSt = $pdo->prepare($countSql);
$idx = 1;
foreach($params as $p) { $countSt->bindValue($idx++, $p); }
$countSt->execute();
$total = (int)$countSt->fetchColumn();

$has_more = $offset + $per < $total;

// Add calculated fields to each day
foreach($dailySummaries as &$day) {
    $consumed = (float)$day['total_calories'];
    $burned = $dailyBurn;
    $net = $consumed - $burned;
    
    $day['daily_burn'] = round($burned);
    $day['net_calories'] = round($net);
    $day['projected_delta_kg'] = round($net / 7700, 3);
    
    // Format numbers
    $day['total_calories'] = round($consumed);
    $day['total_protein'] = round((float)$day['total_protein'], 1);
    $day['total_carbs'] = round((float)$day['total_carbs'], 1);
    $day['total_fats'] = round((float)$day['total_fats'], 1);
    $day['total_sugar'] = round((float)$day['total_sugar'], 1);
    $day['total_grams'] = round((float)$day['total_grams']);
}

echo json_encode([
    'data' => $dailySummaries,
    'page' => $page,
    'per_page' => $per,
    'total' => $total,
    'has_more' => $has_more,
    'user_daily_burn' => round($dailyBurn),
    'timezone' => 'Asia/Kolkata'
], JSON_UNESCAPED_UNICODE);