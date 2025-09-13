<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/session.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/CalorieService.php';

header('Content-Type: application/json; charset=utf-8');
start_session();
if (empty($_SESSION['uid'])) { echo json_encode(['error'=>'unauthorized']); exit; }

$user = User::byId((int)$_SESSION['uid']);
if (!$user) { echo json_encode(['error'=>'no_user']); exit; }

$uid = (int)$_SESSION['uid'];
$age  = (int)($user['age'] ?? 25);
$hcm  = (float)($user['height_cm'] ?? 170);
$wkg  = (float)($user['weight_kg'] ?? 70);
$gen  = (string)($user['gender'] ?? 'male');
$goal = strtolower((string)($user['goal'] ?? 'maintenance'));
$activity = (float)($user['activity_factor'] ?? 1.375);

$bmr   = CalorieService::bmr($wkg, $hcm, $age, $gen);
$tdee  = CalorieService::tdee($bmr, $activity);
$target= (float)($user['daily_target'] ?? CalorieService::targetFromGoal($tdee, $goal));

$pdo = DB::conn();

// Get user's first entry date to calculate actual days used
$st = $pdo->prepare("SELECT MIN(DATE(created_at)) as first_date FROM food_entries WHERE user_id = ?");
$st->execute([$uid]);
$firstEntry = $st->fetchColumn();

$today = date('Y-m-d');
$actualDaysUsed = 0;

if($firstEntry) {
    $firstDate = new DateTime($firstEntry);
    $currentDate = new DateTime($today);
    $actualDaysUsed = $firstDate->diff($currentDate)->days + 1; // +1 to include today
}

