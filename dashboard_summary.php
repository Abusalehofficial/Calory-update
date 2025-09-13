<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/FoodEntry.php';
require_once __DIR__ . '/../services/CalorieService.php';

header('Content-Type: application/json; charset=utf-8');
start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$user = User::byId((int)$_SESSION['uid']);
if (!$user) { echo json_encode(['error'=>'no_user']); exit; }

$age  = (int)($user['age'] ?? 25);
$hcm  = (float)($user['height_cm'] ?? 170);
$wkg  = (float)($user['weight_kg'] ?? 70);
$gen  = (string)($user['gender'] ?? 'male');
$goal = (string)($user['goal'] ?? 'maintenance');
$activity = (float)($user['activity_factor'] ?? 1.375);

$bmr   = CalorieService::bmr($wkg, $hcm, $age, $gen);
$tdee  = CalorieService::tdee($bmr, $activity);
$target= (float)($user['daily_target'] ?? CalorieService::targetFromGoal($tdee, $goal));

// Get target date from query param (for filtering) or use today
$targetDate = $_GET['date'] ?? null;
$today = FoodEntry::todayTotals((int)$user['id'], $targetDate);

$consumedCal = (float)$today['calories'];
$remainingCal = max(0, $target - $consumedCal);

$proteinReco = CalorieService::recommendedProtein($wkg, $goal);
$sugarBudget = CalorieService::sugarBudget($target, 0.10); // 10% default

// Current date in user's timezone for display
$userTz = new DateTimeZone('Asia/Kolkata');
$currentDate = new DateTime('now', $userTz);
$displayDate = $targetDate ?? $currentDate->format('Y-m-d');

echo json_encode([
  'user'=>[
    'full_name'=>$user['full_name'] ?? '',
    'goal'=>$goal, 'weight_kg'=>$wkg, 'age'=>$age
  ],
  'bmr'=>round($bmr),
  'tdee'=>round($tdee),
  'target_calories'=>round($target),
  'consumed'=>[
      'calories'=>round($consumedCal),
      'protein_g'=>round((float)$today['protein_g'],1),
      'carbs_g'=>round((float)$today['carbs_g'],1),
      'fats_g'=>round((float)$today['fats_g'],1),
      'sugar_g'=>round((float)$today['sugar_g'],1)
  ],
  'remaining_calories'=>round($remainingCal),
  'recommended_protein_g_per_day'=>$proteinReco,
  'sugar_budget_g_per_day'=>$sugarBudget,
  'current_date'=>$displayDate,
  'timezone'=>'Asia/Kolkata',
  'entry_count_today'=>$today['entry_count']
], JSON_UNESCAPED_UNICODE);