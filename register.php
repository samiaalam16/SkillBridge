<?php $title='Join'; require 'includes/header.php'; $err='';
if(setting('registration','1')!=='1'){ ?><div class="card narrow"><h2>Registration is closed</h2><p class="muted">New sign-ups are paused right now. Please check back later.</p><a class="btn small" href="login.php">Log in</a></div><?php require 'includes/footer.php'; exit; }
if($_SERVER['REQUEST_METHOD']=='POST'){
  $u=trim($_POST['username']); $e=trim($_POST['email']); $n=trim($_POST['full_name']); $p=$_POST['password']; $f=in_array($_POST['preferred_format'],['Online','In-person','Either'])?$_POST['preferred_format']:'Either';
  if(strlen($u)<3||!filter_var($e,FILTER_VALIDATE_EMAIL)||strlen($p)<6||!$n) $err='Enter a username (3+ characters), a valid email, your name and a password of 6+ characters.';
  elseif(q("SELECT 1 FROM users WHERE username=? OR email=?",[$u,$e])->fetch()) $err='That username or email is already registered.';
  else { q("INSERT INTO users(username,email,password_hash,full_name,bio,preferred_format) VALUES(?,?,?,?,?,?)",[$u,$e,password_hash($p,PASSWORD_DEFAULT),$n,trim($_POST['bio']),$f]);
    session_regenerate_id(true); $_SESSION['role']='user'; $_SESSION['uid']=$pdo->lastInsertId(); flash('Welcome to SkillBridge! Add the skills you can teach and want to learn.'); header('Location: my-skills.php'); exit; } } ?>
<form class="card narrow" method="post"><?= csrf() ?><h2>Create your profile</h2><?php if($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
<label>Full name<input name="full_name" required></label><label>Username<input name="username" required></label>
<label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label>
<label>Short bio<textarea name="bio" rows="3"></textarea></label>
<label>Preferred learning format<select name="preferred_format"><option>Either</option><option>Online</option><option>In-person</option></select></label>
<button class="btn">Create account</button></form><?php require 'includes/footer.php'; ?>
