<?php
declare(strict_types=1);
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/services/CalorieService.php';

$isEdit = isset($_GET['edit']);
start_session();

if ($isEdit) {
  // Edit profile -> must be logged in
  require_login();
  $uid  = (int)$_SESSION['uid'];
  $user = User::byId($uid);
  if (!$user) { header('Location: index.php'); exit; }
} else {
  // Create account -> if already logged in, redirect to dashboard
  if (!empty($_SESSION['uid'])) { header('Location: dashboard.php'); exit; }
  $user = [
    'full_name'=>'','email'=>'','gender'=>'male','age'=>18,
    'height_cm'=>170,'weight_kg'=>70,'goal'=>'maintenance','activity_factor'=>1.375
  ];
}

$errors = [];
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $full_name = trim($_POST['full_name'] ?? '');
  $email     = trim($_POST['email'] ?? ($user['email'] ?? ''));
  $gender    = trim($_POST['gender'] ?? 'male');
  $age       = (int)($_POST['age'] ?? 25);
  $height_cm = (float)($_POST['height_cm'] ?? 170);
  $weight_kg = (float)($_POST['weight_kg'] ?? 70);
  $goal      = trim($_POST['goal'] ?? 'maintenance');
  $activity  = (float)($_POST['activity_factor'] ?? 1.375);

  if ($full_name==='') $errors[]='Name required';
  if (!$isEdit && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[]='Valid email required';

  // Compute targets
  $bmr   = CalorieService::bmr($weight_kg,$height_cm,$age,$gender);
  $tdee  = CalorieService::tdee($bmr,$activity);
  $daily = CalorieService::targetFromGoal($tdee,$goal);

  if ($isEdit) {
    // Password change optional & separate — yahan basic profile update
    try {
      $pdo = DB::conn();
      $st = $pdo->prepare("
        UPDATE users
           SET full_name=?, gender=?, age=?, height_cm=?, weight_kg=?, goal=?, activity_factor=?, daily_target=?, updated_at=NOW()
         WHERE id=?
      ");
      $st->execute([$full_name,$gender,$age,$height_cm,$weight_kg,$goal,$activity,$daily,(int)$user['id']]);
      $_SESSION['flash'] = 'Profile updated';
      header('Location: dashboard.php');
      exit;
    } catch (Throwable $e) {
      $errors[]='Update failed';
    }
  } else {
    // Signup flow
    $password = (string)($_POST['password'] ?? '');
    if (strlen($password) < 6) $errors[]='Password too short';
    // unique email
    if (User::byEmail($email)) $errors[]='Email already registered';

    if (!$errors) {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      try {
        $uid = User::create([
          'full_name'=>$full_name,
          'email'=>$email,
          'password_hash'=>$hash,
          'gender'=>$gender,
          'age'=>$age,
          'height_cm'=>$height_cm,
          'weight_kg'=>$weight_kg,
          'goal'=>$goal,
          'daily_target'=>$daily,
          'activity_factor'=>$activity
        ]);
        $_SESSION['uid'] = $uid;
        header('Location: dashboard.php');
        exit;
      } catch (Throwable $e) {
        $errors[]='Signup failed';
      }
    }
  }
}

// Form values (prefill for edit)
$val = function($k) use($user){ return htmlspecialchars((string)($user[$k] ?? ''), ENT_QUOTES, 'UTF-8'); };
$title = $isEdit ? 'Edit Profile' : 'Create Account';
$btn   = $isEdit ? 'Save Changes' : 'Sign up';
?>

<div class="py-3">
  <h4 class="mb-3"><?= $title ?></h4>

  <?php if ($errors): ?>
    <div class="alert alert-danger py-2">
      <ul class="mb-0">
        <?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" class="row g-3">
    <div class="col-12">
      <label class="form-label">Full Name</label>
      <input name="full_name" class="form-control" value="<?= $val('full_name') ?>" required>
    </div>

    <?php if (!$isEdit): ?>
    <div class="col-12 col-md-6">
      <label class="form-label">Email</label>
      <input name="email" type="email" class="form-control" value="<?= $val('email') ?>" required>
    </div>
    <div class="col-12 col-md-6">
      <label class="form-label">Password (min 6 chars)</label>
      <input name="password" type="password" class="form-control" minlength="6" required>
    </div>
    <?php else: ?>
    <div class="col-12">
      <div class="alert alert-info small mb-0">
        Email & password change alag page se karen (safer). Abhi basic profile fields update honge.
      </div>
    </div>
    <?php endif; ?>

    <div class="col-6 col-md-3">
      <label class="form-label">Gender</label>
      <select name="gender" class="form-select">
        <option value="male"   <?= ($user['gender']??'male')==='male'?'selected':'' ?>>Male</option>
        <option value="female" <?= ($user['gender']??'male')==='female'?'selected':'' ?>>Female</option>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label">Age</label>
      <input name="age" type="number" min="14" max="90" class="form-control" value="<?= $val('age') ?>">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label">Height (cm)</label>
      <input name="height_cm" type="number" step="0.1" class="form-control" value="<?= $val('height_cm') ?>">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label">Weight (kg)</label>
      <input name="weight_kg" type="number" step="0.1" class="form-control" value="<?= $val('weight_kg') ?>">
    </div>

    <div class="col-6 col-md-4">
      <label class="form-label">Goal</label>
      <select name="goal" class="form-select">
        <?php $g=strtolower((string)($user['goal']??'maintenance')); ?>
        <option value="fat loss"     <?= $g==='fat loss'?'selected':'' ?>>Fat Loss</option>
        <option value="maintenance"  <?= $g==='maintenance'?'selected':'' ?>>Recomposition / Maintenance</option>
        <option value="weight gain"  <?= $g==='weight gain'?'selected':'' ?>>Weight Gain</option>
      </select>
    </div>
<div class="col-6 col-md-4">
  <label class="form-label">Activity Factor</label>
  <select name="activity_factor" class="form-select" style=;">
    <?php
      $af = isset($user['activity_factor']) ? (float)$user['activity_factor'] : 1.375;

      // Use **string** keys to avoid PHP casting them to int
      $opts = [
        '1.2'   => 'Sedentary (1.2)',
        '1.375' => 'Light (1.375)',
        '1.55'  => 'Moderate (1.55)',
        '1.725' => 'Active (1.725)',
        '1.9'   => 'Very Active (1.9)',
      ];

      foreach ($opts as $k => $label) {
        $val = htmlspecialchars($k, ENT_QUOTES, 'UTF-8');
        $sel = (abs($af - (float)$k) < 0.0001) ? 'selected' : '';
        echo "<option value=\"{$val}\" {$sel}>".htmlspecialchars($label, ENT_QUOTES, 'UTF-8')."</option>";
      }
    ?>
  </select>
</div>


    <div class="col-12">
      <button class="btn btn-primary"><?= $btn ?></button>
      <?php if ($isEdit): ?>
        <a class="btn btn-link" href="dashboard.php">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
