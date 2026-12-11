<?php $title='Log in'; require 'includes/header.php'; $err='';
if(role()==='admin'){ header('Location: admin/index.php'); exit; } if(me()){ header('Location: dashboard.php'); exit; }
if($_SERVER['REQUEST_METHOD']=='POST'){ $l=trim($_POST['login']); $pw=$_POST['password'];
  $u=q("SELECT * FROM users WHERE username=? OR email=?",[$l,$l])->fetch(); $a=q("SELECT * FROM admins WHERE username=? OR email=?",[$l,$l])->fetch();
  if($u && password_verify($pw,$u['password_hash'])){
    $full=restrictions_for($u['user_id'])['full'] ?? null;
    if($full) $err=restriction_text($full);
    elseif(setting('maintenance')==='1') $err='SkillBridge is down for maintenance. Please try again later.';
    else { session_regenerate_id(true); $_SESSION['role']='user'; $_SESSION['uid']=$u['user_id']; header('Location: dashboard.php'); exit; } }
  elseif($a && password_verify($pw,$a['password_hash'])){ session_regenerate_id(true); $_SESSION['role']='admin'; $_SESSION['aid']=$a['admin_id']; header('Location: admin/index.php'); exit; }
  else $err='Username/email or password is incorrect.'; } ?>
<form class="card narrow" method="post"><?= csrf() ?><h2>Log in</h2><?php if($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
<label>Username or email<input name="login" required></label><label>Password<input type="password" name="password" required></label>
<button class="btn">Log in</button><p class="hint">Demo member: <b>samia</b> / <b>password</b><br>Admin: <b>admin</b> / <b>password</b> (same login page)</p></form><?php require 'includes/footer.php'; ?>