// 1) TODAY'S DATA
$st = $pdo->prepare("
    SELECT COALESCE(SUM(calories),0) as total_calories
    FROM food_entries 
    WHERE user_id = ? AND DATE(created_at) = ?
");
$st->execute([$uid, $today]);
$todayConsumed = (float)$st->fetchColumn();

$todayNet = $todayConsumed - $tdee; // Net = Consumed - Burned (TDEE)
$todayDeltaKg = $todayNet / 7700.0; // 1kg = 7700 kcal

// 2) WEEKLY DATA (actual days used, max 7)
$actualWeekDays = min($actualDaysUsed, 7);
$weekStartDate = date('Y-m-d', strtotime("-" . ($actualWeekDays - 1) . " days"));

$st = $pdo->prepare("
    SELECT 
        COALESCE(SUM(calories), 0) as total_consumed,
        COUNT(DISTINCT DATE(created_at)) as days_with_entries
    FROM food_entries 
    WHERE user_id = ? AND DATE(created_at) BETWEEN ? AND ?
");
$st->execute([$uid, $weekStartDate, $today]);
$weeklyData = $st->fetch();

$weeklyConsumed = (float)$weeklyData['total_consumed'];
$weeklyBurned = $tdee * $actualWeekDays; // TDEE * actual days
$weeklyNet = $weeklyConsumed - $weeklyBurned;
$weeklyDeltaKg = $weeklyNet / 7700.0;

// 3) MONTHLY DATA (actual days used, max 30)
$actualMonthDays = min($actualDaysUsed, 30);
$monthStartDate = date('Y-m-d', strtotime("-" . ($actualMonthDays - 1) . " days"));

$st = $pdo->prepare("
    SELECT 
        COALESCE(SUM(calories), 0) as total_consumed,
        COUNT(DISTINCT DATE(created_at)) as days_with_entries
    FROM food_entries 
    WHERE user_id = ? AND DATE(created_at) BETWEEN ? AND ?
");
$st->execute([$uid, $monthStartDate, $today]);
$monthlyData = $st->fetch();

$monthlyConsumed = (float)$monthlyData['total_consumed'];
$monthlyBurned = $tdee * $actualMonthDays; // TDEE * actual days
$monthlyNet = $monthlyConsumed - $monthlyBurned;
$monthlyDeltaKg = $monthlyNet / 7700.0;

// 4) AVERAGE CALORIES (from actual usage period)
$avgCaloriesPerDay = $actualDaysUsed > 0 ? ($monthlyConsumed / $actualDaysUsed) : 0;

// Dynamic labels based on goal
$weeklyLabel = ($goal === 'weight gain') ? 'Weekly weight gain' : 
               (($goal === 'fat loss') ? 'Weekly weight loss' : 'Weekly weight change');

$todayLabel = ($goal === 'weight gain') ? 'Today projected gain' :
              (($goal === 'fat loss') ? 'Today projected loss' : 'Today projected change');

$monthlyLabel = ($goal === 'weight gain') ? 'Monthly weight gain' :
                (($goal === 'fat loss') ? 'Monthly weight loss' : 'Monthly weight change');

// Format weight changes based on goal (show realistic values)
function formatWeightChange($kg, $goal) {
    // Clamp to realistic ranges
    $kg = max(-2.0, min(2.0, $kg)); // Max 2kg change per period
    
    if ($goal === 'weight gain') {
        return ($kg >= 0) ? ('+' . number_format($kg, 3)) : number_format($kg, 3);
    } elseif ($goal === 'fat loss') {
        // For fat loss, negative is good (loss), positive is bad (gain)
        return ($kg <= 0) ? number_format(abs($kg), 3) : ('+' . number_format($kg, 3));
    } else {
        return (($kg >= 0) ? '+' : '') . number_format($kg, 3);
    }
}

echo json_encode([
    'user_goal' => $goal,
    'daily_target' => round($target),
    'daily_burn' => round($tdee),
    'actual_days_used' => $actualDaysUsed,
    'first_entry_date' => $firstEntry,
    
    'today' => [
        'date' => $today,
        'consumed_calories' => round($todayConsumed),
        'burned_calories' => round($tdee),
        'net_calories' => round($todayNet),
        'projected_delta_kg' => formatWeightChange($todayDeltaKg, $goal),
        'raw_delta_kg' => round($todayDeltaKg, 3),
        'label' => $todayLabel
    ],
    
    'weekly' => [
        'period_days' => $actualWeekDays,
        'from_date' => $weekStartDate,
        'to_date' => $today,
        'consumed_calories' => round($weeklyConsumed),
        'burned_calories' => round($weeklyBurned),
        'net_calories' => round($weeklyNet),
        'estimated_delta_kg' => formatWeightChange($weeklyDeltaKg, $goal),
        'raw_delta_kg' => round($weeklyDeltaKg, 3),
        'label' => $weeklyLabel,
        'days_with_entries' => (int)$weeklyData['days_with_entries']
    ],
    
    'monthly' => [
        'period_days' => $actualMonthDays,
        'from_date' => $monthStartDate,
        'to_date' => $today,
        'consumed_calories' => round($monthlyConsumed),
        'burned_calories' => round($monthlyBurned),
        'net_calories' => round($monthlyNet),
        'estimated_delta_kg' => formatWeightChange($monthlyDeltaKg, $goal),
        'raw_delta_kg' => round($monthlyDeltaKg, 3),
        'label' => $monthlyLabel,
        'days_with_entries' => (int)$monthlyData['days_with_entries']
    ],
    
    'averages' => [
        'avg_calories_per_day' => round($avgCaloriesPerDay),
        'total_days_tracked' => $actualDaysUsed,
        'avg_net_per_day' => $actualDaysUsed > 0 ? round(($monthlyConsumed - ($tdee * $actualDaysUsed)) / $actualDaysUsed) : 0
    ],
    
    'calculations' => [
        'formula' => 'Net = Consumed - Burned(TDEE)',
        'weight_formula' => 'Weight Change = Net Calories ÷ 7700',
        'tdee' => round($tdee),
        'realistic_ranges' => [
            'weekly_loss_max' => '1.0 kg',
            'monthly_loss_max' => '4.0 kg'
        ]
    ]
], JSON_UNESCAPED_UNICODE);