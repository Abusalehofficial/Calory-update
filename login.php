<?php
declare(strict_types=1);
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/models/User.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token=$_POST['csrf']??''; if(!csrf_check($token)){ set_flash('error','Invalid CSRF token.'); header('Location: '.BASE_URL.'/login'); exit; }
    $email=trim($_POST['email']??''); $password=$_POST['password']??'';
    $user=User::byEmail($email);
    if($user && password_verify($password,$user['password_hash'])){ $_SESSION['uid']=(int)$user['id']; $_SESSION['goal']=$user['goal']; set_flash('success','Login successful.'); header('Location: '.BASE_URL.'/dashboard'); exit; }
    set_flash('error','Login failed.'); header('Location: '.BASE_URL.'/login'); exit;
}
$csrf=csrf_token(); $flash=get_flash();
?>
<?php if ($flash): ?><div id="flash-data" data-type="<?= htmlspecialchars($flash['type']) ?>" data-message="<?= htmlspecialchars($flash['message']) ?>"></div><?php endif; ?>
<div class="card p-3">
  <h2>Login</h2>
  <form method="post" class="row g-2">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <div class="col-12"><input class="form-control" type="email" name="email" placeholder="Email" required></div>
    <div class="col-12"><input class="form-control" type="password" name="password" placeholder="Password" required></div>
    <div class="col-12 d-grid"><button class="btn btn-primary" type="submit">Login</button></div>
  </form>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
